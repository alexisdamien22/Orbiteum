<?php

declare(strict_types=1);

// ============================================================
// ORBITEUM - MIGRATION PREPARATION INTEGRATION TEST
//
// Requirements:
// - PostgreSQL running
// - PHP API running
// - Manager A running on port 9000
// - Manager B running on port 9001
// - Migration polling enabled
// - Paper installer available
//
// Tests:
// 1. Agent registration
// 2. Dedicated Paper installation
// 3. Application registration
// 4. Application isolation
// 5. Source application startup
// 6. Migration creation
// 7. Host-specific migration claiming
// 8. Source application shutdown
// 9. Migration preparation completion
// 10. Cross-host authorization
// 11. Ownership preservation
// ============================================================


// ============================================================
// ASSERTION HELPER
// ============================================================

function assertMigrationPreparation(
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

function migrationRequest(
    string $method,
    string $path,
    ?array $payload = null,
    ?string $token = null
): array {

    $apiUrl = rtrim(
        getenv('API_URL') ?: 'http://127.0.0.1:8000',
        '/'
    );

    $headers = [
        'Content-Type: application/json'
    ];

    if ($token !== null) {
        $headers[] =
            'Authorization: Bearer ' . $token;
    }

    $options = [
        'http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers) . "\r\n",
            'ignore_errors' => true,
            'timeout' => 30
        ]
    ];

    if ($payload !== null) {

        $options['http']['content'] =
            json_encode(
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

function waitForMigrationArchive(
    PDO $pdo,
    int $migrationId,
    int $timeoutSeconds = 180
): array {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $migration = getMigrationRecord(
            $pdo,
            $migrationId
        );

        echo "Migration progress: "
            . $migration['progress']
            . "%\n";

        if (
            $migration['status'] === 'transferring'
            && (int) $migration['progress'] >= 40
            && !empty($migration['archive_sha256'])
        ) {
            return $migration;
        }

        if (
            in_array(
                $migration['status'],
                ['failed', 'cancelled', 'rolled_back'],
                true
            )
        ) {
            throw new RuntimeException(
                'Migration failed: '
                . (
                    $migration['error_message']
                    ?? $migration['status']
                )
            );
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Migration $migrationId archive was not ready"
    );
}


// ============================================================
// MANAGER HTTP REQUEST HELPER
// ============================================================

function managerMigrationRequest(
    int $port,
    string $method,
    string $path
): array {

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'ignore_errors' => true,
            'timeout' => 30
        ]
    ]);

    $response = @file_get_contents(
        "http://127.0.0.1:$port$path",
        false,
        $context
    );

    if ($response === false) {

        throw new RuntimeException(
            "Manager request failed: $method $path"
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

function getMigrationRecord(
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
            claimed_at,
            destination_agent_id,
            transfer_claimed_at,
            status,
            progress,
            archive_size,
            archive_sha256,
            transfer_token_hash,
            transfer_token_expires_at,
            transfer_token_used_at,
            error_message,
            started_at,
            completed_at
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


function waitForMigrationStatus(
    PDO $pdo,
    int $migrationId,
    string $expectedStatus,
    int $timeoutSeconds = 180
): array {

    $deadline = time() + $timeoutSeconds;

    $lastStatus = '';

    while (time() < $deadline) {

        $migration = getMigrationRecord(
            $pdo,
            $migrationId
        );

        $lastStatus = $migration['status'];

        echo "Migration status: $lastStatus\n";

        if ($lastStatus === $expectedStatus) {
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
        "Migration $migrationId expected "
        . "'$expectedStatus', got '$lastStatus'"
    );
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

        $status = $job['status'];

        echo "Installation status: $status\n";

        if ($status === 'completed') {
            return;
        }

        if (
            $status === 'failed'
            || $status === 'cancelled'
        ) {

            throw new RuntimeException(
                'Paper installation failed: '
                . (
                    $job['error_message']
                    ?? $status
                )
            );
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Paper installation timed out"
    );
}


function getServerHost(
    PDO $pdo,
    int $serverId
): int {

    $statement = $pdo->prepare("
        SELECT host_id
        FROM servers
        WHERE id = :id
    ");

    $statement->execute([
        'id' => $serverId
    ]);

    $hostId = $statement->fetchColumn();

    if ($hostId === false) {

        throw new RuntimeException(
            "Server $serverId not found"
        );
    }

    return (int) $hostId;
}


function getApplicationState(
    int $port,
    string $applicationId
): ?array {

    $response = managerMigrationRequest(
        $port,
        'GET',
        '/applications'
    );

    if ($response['status'] !== 200) {
        return null;
    }

    foreach ($response['body'] as $application) {

        if (
            ($application['id'] ?? null)
            === $applicationId
        ) {

            return $application;
        }
    }

    return null;
}


function waitForApplicationRegistered(
    int $port,
    string $applicationId,
    int $timeoutSeconds = 60
): array {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $application = getApplicationState(
            $port,
            $applicationId
        );

        if ($application !== null) {
            return $application;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Application $applicationId not registered"
    );
}


function waitForApplicationRunning(
    int $port,
    string $applicationId,
    int $timeoutSeconds = 60
): void {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $application = getApplicationState(
            $port,
            $applicationId
        );

        if (
            $application !== null
            && ($application['running'] ?? false) === true
        ) {
            return;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Application $applicationId did not start"
    );
}


function waitForApplicationStopped(
    int $port,
    string $applicationId,
    int $timeoutSeconds = 60
): void {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $application = getApplicationState(
            $port,
            $applicationId
        );

        if (
            $application !== null
            && ($application['running'] ?? true) === false
        ) {
            return;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Application $applicationId did not stop"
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

echo "\n";
echo "=================================\n";
echo "Migration preparation integration\n";
echo "=================================\n";


// ============================================================
// 1. VERIFY REGISTERED AGENTS
// ============================================================

$statement = $pdo->prepare("
    SELECT
        id,
        host_id,
        token
    FROM agents
    WHERE host_id IN (:host_a, :host_b)
");

$statement->execute([
    'host_a' => $hostA,
    'host_b' => $hostB
]);

$agents = [];

foreach (
    $statement->fetchAll(PDO::FETCH_ASSOC)
    as $agent
) {

    $agents[(int) $agent['host_id']] = $agent;
}

assertMigrationPreparation(
    isset($agents[$hostA], $agents[$hostB]),
    'Both agents registered'
);

$agentA = $agents[$hostA];
$agentB = $agents[$hostB];


// ============================================================
// 2. GET MINECRAFT AND PAPER SOFTWARE
// ============================================================

$gameId = (int) $pdo->query("
    SELECT id
    FROM games
    WHERE slug = 'minecraft'
")->fetchColumn();

$softwareId = (int) $pdo->query("
    SELECT id
    FROM server_software
    WHERE slug = 'paper'
")->fetchColumn();

assertMigrationPreparation(
    $gameId > 0 && $softwareId > 0,
    'Minecraft and Paper available'
);


// ============================================================
// 3. CREATE DEDICATED PAPER SERVER
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/servers',
    [
        'host_id' => $hostA,
        'game_id' => $gameId,
        'software_id' => $softwareId,
        'name' => 'Migration Preparation Paper',
        'install_path' =>
            'servers/migration-preparation-paper',
        'configuration' => [
            'name' => 'Migration Preparation Paper',
            'minecraftVersion' => '26.3',
            'build' => 'latest'
        ]
    ]
);

assertMigrationPreparation(
    in_array(
        $response['status'],
        [200, 201],
        true
    ),
    'Migration test server created'
);

$serverId = (int) (
    $response['body']['server_id'] ?? 0
);

$jobId = (int) (
    $response['body']['job_id'] ?? 0
);

assertMigrationPreparation(
    $serverId > 0 && $jobId > 0,
    'Migration installation job created'
);

echo "Server ID: $serverId\n";
echo "Installation Job ID: $jobId\n";


// ============================================================
// 4. WAIT FOR PAPER INSTALLATION
// ============================================================

echo "Waiting for Paper installation...\n";

waitForInstallation(
    $pdo,
    $jobId
);

assertMigrationPreparation(
    true,
    'Migration Paper installation completed'
);


// ============================================================
// 5. VERIFY STARTUP CONFIGURATION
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

assertMigrationPreparation(
    $startupArgs !== false
    && $startupArgs !== null,
    'Startup configuration persisted'
);


// ============================================================
// 6. VERIFY APPLICATION REGISTRATION
// ============================================================

$applicationId = 'server-' . $serverId;

$application = waitForApplicationRegistered(
    9000,
    $applicationId
);

assertMigrationPreparation(
    $application['id'] === $applicationId,
    'Paper application registered on Manager A'
);

assertMigrationPreparation(
    getApplicationState(
        9001,
        $applicationId
    ) === null,
    'Paper application absent from Manager B'
);


// ============================================================
// 7. START PAPER
// ============================================================

if (
    ($application['running'] ?? false) !== true
) {

    $response = managerMigrationRequest(
        9000,
        'POST',
        '/applications/start?id='
        . urlencode($applicationId)
    );

    assertMigrationPreparation(
        $response['status'] === 200,
        'Paper start request succeeded'
    );
}

waitForApplicationRunning(
    9000,
    $applicationId
);

assertMigrationPreparation(
    true,
    'Paper running before migration'
);


// ============================================================
// 8. CREATE MIGRATION
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => $serverId,
        'destination_host_id' => $hostB
    ]
);

assertMigrationPreparation(
    $response['status'] === 201,
    'Migration created'
);

$migrationId = (int) (
    $response['body']['migration_id'] ?? 0
);

assertMigrationPreparation(
    $migrationId > 0,
    'Migration ID returned'
);

echo "Migration ID: $migrationId\n";


// ============================================================
// 9. WAIT FOR MIGRATION PREPARATION
// ============================================================

echo "Waiting for Manager A to prepare migration...\n";

$migration = waitForMigrationStatus(
    $pdo,
    $migrationId,
    'transferring'
);

assertMigrationPreparation(
    (int) $migration['claimed_by_agent_id']
        === (int) $agentA['id'],
    'Migration claimed by Agent A'
);

assertMigrationPreparation(
    (int) $migration['source_host_id']
        === $hostA,
    'Migration belongs to Host A'
);

assertMigrationPreparation(
    (int) $migration['destination_host_id']
        === $hostB,
    'Migration targets Host B'
);

assertMigrationPreparation(
    !empty($migration['claimed_at']),
    'Migration claim timestamp recorded'
);

assertMigrationPreparation(
    !empty($migration['started_at']),
    'Migration start timestamp recorded'
);

assertMigrationPreparation(
    (int) $migration['progress'] >= 20,
    'Migration preparation progress recorded'
);


// ============================================================
// 10. VERIFY PAPER STOPPED
// ============================================================

waitForApplicationStopped(
    9000,
    $applicationId
);

assertMigrationPreparation(
    true,
    'Paper stopped before transfer'
);


// ============================================================
// 11. VERIFY SERVER OWNERSHIP UNCHANGED
// ============================================================

assertMigrationPreparation(
    getServerHost(
        $pdo,
        $serverId
    ) === $hostA,
    'Server ownership remains Host A'
);


// ============================================================
// 12. VERIFY CROSS-HOST PREPARATION REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/prepared",
    null,
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Agent B cannot prepare Agent A migration'
);


// ============================================================
// 13. VERIFY UNAUTHENTICATED ACCESS REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/prepared"
);

assertMigrationPreparation(
    $response['status'] === 401,
    'Unauthenticated preparation rejected'
);

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim'
);

assertMigrationPreparation(
    $response['status'] === 401,
    'Unauthenticated migration claim rejected'
);


// ============================================================
// 14. VERIFY DESTINATION AGENT CANNOT CLAIM
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim',
    null,
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Destination agent claim endpoint accessible'
);

$claimedMigration =
    $response['body']['migration'] ?? null;

assertMigrationPreparation(
    $claimedMigration === null
    || (int) ($claimedMigration['id'] ?? 0)
        !== $migrationId,
    'Agent B cannot claim Host A migration'
);


// ============================================================
// 15. VERIFY MIGRATION STILL AWAITS TRANSFER
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration awaiting file transfer'
);

assertMigrationPreparation(
    getServerHost(
        $pdo,
        $serverId
    ) === $hostA,
    'Ownership unchanged after preparation'
);

// ============================================================
// 16. MIGRATION ARCHIVE VERIFICATION
// ============================================================

echo "\n";
echo "=================================\n";
echo "Verifying migration archive\n";
echo "=================================\n";

// ============================================================
// 16.1 WAIT FOR ARCHIVE READY
// ============================================================

$migration = waitForMigrationArchive(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration remains in transferring state'
);

assertMigrationPreparation(
    (int) $migration['progress'] === 40,
    'Migration progress updated to 40%'
);

// ============================================================
// 16.2 VERIFY ARCHIVE METADATA
// ============================================================

$archiveSize = (int) (
    $migration['archive_size'] ?? 0
);

$archiveSha256 =
    $migration['archive_sha256'] ?? '';

assertMigrationPreparation(
    $archiveSize > 0,
    'Archive size recorded'
);

assertMigrationPreparation(
    preg_match(
        '/^[a-f0-9]{64}$/',
        $archiveSha256
    ) === 1,
    'Archive SHA-256 recorded'
);

// ============================================================
// 16.3 LOCATE ARCHIVE FILE
// ============================================================

$archiveRoot = getenv('MIGRATION_ARCHIVE_ROOT')
    ?: dirname(__DIR__)
        . '/java-manager/data/migration-archives';

$archivePath = rtrim(
    $archiveRoot,
    '/\\'
) . '/migration-' . $migrationId . '.zip';

assertMigrationPreparation(
    is_file($archivePath),
    'Migration archive exists'
);

// ============================================================
// 16.4 VERIFY ARCHIVE SIZE
// ============================================================

$actualSize = filesize(
    $archivePath
);

assertMigrationPreparation(
    $actualSize === $archiveSize,
    'Archive size matches PostgreSQL'
);

// ============================================================
// 16.5 VERIFY SHA-256 CHECKSUM
// ============================================================

$actualSha256 = hash_file(
    'sha256',
    $archivePath
);

assertMigrationPreparation(
    hash_equals(
        $archiveSha256,
        $actualSha256
    ),
    'Archive SHA-256 matches PostgreSQL'
);

// ============================================================
// 16.6 VERIFY ZIP CONTENTS
// ============================================================

$zip = new ZipArchive();

$opened = $zip->open(
    $archivePath
);

assertMigrationPreparation(
    $opened === true,
    'Migration archive is a valid ZIP'
);

$paperJarFound = false;
$eulaFound = false;
$propertiesFound = false;

for ($i = 0; $i < $zip->numFiles; $i++) {

    $filename = $zip->getNameIndex($i);

    if ($filename === 'paper.jar') {
        $paperJarFound = true;
    }

    if ($filename === 'eula.txt') {
        $eulaFound = true;
    }

    if ($filename === 'server.properties') {
        $propertiesFound = true;
    }
}

$zip->close();

assertMigrationPreparation(
    $paperJarFound,
    'Paper JAR included in archive'
);

assertMigrationPreparation(
    $eulaFound,
    'EULA included in archive'
);

assertMigrationPreparation(
    $propertiesFound,
    'server.properties included in archive'
);

// ============================================================
// 16.7 VERIFY CROSS-HOST ARCHIVE UPDATE REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/archive-ready",
    [
        'archive_size' => 12345,
        'archive_sha256' => str_repeat('a', 64)
    ],
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Agent B cannot update Agent A archive metadata'
);

// ============================================================
// 16.8 VERIFY ARCHIVE METADATA UNCHANGED
// ============================================================

$migrationAfter = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    (int) $migrationAfter['archive_size']
        === $archiveSize,
    'Archive size unchanged after unauthorized request'
);

assertMigrationPreparation(
    hash_equals(
        $archiveSha256,
        $migrationAfter['archive_sha256']
    ),
    'Archive checksum unchanged after unauthorized request'
);

// ============================================================
// 16.9 VERIFY SERVER OWNERSHIP UNCHANGED
// ============================================================

assertMigrationPreparation(
    getServerHost(
        $pdo,
        $serverId
    ) === $hostA,
    'Server ownership unchanged after archiving'
);

echo "\n";
echo "=================================\n";
echo "Migration archive verification succeeded\n";
echo "=================================\n";

// ============================================================
// 17. DESTINATION TRANSFER CLAIMING
// ============================================================

echo "\n";
echo "=================================\n";
echo "Testing destination transfer claiming\n";
echo "=================================\n";

// ============================================================
// 17.1 VERIFY ARCHIVE READY
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration ready for destination transfer'
);

