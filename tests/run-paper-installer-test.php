<?php

declare(strict_types=1);

require_once __DIR__ . '/PaperTestHelpers.php';

function assertTrue(
    bool $condition,
    string $message
): void {

    if (!$condition) {

        throw new RuntimeException(
            $message
        );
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
): void {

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

    echo "Waiting for manager startup...\n";

    sleep(10);

    $hostId = (int) $pdo->query(
        "
        INSERT INTO hosts
        (
            name,
            type,
            hostname,
            connection_type
        )
        VALUES
        (
            'Paper Test Host',
            'local',
            'localhost',
            'local'
        )
        RETURNING id
        "
    )->fetchColumn();

    $gameId = (int) $pdo->query(
        "
        SELECT id
        FROM games
        WHERE slug = 'minecraft'
        "
    )->fetchColumn();

    assertTrue(
        $gameId > 0,
        'Minecraft game found'
    );

    $softwareId =
        getOrCreatePaperSoftware(
            $pdo,
            $gameId
        );

    echo "Using software $softwareId\n";

    $profileConfiguration = json_encode([
        'minecraftVersion' => $minecraftVersion,
        'build' => $build,
        'installPath' => $installPath
    ]);

    $profileStatement =
        $pdo->prepare(
            "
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
            "
        );

    $profileStatement->execute([
        'name' => $profileName,
        'game_id' => $gameId,
        'software_id' => $softwareId,
        'configuration' => $profileConfiguration,
        'configuration_schema' =>
            json_encode([
                'minecraftVersion' => [
                    'type' => 'string',
                    'required' => true
                ],
                'build' => [
                    'type' => 'string',
                    'required' => true
                ],
                'installPath' => [
                    'type' => 'string',
                    'required' => true
                ]
            ])
    ]);

    $profileId =
        (int) $profileStatement
            ->fetchColumn();

    echo "Created profile $profileId\n";

    $jobStatement =
        $pdo->prepare(
            "
            INSERT INTO installation_jobs
            (
                host_id,
                profile_id,
                installation_type,
                configuration
            )
            VALUES
            (
                :host_id,
                :profile_id,
                'automatic',
                :configuration
            )
            RETURNING id
            "
        );

    $jobStatement->execute([
        'host_id' => $hostId,
        'profile_id' => $profileId,
        'configuration' => $profileConfiguration
    ]);

    $jobId =
        (int) $jobStatement
            ->fetchColumn();

    echo "Created installation job $jobId\n";

    $completed = false;

    for ($i = 0; $i < 180; $i++) {

        $statement =
            $pdo->prepare(
                "
                SELECT
                    status,
                    error_message,
                    completed_at
                FROM installation_jobs
                WHERE id = :id
                "
            );

        $statement->execute([
            'id' => $jobId
        ]);

        $row =
            $statement->fetch(
                PDO::FETCH_ASSOC
            );

        $status =
            $row['status'];

        $error =
            $row['error_message'];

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
                    $error,
                    $expectedError
                ) === false
            ) {

                throw new RuntimeException(
                    'Unexpected error: '
                    . $error
                );
            }

            echo "[PASS] Expected installation failure\n";

            return;
        }

        if ($status === 'completed') {

            $completed = true;

            break;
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

    $statement =
        $pdo->prepare(
            "
            SELECT completed_at
            FROM installation_jobs
            WHERE id = :id
            "
        );

    $statement->execute([
        'id' => $jobId
    ]);

    $completedAt =
        $statement->fetchColumn();

    assertTrue(
        $completedAt !== false,
        'Completion timestamp recorded'
    );

    $installDirectory =
        basename(
            $installPath
        );

    $paperJar =
        trim(
            shell_exec(
                "find . -path '*"
                . $installDirectory
                . "/paper.jar' | head -n 1"
            )
        );

    $eulaFile =
        trim(
            shell_exec(
                "find . -path '*"
                . $installDirectory
                . "/eula.txt' | head -n 1"
            )
        );

    $serverProperties =
        trim(
            shell_exec(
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
        filesize(
            $paperJar
        ) > 10000,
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
    echo "Software ID       : $softwareId\n";
    echo "Profile ID        : $profileId\n";
    echo "Job ID            : $jobId\n";
    echo "Minecraft Version : $minecraftVersion\n";
    echo "Build             : $build\n";
    echo "Install Path      : $installPath\n";
    echo "=================================\n";
}