<?php

declare(strict_types=1);

// ============================================================
// ORBITEUM MIGRATION PREPARATION INTEGRATION TEST
//
// Requires:
// - PostgreSQL and PHP API running
// - Manager A on port 9000
// - Manager B on port 9001
// - Migration polling enabled
// - A successfully installed Paper server on Host A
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
// HTTP HELPERS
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
            "Manager request failed: $path"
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
            status,
            progress,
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
    int $timeoutSeconds = 120
): array {

    $deadline = time() + $timeoutSeconds;

    $lastStatus = '';

    while (time() < $deadline) {

        $migration = getMigrationRecord(
            $pdo,
            $migrationId
        );

        $lastStatus = $migration['status'];

        if ($lastStatus === $expectedStatus) {
            return $migration;
        }

        if (
            in_array(
                $lastStatus,
                ['failed', 'cancelled', 'rolled_back'],
                true
            )
        ) {
            throw new RuntimeException(
                "Migration failed: "
                . ($migration['error_message'] ?? $lastStatus)
            );
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Migration $migrationId expected "
        . "'$expectedStatus', got '$lastStatus'"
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

    return (int) $statement->fetchColumn();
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
// 1. GET REGISTERED AGENTS
// ============================================================

$statement = $pdo->prepare("
    SELECT id, host_id, token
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
// 2. FIND INSTALLED PAPER SERVER ON HOST A
// ============================================================

$statement = $pdo->prepare("
    SELECT
        s.id,
        s.name,
        s.host_id,
        s.install_path
    FROM servers s
    JOIN server_software sw
        ON sw.id = s.software_id
    WHERE s.host_id = :host_id
      AND sw.slug = 'paper'
      AND s.startup_args IS NOT NULL
      AND jsonb_array_length(s.startup_args) > 0
      AND EXISTS (
          SELECT 1
          FROM installation_jobs j
          WHERE j.server_id = s.id
            AND j.status = 'completed'
      )
    ORDER BY s.id
    LIMIT 1
");

$statement->execute([
    'host_id' => $hostA
]);

$server = $statement->fetch(
    PDO::FETCH_ASSOC
);

assertMigrationPreparation(
    $server !== false,
    'Installed Paper server found on Host A'
);

$serverId = (int) $server['id'];

$applicationId = 'server-' . $serverId;

echo "Using server $serverId\n";

// ============================================================
// 3. VERIFY APPLICATION REGISTERED
// ============================================================

$application = getApplicationState(
    9000,
    $applicationId
);

assertMigrationPreparation(
    $application !== null,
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
// 4. START PAPER BEFORE MIGRATION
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

$running = false;

for ($i = 0; $i < 30; $i++) {

    $application = getApplicationState(
        9000,
        $applicationId
    );

    if (
        $application !== null
        && ($application['running'] ?? false) === true
    ) {
        $running = true;
        break;
    }

    sleep(2);
}

assertMigrationPreparation(
    $running,
    'Paper running before migration'
);

// ============================================================
// 5. CREATE MIGRATION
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

echo "Created migration $migrationId\n";

// ============================================================
// 6. WAIT FOR SOURCE MANAGER PREPARATION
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
    (int) $migration['source_host_id'] === $hostA,
    'Migration belongs to Host A'
);

assertMigrationPreparation(
    (int) $migration['destination_host_id'] === $hostB,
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
    (int) $migration['progress'] === 20,
    'Migration progress updated to 20'
);

// ============================================================
// 7. VERIFY PAPER STOPPED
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
// 8. VERIFY SERVER OWNERSHIP UNCHANGED
// ============================================================

assertMigrationPreparation(
    getServerHost($pdo, $serverId) === $hostA,
    'Server ownership remains Host A'
);

// ============================================================
// 9. VERIFY CROSS-HOST PREPARATION REJECTED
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
// 10. VERIFY UNAUTHENTICATED ACCESS REJECTED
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
// 11. VERIFY DESTINATION AGENT CANNOT CLAIM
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

assertMigrationPreparation(
    ($response['body']['migration'] ?? 'missing') === null,
    'Agent B cannot claim Host A migration'
);

// ============================================================
// 12. VERIFY MIGRATION STILL AWAITS TRANSFER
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
    getServerHost($pdo, $serverId) === $hostA,
    'Ownership unchanged after preparation'
);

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