assertMigrationPreparation(
    (int) $migration['progress'] === 40,
    'Archive preparation completed at 40%'
);

assertMigrationPreparation(
    (int) $migration['archive_size'] > 0,
    'Archive size available'
);

assertMigrationPreparation(
    preg_match(
        '/^[a-f0-9]{64}$/',
        $migration['archive_sha256'] ?? ''
    ) === 1,
    'Archive checksum available'
);

// ============================================================
// 17.2 VERIFY SOURCE MANAGER CANNOT CLAIM TRANSFER
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim-transfer',
    null,
    $agentA['token']
);

echo "Source claim HTTP status: "
    . $response['status']
    . "\n";

echo "Source claim response: "
    . json_encode(
        $response['body'],
        JSON_PRETTY_PRINT
    )
    . "\n";

assertMigrationPreparation(
    $response['status'] === 200,
    'Source agent transfer claim endpoint accessible'
);

$sourceClaim = $response['body']['migration'] ?? null;

assertMigrationPreparation(
    $sourceClaim === null
    || (int) ($sourceClaim['id'] ?? 0) !== $migrationId,
    'Agent A cannot claim its own outgoing transfer'
);

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    $migration['destination_agent_id'] === null,
    'Migration not reserved by source agent'
);

// ============================================================
// 17.3 DESTINATION MANAGER CLAIMS TRANSFER
// ============================================================

