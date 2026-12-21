<?php

declare(strict_types=1);

require_once __DIR__ . '/PaperTestHelpers.php';

function assertTrue(
    bool $condition,
    string $message
): void {

    if (!$condition) {
        throw new RuntimeException($message);
    }

    echo "[PASS] $message\n";
}

function runPaperInstallerTest(
    string $minecraftVersion,
    string $build,
    string $installPath,
    string $profileName,
    bool $expectFailure = false,
    ?string $expectedError = null
): ?int {

    $pdo = new PDO(
        sprintf(
            'pgsql:host=%s;port=%s;dbname=%s',
            getenv('DB_HOST'),
            getenv('DB_PORT'),
            getenv('DB_NAME')
        ),
        getenv('DB_USER'),
        getenv('DB_PASS'),
        [
            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION
        ]
    );

    $apiUrl = rtrim(
        getenv('API_URL') ?: 'http://127.0.0.1:8000',
        '/'
    );

    echo "Waiting for manager startup...\n";

    sleep(10);

    $hostId = (int) (
        getenv('HOST_ID') ?: 1
    );

    $hostStatement = $pdo->prepare("
        SELECT id
        FROM hosts
        WHERE id = :id
    ");

    $hostStatement->execute([
        'id' => $hostId
    ]);

    assertTrue(
        $hostStatement->fetchColumn() !== false,
        'Manager host exists'
    );

    $gameId = (int) $pdo->query("
        SELECT id
        FROM games
        WHERE slug = 'minecraft'
    ")->fetchColumn();

    assertTrue(
        $gameId > 0,
        'Minecraft game found'
    );

    $softwareId = getOrCreatePaperSoftware(
        $pdo,
        $gameId
    );

    assertTrue(
        $softwareId > 0,
        'Paper software available'
    );

    echo "Using software $softwareId\n";

    $profileConfiguration = json_encode(
        [
            'minecraftVersion' => $minecraftVersion,
            'build' => $build
        ],
        JSON_THROW_ON_ERROR
    );

    $profileStatement = $pdo->prepare("
        INSERT INTO installation_profiles
        (
            name,
            game_id,
            software_id,
            installation_type,
            configuration,
            configuration_schema
        )
        VALUES
        (
            :name,
            :game_id,
            :software_id,
            'automatic',
            CAST(:configuration AS JSONB),
            CAST(:configuration_schema AS JSONB)
        )
        RETURNING id
    ");

    $profileStatement->execute([
        'name' => $profileName,
        'game_id' => $gameId,
        'software_id' => $softwareId,
        'configuration' => $profileConfiguration,
        'configuration_schema' => json_encode(
            [
                'minecraftVersion' => [
                    'type' => 'string',
                    'required' => true
                ],
                'build' => [
                    'type' => 'string',
                    'required' => true
                ]
            ],
            JSON_THROW_ON_ERROR
        )
    ]);

    $profileId = (int) $profileStatement->fetchColumn();

    assertTrue(
        $profileId > 0,
        'Installation profile created'
    );

    echo "Created profile $profileId\n";

    $serverName = 'CI Paper Server';

    $configuration = [
        'name' => $serverName,
        'minecraftVersion' => $minecraftVersion,
        'build' => $build,
        'installPath' => $installPath
    ];

    $payload = [
        'host_id' => $hostId,
        'game_id' => $gameId,
        'software_id' => $softwareId,
        'profile_id' => $profileId,
        'name' => $serverName,
        'install_path' => $installPath,
        'configuration' => $configuration
    ];

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'ignore_errors' => true,
            'header' =>
                "Content-Type: application/json\r\n",
            'content' => json_encode(
                $payload,
                JSON_THROW_ON_ERROR
            ),
            'timeout' => 30
        ]
    ]);

    $response = file_get_contents(
        $apiUrl . '/api/servers',
        false,
        $context
    );

    if ($response === false) {
        throw new RuntimeException(
            'Failed contacting server creation API'
        );
    }

    $statusLine = $http_response_header[0] ?? '';

    preg_match(
        '/\s(\d{3})\s/',
        $statusLine,
        $matches
    );

    $statusCode = (int) ($matches[1] ?? 0);

    $result = json_decode(
        $response,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (
        $statusCode !== 200
        && $statusCode !== 201
    ) {
        throw new RuntimeException(
            'Server creation failed: HTTP '
            . $statusCode
            . ' '
            . $response
        );
    }

    assertTrue(
        !empty($result['server_id']),
        'Server created'
    );

    assertTrue(
        !empty($result['job_id']),
        'Installation job created'
    );

    $serverId = (int) $result['server_id'];

    $jobId = (int) $result['job_id'];

    echo "Created server $serverId\n";
    echo "Created installation job $jobId\n";

    $statement = $pdo->prepare("
        SELECT
            server_id,
            host_id,
            profile_id,
            configuration
        FROM installation_jobs
        WHERE id = :id
    ");

    $statement->execute([
        'id' => $jobId
    ]);

    $job = $statement->fetch(
        PDO::FETCH_ASSOC
    );

    assertTrue(
        $job !== false,
        'Installation job exists'
    );

    assertTrue(
        (int) $job['server_id'] === $serverId,
        'Job references correct server'
    );

    assertTrue(
        (int) $job['host_id'] === $hostId,
        'Job belongs to correct host'
    );

    assertTrue(
        (int) $job['profile_id'] === $profileId,
        'Job references correct profile'
    );

    $jobConfiguration = json_decode(
        $job['configuration'],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    assertTrue(
        ($jobConfiguration['installerSlug'] ?? null)
            === 'paper',
        'Job contains installer slug'
    );

    assertTrue(
        ($jobConfiguration['minecraftVersion'] ?? null)
            === $minecraftVersion,
        'Job contains correct Minecraft version'
    );

    assertTrue(
        (string) ($jobConfiguration['build'] ?? '')
            === $build,
        'Job contains correct build'
    );

    $completed = false;

    for ($i = 0; $i < 180; $i++) {

        $statement = $pdo->prepare("
            SELECT
                status,
                error_message,
                completed_at
            FROM installation_jobs
            WHERE id = :id
        ");

        $statement->execute([
            'id' => $jobId
        ]);

        $row = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if ($row === false) {
            throw new RuntimeException(
                'Installation job disappeared'
            );
        }

        $status = $row['status'];

        $error = $row['error_message'];

        echo "Status: $status";

        if (!empty($error)) {
            echo " | Error: $error";
        }

        echo "\n";

        if ($status === 'failed') {

            if (!$expectFailure) {
                throw new RuntimeException(
                    'Installation failed: '
                    . $error
                );
            }

            if (
                $expectedError !== null
                && strpos(
                    (string) $error,
                    $expectedError
                ) === false
            ) {
                throw new RuntimeException(
                    'Unexpected error: '
                    . $error
                );
            }

            echo "[PASS] Expected installation failure\n";

            return null;
        }

        if ($status === 'completed') {
            $completed = true;
            break;
        }

        if ($status === 'cancelled') {
            throw new RuntimeException(
                'Installation was cancelled'
            );
        }

        sleep(2);
    }

    if ($expectFailure) {
        throw new RuntimeException(
            'Expected installation failure'
        );
    }

    assertTrue(
        $completed,
        'Installation completed'
    );

    $statement = $pdo->prepare("
        SELECT completed_at
        FROM installation_jobs
        WHERE id = :id
    ");

    $statement->execute([
        'id' => $jobId
    ]);

    $completedAt = $statement->fetchColumn();

    assertTrue(
        $completedAt !== false
        && $completedAt !== null,
        'Completion timestamp recorded'
    );

    $statement = $pdo->prepare("
        SELECT
            startup_args,
            autostart
        FROM servers
        WHERE id = :id
    ");

    $statement->execute([
        'id' => $serverId
    ]);

    $server = $statement->fetch(
        PDO::FETCH_ASSOC
    );

    assertTrue(
        $server !== false,
        'Server exists after installation'
    );

    assertTrue(
        !empty($server['startup_args']),
        'Startup configuration persisted'
    );

    $startupArgs = json_decode(
        $server['startup_args'],
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    assertTrue(
        is_array($startupArgs),
        'Startup arguments are valid'
    );

    assertTrue(
        in_array(
            'paper.jar',
            $startupArgs,
            true
        ),
        'Paper startup command persisted'
    );

    assertTrue(
        $server['autostart'] === false
        || $server['autostart'] === 'f',
        'Autostart disabled by default'
    );

    $installDirectory = basename($installPath);

    $paperJar = trim(
        (string) shell_exec(
            "find . -path '*"
            . $installDirectory
            . "/paper.jar' | head -n 1"
        )
    );

    $eulaFile = trim(
        (string) shell_exec(
            "find . -path '*"
            . $installDirectory
            . "/eula.txt' | head -n 1"
        )
    );

    $serverProperties = trim(
        (string) shell_exec(
            "find . -path '*"
            . $installDirectory
            . "/server.properties' | head -n 1"
        )
    );

    assertTrue(
        !empty($paperJar),
        'Paper jar downloaded'
    );

    assertTrue(
        filesize($paperJar) > 10000,
        'Paper jar size valid'
    );

    assertTrue(
        !empty($eulaFile),
        'EULA created'
    );

    assertTrue(
        !empty($serverProperties),
        'server.properties created'
    );

    echo "\n";
    echo "=================================\n";
    echo "Paper installer test succeeded\n";
    echo "=================================\n";
    echo "Host ID           : $hostId\n";
    echo "Server ID         : $serverId\n";
    echo "Software ID       : $softwareId\n";
    echo "Profile ID        : $profileId\n";
    echo "Job ID            : $jobId\n";
    echo "Minecraft Version : $minecraftVersion\n";
    echo "Build             : $build\n";
    echo "Install Path      : $installPath\n";
    echo "=================================\n";

    return $serverId;
}