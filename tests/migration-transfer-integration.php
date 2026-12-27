<?php

declare(strict_types=1);

// ============================================================
// ORBITEUM - MIGRATION TRANSFER INTEGRATION
//
// Tests:
// 1. Create dedicated Paper server
// 2. Wait for installation
// 3. Verify application registration
// 4. Create migration
// 5. Wait for automatic transfer
// 6. Verify destination agent
// 7. Verify transfer token consumption
// 8. Verify downloaded ZIP
// 9. Verify SHA-256
// 10. Verify server ownership unchanged
// ============================================================


// ============================================================
// ASSERTION HELPER
// ============================================================

function assertTransfer(
    bool $condition,
    string $message
): void {

    if (!$condition) {
        throw new RuntimeException($message);
    }

    echo "[PASS] $message\n";
}


// ============================================================
// API REQUEST HELPER
// ============================================================

function transferApiRequest(
    string $method,
    string $path,
    ?array $payload = null
): array {

    $apiUrl = rtrim(
        getenv('API_URL') ?: 'http://127.0.0.1:8000',
        '/'
    );

    $options = [
        'http' => [
            'method' => $method,
            'header' => "Content-Type: application/json\r\n",
            'ignore_errors' => true,
            'timeout' => 30
        ]
    ];

    if ($payload !== null) {

        $options['http']['content'] = json_encode(
            $payload,
            JSON_THROW_ON_ERROR
        );
    }

    $context = stream_context_create($options);

    $response = @file_get_contents(
        $apiUrl . $path,
        false,
        $context
    );

    if ($response === false) {

        throw new RuntimeException(
            "API request failed: $method $path"
        );
    }

    $statusLine =
        $http_response_header[0] ?? '';

    preg_match(
        '/\s(\d{3})\s/',
        $statusLine,
        $matches
    );

    return [
        'status' => (int) ($matches[1] ?? 0),
        'body' => json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        )
    ];
}


// ============================================================
// DATABASE HELPERS
// ============================================================