echo "[STEP] Manager B claiming transfer\n";

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim-transfer',
    null,
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Destination transfer claim request succeeded'
);

$claimedTransfer = $response['body']['migration'] ?? null;

assertMigrationPreparation(
    is_array($claimedTransfer),
    'Destination received a transfer assignment'
);

assertMigrationPreparation(
    (int) ($claimedTransfer['id'] ?? 0) === $migrationId,
    'Manager B claimed the expected migration'
);

assertMigrationPreparation(
    (int) ($claimedTransfer['server_id'] ?? 0) === $serverId,
    'Transfer references correct server'
);

assertMigrationPreparation(
    (int) ($claimedTransfer['source_host_id'] ?? 0) === $hostA,
    'Transfer references correct source host'
);

assertMigrationPreparation(
    (int) ($claimedTransfer['destination_host_id'] ?? 0) === $hostB,
    'Transfer references correct destination host'
);

// ============================================================
// 17.4 VERIFY SOURCE MANAGER URL
// ============================================================

$sourceAgentUrl = rtrim(
    (string) ($claimedTransfer['source_agent_url'] ?? ''),
    '/'
);

assertMigrationPreparation(
    $sourceAgentUrl !== '',
    'Source manager URL returned'
);

$expectedSourceUrl = rtrim(
    getenv('MANAGER_A_URL')
        ?: 'http://127.0.0.1:9000',
    '/'
);

assertMigrationPreparation(
    $sourceAgentUrl === $expectedSourceUrl,
    'Correct source manager URL returned'
);

// ============================================================
// 17.5 VERIFY TRANSFER METADATA
// ============================================================

assertMigrationPreparation(
    (int) ($claimedTransfer['archive_size'] ?? 0)
        === (int) $migration['archive_size'],
    'Transfer archive size matches PostgreSQL'
);

assertMigrationPreparation(
    hash_equals(
        $migration['archive_sha256'],
        (string) ($claimedTransfer['archive_sha256'] ?? '')
    ),
    'Transfer archive checksum matches PostgreSQL'
);

// ============================================================
// 17.6 VERIFY DATABASE CLAIM TRACKING
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    (int) $migration['destination_agent_id']
        === (int) $agentB['id'],
    'Destination agent ID recorded'
);

assertMigrationPreparation(
    !empty($migration['transfer_claimed_at']),
    'Transfer claim timestamp recorded'
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration remains in transferring state'
);

assertMigrationPreparation(
    (int) $migration['progress'] === 50,
    'Migration progress advanced to 50%'
);

assertMigrationPreparation(
    (int) $migration['claimed_by_agent_id']
        === (int) $agentA['id'],
    'Source agent ownership preserved'
);

// ============================================================
// 17.7 VERIFY REPEATED CLAIM REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim-transfer',
    null,
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Repeated transfer claim request handled'
);