function getTransferMigration(
    PDO $pdo,
    int $migrationId
): array {

    $statement = $pdo->prepare("
        SELECT
            id,
            server_id,
            source_host_id,
            destination_host_id,
            claimed_by_agent_id,
            destination_agent_id,
            status,
            progress,
            archive_size,
            archive_sha256,
            transfer_token_used_at,
            error_message
        FROM server_migrations
        WHERE id = :id
    ");

    $statement->execute([
        'id' => $migrationId
    ]);

    $migration = $statement->fetch(
        PDO::FETCH_ASSOC
    );

    if (!$migration) {

        throw new RuntimeException(
            "Migration $migrationId not found"
        );
    }

    return $migration;
}


function waitForInstallation(
    PDO $pdo,
    int $jobId,
    int $timeoutSeconds = 360
): void {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $statement = $pdo->prepare("
            SELECT
                status,
                error_message
            FROM installation_jobs
            WHERE id = :id
        ");

        $statement->execute([
            'id' => $jobId
        ]);

        $job = $statement->fetch(
            PDO::FETCH_ASSOC
        );

        if (!$job) {

            throw new RuntimeException(
                "Installation job $jobId disappeared"
            );
        }

        echo "Installation status: "
            . $job['status']
            . "\n";

        if ($job['status'] === 'completed') {
            return;
        }

        if (
            $job['status'] === 'failed'
            || $job['status'] === 'cancelled'
        ) {

            throw new RuntimeException(
                'Installation failed: '
                . (
                    $job['error_message']
                    ?? $job['status']
                )
            );
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Installation job $jobId timed out"
    );
}


function waitForApplicationRegistration(
    int $port,
    string $applicationId,
    int $timeoutSeconds = 60
): void {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $response = @file_get_contents(
            "http://127.0.0.1:$port/applications"
        );

        if ($response !== false) {

            $applications = json_decode(
                $response,
                true
            );

            if (is_array($applications)) {

                foreach ($applications as $application) {

                    if (
                        ($application['id'] ?? null)
                        === $applicationId
                    ) {
                        return;
                    }
                }
            }
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Application $applicationId was not registered"
    );
}


function waitForTransfer(
    PDO $pdo,
    int $migrationId,
    int $timeoutSeconds = 240
): array {

    $deadline = time() + $timeoutSeconds;

    $lastStatus = '';
    $lastProgress = 0;

    while (time() < $deadline) {

        $migration = getTransferMigration(
            $pdo,
            $migrationId
        );

        $lastStatus = $migration['status'];
        $lastProgress = (int) $migration['progress'];

        echo "Migration status: "
            . $lastStatus
            . " | Progress: "
            . $lastProgress
            . "%\n";

        if (
            $lastStatus === 'verifying'
            && $lastProgress === 90
        ) {
            return $migration;
        }

        if (
            in_array(
                $lastStatus,
                [
                    'failed',
                    'cancelled',
                    'rolled_back'
                ],
                true
            )
        ) {

            throw new RuntimeException(
                'Migration failed: '
                . (
                    $migration['error_message']
                    ?? $lastStatus
                )
            );
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Migration $migrationId did not reach 80%. "
        . "Last status: $lastStatus, "
        . "progress: $lastProgress%"
    );
}


// ============================================================
// DATABASE CONNECTION
// ============================================================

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

$hostA = (int) (
    getenv('HOST_A_ID') ?: 1
);

$hostB = (int) (
    getenv('HOST_B_ID') ?: 2
);

$managerAPort = (int) (
    getenv('MANAGER_A_PORT') ?: 9000
);

echo "\n";
echo "=================================\n";
echo "Migration transfer integration\n";
echo "=================================\n";


// ============================================================
// 1. GET MINECRAFT GAME AND PAPER SOFTWARE
// ============================================================

$gameId = (int) $pdo->query("
    SELECT id
    FROM games
    WHERE slug = 'minecraft'
")->fetchColumn();

assertTransfer(
    $gameId > 0,
    'Minecraft game available'
);

$softwareStatement = $pdo->prepare("
    SELECT id
    FROM server_software
    WHERE game_id = :game_id
      AND slug = 'paper'
");

$softwareStatement->execute([
    'game_id' => $gameId
]);

$softwareId = (int) $softwareStatement->fetchColumn();

assertTransfer(
    $softwareId > 0,
    'Paper software available'
);


// ============================================================
// 2. CREATE DEDICATED PAPER SERVER
// ============================================================

$response = transferApiRequest(
    'POST',
    '/api/servers',
    [
        'host_id' => $hostA,
        'game_id' => $gameId,
        'software_id' => $softwareId,
        'name' => 'Migration Transfer Paper',
        'install_path' =>
            'servers/migration-transfer-paper',
        'configuration' => [
            'name' => 'Migration Transfer Paper',
            'minecraftVersion' => '26.3',
            'build' => 'latest'
        ]
    ]
);

assertTransfer(
    in_array(
        $response['status'],
        [200, 201],
        true
    ),
    'Transfer test server created'
);

$serverId = (int) (
    $response['body']['server_id'] ?? 0
);

$jobId = (int) (
    $response['body']['job_id'] ?? 0
);

assertTransfer(
    $serverId > 0 && $jobId > 0,
    'Transfer installation job created'
);

echo "Server ID: $serverId\n";
echo "Installation Job ID: $jobId\n";


// ============================================================
// 3. WAIT FOR PAPER INSTALLATION
// ============================================================

echo "Waiting for Paper installation...\n";

waitForInstallation(
    $pdo,
    $jobId
);

assertTransfer(
    true,
    'Transfer Paper installation completed'
);


// ============================================================
// 4. VERIFY STARTUP CONFIGURATION
// ============================================================

$statement = $pdo->prepare("
    SELECT startup_args
    FROM servers
    WHERE id = :id
");

$statement->execute([
    'id' => $serverId
]);

$startupArgs = $statement->fetchColumn();

assertTransfer(
    $startupArgs !== false
    && $startupArgs !== null,
    'Startup configuration persisted'
);


// ============================================================
// 5. WAIT FOR APPLICATION REGISTRATION
// ============================================================

$applicationId = 'server-' . $serverId;

waitForApplicationRegistration(
    $managerAPort,
    $applicationId
);

assertTransfer(
    true,
    'Transfer application registered on Manager A'
);


// ============================================================
// 6. CREATE MIGRATION
// ============================================================

$response = transferApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => $serverId,
        'destination_host_id' => $hostB
    ]
);

assertTransfer(
    $response['status'] === 201,
    'Transfer migration created'
);

$migrationId = (int) (
    $response['body']['migration_id'] ?? 0
);

assertTransfer(
    $migrationId > 0,
    'Transfer migration ID returned'
);

echo "Tracking migration $migrationId\n";


// ============================================================
// 7. WAIT FOR AUTOMATIC TRANSFER
// ============================================================

echo "Waiting for Manager B to download archive...\n";

$migration = waitForTransfer(
    $pdo,
    $migrationId
);

assertTransfer(
    $migration['status'] === 'verifying',
    'Migration entered verification stage'
);

assertTransfer(
    (int) $migration['progress'] === 90,
    'Migration promotion reached 90%'
);

// ============================================================
// 8. VERIFY DESTINATION AGENT
// ============================================================

$statement = $pdo->prepare("
    SELECT id
    FROM agents
    WHERE host_id = :host_id
");

$statement->execute([
    'host_id' => $hostB
]);

$agentBId = (int) $statement->fetchColumn();

assertTransfer(
    $agentBId > 0,
    'Destination agent exists'
);

assertTransfer(
    (int) $migration['destination_agent_id']
        === $agentBId,
    'Transfer claimed by Manager B'
);


// ============================================================
// 9. VERIFY TRANSFER TOKEN CONSUMED
// ============================================================

assertTransfer(
    !empty($migration['transfer_token_used_at']),
    'Transfer token consumed'
);


// ============================================================
// 10. VERIFY DOWNLOADED ARCHIVE
// ============================================================

$downloadRoot =
    getenv('MIGRATION_DOWNLOAD_ROOT')
    ?: '/tmp/orbiteum-manager-b/migration-downloads';

$archivePath = rtrim(
    $downloadRoot,
    '/\\'
) . '/migration-' . $migrationId . '.zip';

assertTransfer(
    is_file($archivePath),
    'Downloaded ZIP exists'
);

$actualSize = filesize(
    $archivePath
);

assertTransfer(
    $actualSize === (int) $migration['archive_size'],
    'Downloaded archive size matches PostgreSQL'
);

$actualSha256 = hash_file(
    'sha256',
    $archivePath
);

assertTransfer(
    is_string($actualSha256)
    && hash_equals(
        $migration['archive_sha256'],
        $actualSha256
    ),
    'Downloaded SHA-256 matches PostgreSQL'
);


// ============================================================
// 11. VERIFY DESTINATION PROMOTION
// ============================================================

echo "\n";
echo "Verifying promoted migration files...\n";

$destinationRoot =
    getenv('INSTALLATION_ROOT')
    ?: '/tmp/orbiteum-manager-b';

$destinationDirectory = rtrim(
    $destinationRoot,
    '/\\'
) . '/servers/migration-transfer-paper';

assertTransfer(
    is_dir($destinationDirectory),
    'Destination installation directory exists'
);

assertTransfer(
    is_file($destinationDirectory . '/paper.jar'),
    'Paper JAR promoted on destination'
);

assertTransfer(
    is_file($destinationDirectory . '/eula.txt'),
    'EULA promoted on destination'
);

assertTransfer(
    is_file($destinationDirectory . '/server.properties'),
    'Server properties promoted on destination'
);

assertTransfer(
    $migration['status'] === 'verifying',
    'Migration remains in verification stage'
);

assertTransfer(
    (int) $migration['progress'] === 90,
    'Migration promotion reached 90%'
);


// ============================================================
// 12. VERIFY SOURCE INSTALLATION PRESERVED
// ============================================================

$sourceDirectory =
    dirname(__DIR__)
    . '/java-manager/servers/migration-transfer-paper';

assertTransfer(
    is_file($sourceDirectory . '/paper.jar'),
    'Source Paper JAR preserved'
);

// ============================================================
// 13. VERIFY DESTINATION PROMOTION
// ============================================================

echo "\n";
echo "Verifying promoted migration files...\n";

$destinationDirectory =
    '/tmp/orbiteum-manager-b/servers/migration-transfer-paper';

assertTransfer(
    is_dir($destinationDirectory),
    'Destination installation directory exists'
);

assertTransfer(
    is_file($destinationDirectory . '/paper.jar'),
    'Paper JAR promoted on destination'
);

assertTransfer(
    is_file($destinationDirectory . '/eula.txt'),
    'EULA promoted on destination'
);

assertTransfer(
    is_file($destinationDirectory . '/server.properties'),
    'Server properties promoted on destination'
);


// ============================================================
// 14. VERIFY SERVER OWNERSHIP UNCHANGED
// ============================================================

$statement = $pdo->prepare("
    SELECT host_id
    FROM servers
    WHERE id = :id
");

$statement->execute([
    'id' => $serverId
]);

$currentHost = $statement->fetchColumn();

assertTransfer(
    $currentHost !== false
    && (int) $currentHost === $hostA,
    'Server ownership remains Host A'
);


// ============================================================
// 15. VERIFY OWNERSHIP SWITCH
// ============================================================

$statement = $pdo->prepare("
    SELECT token
    FROM agents
    WHERE host_id = :host_id
");

$statement->execute([
    'host_id' => $hostB
]);

$agentBToken = $statement->fetchColumn();

assertTransfer(
    is_string($agentBToken)
    && $agentBToken !== '',
    'Destination agent token available'
);

$apiUrl = rtrim(
    getenv('API_URL') ?: 'http://127.0.0.1:8000',
    '/'
);

$context = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' =>
            "Authorization: Bearer "
            . $agentBToken
            . "\r\n",
        'ignore_errors' => true,
        'timeout' => 30
    ]
]);

$response = file_get_contents(
    $apiUrl
    . '/api/agents/migrations/'
    . $migrationId
    . '/switch',
    false,
    $context
);

assertTransfer(
    $response !== false,
    'Ownership switch request completed'
);

$result = json_decode(
    $response,
    true,
    512,
    JSON_THROW_ON_ERROR
);

assertTransfer(
    ($result['status'] ?? null) === 'switching',
    'Migration entered switching state'
);

assertTransfer(
    (int) ($result['progress'] ?? 0) === 95,
    'Migration progress reached 95%'
);

$statement = $pdo->prepare("
    SELECT host_id
    FROM servers
    WHERE id = :id
");

$statement->execute([
    'id' => $serverId
]);

assertTransfer(
    (int) $statement->fetchColumn() === $hostB,
    'Server ownership transferred to Host B'
);

$statement = $pdo->prepare("
    SELECT token
    FROM agents
    WHERE host_id = :host_id
");

$statement->execute([
    'host_id' => $hostA
]);

$agentAToken = $statement->fetchColumn();

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' =>
            "Authorization: Bearer "
            . $agentAToken
            . "\r\n",
        'ignore_errors' => true,
        'timeout' => 15
    ]
]);

$response = file_get_contents(
    rtrim(getenv('API_URL'), '/')
    . '/api/agents/migrations/pending-unregistration',
    false,
    $context
);

echo "Pending unregistration response: "
    . $response
    . "\n";

$statement = $pdo->prepare("
    SELECT status, progress
    FROM server_migrations
    WHERE id = :id
");

$statement->execute([
    'id' => $migrationId
]);

$migration = $statement->fetch(PDO::FETCH_ASSOC);

assertTransfer(
    $migration['status'] === 'switching'
    && (int) $migration['progress'] === 95,
    'Migration state persisted in PostgreSQL'
);

// ============================================================
// 16. VERIFY DESTINATION REGISTRATION AND SOURCE CLEANUP
// ============================================================

echo "\n";
echo "=================================\n";
echo "Testing destination registration and source cleanup\n";
echo "=================================\n";

$appId = 'server-' . $serverId;

function getManagerApplications(
    int $port
): array {

    $response = @file_get_contents(
        "http://127.0.0.1:$port/applications"
    );

    if ($response === false) {
        throw new RuntimeException(
            "Failed loading applications from manager $port"
        );
    }

    return json_decode(
        $response,
        true,
        512,
        JSON_THROW_ON_ERROR
    );
}

function findManagerApplication(
    int $port,
    string $applicationId
): ?array {

    foreach (
        getManagerApplications($port)
        as $application
    ) {

        if (
            ($application['id'] ?? null)
            === $applicationId
        ) {
            return $application;
        }
    }

    return null;
}

// ============================================================
// 16.1 WAIT FOR DESTINATION REGISTRATION
// ============================================================

$registered = false;

for ($i = 0; $i < 30; $i++) {

    $application = findManagerApplication(
        9001,
        $appId
    );

    if ($application !== null) {
        $registered = true;
        break;
    }

    sleep(2);
}

assertTransfer(
    $registered,
    'Migrated application registered on Manager B'
);

// ============================================================
// 16.2 VERIFY DESTINATION APPLICATION STOPPED
// ============================================================

$application = findManagerApplication(
    9001,
    $appId
);

assertTransfer(
    ($application['running'] ?? true) === false,
    'Migrated application remains stopped'
);

// ============================================================
// 16.3 WAIT FOR SOURCE UNREGISTRATION
// ============================================================

$unregistered = false;

for ($i = 0; $i < 30; $i++) {

    $application = findManagerApplication(
        9000,
        $appId
    );

    if ($application === null) {
        $unregistered = true;
        break;
    }

    sleep(2);
}

assertTransfer(
    $unregistered,
    'Migrated application unregistered from Manager A'
);

// ============================================================
// 16.4 VERIFY SOURCE FILES PRESERVED
// ============================================================

$sourceDirectory =
    dirname(__DIR__)
    . '/java-manager/servers/migration-transfer-paper';

assertTransfer(
    is_file($sourceDirectory . '/paper.jar'),
    'Source files preserved after unregistration'
);

// ============================================================
// 16.5 VERIFY DESTINATION FILES PRESERVED
// ============================================================

$destinationDirectory =
    '/tmp/orbiteum-manager-b/servers/migration-transfer-paper';

assertTransfer(
    is_file($destinationDirectory . '/paper.jar'),
    'Destination files preserved after registration'
);

// ============================================================
// 16.6 VERIFY MIGRATION STILL AWAITS COMPLETION
// ============================================================

$statement = $pdo->prepare("
    SELECT status, progress
    FROM server_migrations
    WHERE id = :id
");

$statement->execute([
    'id' => $migrationId
]);

$migration = $statement->fetch(
    PDO::FETCH_ASSOC
);

assertTransfer(
    $migration['status'] === 'switching'
    && (int) $migration['progress'] === 95,
    'Migration remains at 95% awaiting verification'
);

echo "\n";
echo "=================================\n";
echo "Destination registration and source cleanup succeeded\n";
echo "=================================\n";


// ============================================================
// SUMMARY
// ============================================================

echo "\n";
echo "=================================\n";
echo "Migration transfer succeeded\n";
echo "=================================\n";

echo "Migration ID : $migrationId\n";
echo "Server ID    : $serverId\n";
echo "Progress     : {$migration['progress']}%\n";
echo "Archive      : $archivePath\n";

echo "=================================\n";