$repeatedClaim = $response['body']['migration'] ?? null;

assertMigrationPreparation(
    $repeatedClaim === null
    || (int) ($repeatedClaim['id'] ?? 0) !== $migrationId,
    'Same transfer cannot be claimed twice'
);

// ============================================================
// 17.8 VERIFY SOURCE STILL CANNOT CLAIM
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim-transfer',
    null,
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Source agent claim request handled'
);

$sourceClaim = $response['body']['migration'] ?? null;

assertMigrationPreparation(
    $sourceClaim === null
    || (int) ($sourceClaim['id'] ?? 0) !== $migrationId,
    'Source agent cannot claim reserved transfer'
);

// ============================================================
// 17.9 VERIFY UNAUTHENTICATED CLAIM REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    '/api/agents/migrations/claim-transfer'
);

assertMigrationPreparation(
    $response['status'] === 401,
    'Unauthenticated transfer claim rejected'
);

// ============================================================
// 17.10 VERIFY DATABASE OWNERSHIP UNCHANGED
// ============================================================

assertMigrationPreparation(
    getServerHost(
        $pdo,
        $serverId
    ) === $hostA,
    'Server ownership remains with source host'
);

// ============================================================
// 17.11 VERIFY TRANSFER CLAIM PERSISTENCE
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    (int) $migration['destination_agent_id']
        === (int) $agentB['id'],
    'Destination ownership preserved'
);

assertMigrationPreparation(
    (int) $migration['progress'] === 50,
    'Transfer reservation progress preserved'
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration awaits actual file transfer'
);

echo "\n";
echo "=================================\n";
echo "Destination transfer claiming succeeded\n";
echo "=================================\n";

echo "Migration ID       : $migrationId\n";
echo "Server ID          : $serverId\n";
echo "Source Agent       : {$agentA['id']}\n";
echo "Destination Agent  : {$agentB['id']}\n";
echo "Source URL         : $sourceAgentUrl\n";
echo "Progress           : {$migration['progress']}%\n";

echo "=================================\n";

// ============================================================
// 18. TRANSFER TOKEN AUTHORIZATION
// ============================================================

echo "\n";
echo "=================================\n";
echo "Testing migration transfer tokens\n";
echo "=================================\n";

// ============================================================
// 18.1 VERIFY TRANSFER RESERVED
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration remains in transferring state'
);

assertMigrationPreparation(
    (int) $migration['progress'] === 50,
    'Transfer reserved at 50%'
);

assertMigrationPreparation(
    (int) $migration['destination_agent_id']
        === (int) $agentB['id'],
    'Transfer belongs to Agent B'
);

// ============================================================
// 18.2 VERIFY SOURCE CANNOT ISSUE TOKEN
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/transfer-token",
    null,
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Source agent cannot issue destination token'
);

// ============================================================
// 18.3 DESTINATION REQUESTS TOKEN
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/transfer-token",
    null,
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Destination transfer token issued'
);

$transferToken =
    $response['body']['transfer_token'] ?? '';

assertMigrationPreparation(
    is_string($transferToken)
    && preg_match('/^[a-f0-9]{64}$/', $transferToken) === 1,
    'Transfer token has valid format'
);

assertMigrationPreparation(
    (int) ($response['body']['expires_in'] ?? 0) === 300,
    'Transfer token expires in five minutes'
);

// ============================================================
// 18.4 VERIFY TOKEN HASH PERSISTENCE
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    hash_equals(
        hash('sha256', $transferToken),
        (string) $migration['transfer_token_hash']
    ),
    'Transfer token hash stored correctly'
);

assertMigrationPreparation(
    $migration['transfer_token_hash'] !== $transferToken,
    'Raw transfer token not stored'
);

assertMigrationPreparation(
    !empty($migration['transfer_token_expires_at']),
    'Token expiration timestamp recorded'
);

assertMigrationPreparation(
    $migration['transfer_token_used_at'] === null,
    'Token initially unused'
);

// ============================================================
// 18.5 DESTINATION CANNOT VALIDATE TOKEN
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => $transferToken
    ],
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Destination cannot validate source token'
);

// ============================================================
// 18.6 INVALID TOKEN REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => str_repeat('a', 64)
    ],
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Invalid transfer token rejected'
);

// ============================================================
// 18.7 MALFORMED TOKEN REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => 'invalid-token'
    ],
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 400,
    'Malformed transfer token rejected'
);

// ============================================================
// 18.8 VALID TOKEN ACCEPTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => $transferToken
    ],
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Valid transfer token accepted'
);

assertMigrationPreparation(
    ($response['body']['valid'] ?? false) === true,
    'Transfer token validation confirmed'
);

// ============================================================
// 18.9 VERIFY TOKEN CONSUMED
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    !empty($migration['transfer_token_used_at']),
    'Transfer token marked as used'
);

// ============================================================
// 18.10 REUSED TOKEN REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => $transferToken
    ],
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Reused transfer token rejected'
);

// ============================================================
// 18.11 EXPIRED TOKEN REJECTED
// ============================================================

// Request a fresh token.

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/transfer-token",
    null,
    $agentB['token']
);

assertMigrationPreparation(
    $response['status'] === 200,
    'Replacement transfer token issued'
);

$expiredToken =
    $response['body']['transfer_token'] ?? '';

assertMigrationPreparation(
    is_string($expiredToken)
    && $expiredToken !== '',
    'Replacement token received'
);

// Simulate expiration directly in the test database.

$statement = $pdo->prepare("
    UPDATE server_migrations
    SET transfer_token_expires_at =
        NOW() - INTERVAL '1 minute'
    WHERE id = :id
");

$statement->execute([
    'id' => $migrationId
]);

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => $expiredToken
    ],
    $agentA['token']
);

assertMigrationPreparation(
    $response['status'] === 403,
    'Expired transfer token rejected'
);

// ============================================================
// 18.12 UNAUTHENTICATED REQUESTS REJECTED
// ============================================================

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/transfer-token"
);

assertMigrationPreparation(
    $response['status'] === 401,
    'Unauthenticated token issuance rejected'
);

$response = migrationRequest(
    'POST',
    "/api/agents/migrations/$migrationId/validate-transfer-token",
    [
        'transfer_token' => $transferToken
    ]
);

assertMigrationPreparation(
    $response['status'] === 401,
    'Unauthenticated token validation rejected'
);

// ============================================================
// 18.13 VERIFY MIGRATION STATE UNCHANGED
// ============================================================

$migration = getMigrationRecord(
    $pdo,
    $migrationId
);

assertMigrationPreparation(
    $migration['status'] === 'transferring',
    'Migration status unchanged'
);

assertMigrationPreparation(
    (int) $migration['progress'] === 50,
    'Migration progress remains 50%'
);

assertMigrationPreparation(
    (int) $migration['claimed_by_agent_id']
        === (int) $agentA['id'],
    'Source agent ownership preserved'
);

assertMigrationPreparation(
    (int) $migration['destination_agent_id']
        === (int) $agentB['id'],
    'Destination agent ownership preserved'
);

assertMigrationPreparation(
    getServerHost($pdo, $serverId) === $hostA,
    'Server ownership unchanged'
);

echo "\n";
echo "=================================\n";
echo "Transfer token authorization succeeded\n";
echo "=================================\n";


// ============================================================
// SUMMARY
// ============================================================

echo "\n";
echo "=================================\n";
echo "Migration preparation succeeded\n";
echo "=================================\n";

echo "Migration ID     : $migrationId\n";
echo "Server ID        : $serverId\n";
echo "Source Host      : $hostA\n";
echo "Destination Host : $hostB\n";
echo "Claimed Agent    : {$agentA['id']}\n";
echo "Status           : {$migration['status']}\n";
echo "Progress         : {$migration['progress']}%\n";

echo "=================================\n";