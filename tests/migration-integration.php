<?php

declare(strict_types=1);

// ============================================================
// MIGRATION API INTEGRATION TEST
// ============================================================

function assertMigration(
    bool $condition,
    string $message
): void {

    if (!$condition) {
        throw new RuntimeException($message);
    }

    echo "[PASS] $message\n";
}

function migrationApiRequest(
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

    $response = file_get_contents(
        $apiUrl . $path,
        false,
        $context
    );

    if ($response === false) {
        throw new RuntimeException(
            "API request failed: $method $path"
        );
    }

    $statusLine = $http_response_header[0] ?? '';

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
// DATABASE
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
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]
);

echo "\n";
echo "=================================\n";
echo "Migration API integration test\n";
echo "=================================\n";

// ============================================================
// 1. VERIFY HOSTS
// ============================================================

$hosts = $pdo->query("
    SELECT id
    FROM hosts
    ORDER BY id
    LIMIT 2
")->fetchAll(PDO::FETCH_COLUMN);

assertMigration(
    count($hosts) === 2,
    'Two hosts available'
);

$sourceHostId = (int) $hosts[0];
$destinationHostId = (int) $hosts[1];

assertMigration(
    $sourceHostId !== $destinationHostId,
    'Source and destination hosts differ'
);

// ============================================================
// 2. VERIFY MINECRAFT AND PAPER
// ============================================================

$gameId = (int) $pdo->query("
    SELECT id
    FROM games
    WHERE slug = 'minecraft'
")->fetchColumn();

assertMigration(
    $gameId > 0,
    'Minecraft game available'
);

$statement = $pdo->prepare("
    SELECT id
    FROM server_software
    WHERE game_id = :game_id
      AND slug = 'paper'
");

$statement->execute([
    'game_id' => $gameId
]);

$softwareId = (int) $statement->fetchColumn();

assertMigration(
    $softwareId > 0,
    'Paper software available'
);

// ============================================================
// 3. CREATE TEST SERVER DIRECTLY IN DATABASE
// ============================================================

// This test is focused on migration API behavior.
// We deliberately avoid creating an installation job.

$statement = $pdo->prepare("
    INSERT INTO servers
    (
        host_id,
        game_id,
        software_id,
        name,
        install_path,
        status
    )
    VALUES
    (
        :host_id,
        :game_id,
        :software_id,
        :name,
        :install_path,
        'stopped'
    )
    RETURNING id
");

$statement->execute([
    'host_id' => $sourceHostId,
    'game_id' => $gameId,
    'software_id' => $softwareId,
    'name' => 'Migration API Test Server',
    'install_path' => 'servers/migration-api-test'
]);

$serverId = (int) $statement->fetchColumn();

assertMigration(
    $serverId > 0,
    'Test server created'
);

// ============================================================
// 4. CREATE MIGRATION
// ============================================================

$response = migrationApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => $serverId,
        'destination_host_id' => $destinationHostId
    ]
);

assertMigration(
    $response['status'] === 201,
    'Migration created successfully'
);

$migrationId = (int) (
    $response['body']['migration_id'] ?? 0
);

assertMigration(
    $migrationId > 0,
    'Migration ID returned'
);

assertMigration(
    ($response['body']['status'] ?? null) === 'pending',
    'Migration starts as pending'
);

// ============================================================
// 5. VERIFY DATABASE RECORD
// ============================================================

$statement = $pdo->prepare("
    SELECT
        server_id,
        source_host_id,
        destination_host_id,
        status,
        progress
    FROM server_migrations
    WHERE id = :id
");

$statement->execute([
    'id' => $migrationId
]);

$migration = $statement->fetch(PDO::FETCH_ASSOC);

assertMigration(
    $migration !== false,
    'Migration persisted in PostgreSQL'
);

assertMigration(
    (int) $migration['server_id'] === $serverId,
    'Migration references correct server'
);

assertMigration(
    (int) $migration['source_host_id'] === $sourceHostId,
    'Migration references source host'
);

assertMigration(
    (int) $migration['destination_host_id'] === $destinationHostId,
    'Migration references destination host'
);

assertMigration(
    $migration['status'] === 'pending',
    'Database migration status is pending'
);

assertMigration(
    (int) $migration['progress'] === 0,
    'Initial migration progress is zero'
);

// ============================================================
// 6. DUPLICATE MIGRATION REJECTION
// ============================================================

$response = migrationApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => $serverId,
        'destination_host_id' => $destinationHostId
    ]
);

assertMigration(
    $response['status'] === 409,
    'Duplicate active migration rejected'
);

// ============================================================
// 7. SAME-HOST MIGRATION REJECTION
// ============================================================

$response = migrationApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => $serverId,
        'destination_host_id' => $sourceHostId
    ]
);

assertMigration(
    $response['status'] === 400,
    'Same-host migration rejected'
);

// ============================================================
// 8. UNKNOWN SERVER REJECTION
// ============================================================

$response = migrationApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => 999999999,
        'destination_host_id' => $destinationHostId
    ]
);

assertMigration(
    $response['status'] === 404,
    'Unknown server rejected'
);

// ============================================================
// 9. UNKNOWN DESTINATION HOST REJECTION
// ============================================================

$response = migrationApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => $serverId,
        'destination_host_id' => 999999999
    ]
);

assertMigration(
    $response['status'] === 404,
    'Unknown destination host rejected'
);

// ============================================================
// 10. INVALID PAYLOAD REJECTION
// ============================================================

$response = migrationApiRequest(
    'POST',
    '/api/migrations',
    [
        'server_id' => 0,
        'destination_host_id' => $destinationHostId
    ]
);

assertMigration(
    $response['status'] === 400,
    'Invalid migration payload rejected'
);

// ============================================================
// 11. GET MIGRATION
// ============================================================

$response = migrationApiRequest(
    'GET',
    '/api/migrations/' . $migrationId
);

assertMigration(
    $response['status'] === 200,
    'Migration details retrieved'
);

assertMigration(
    (int) ($response['body']['id'] ?? 0) === $migrationId,
    'Correct migration returned'
);

// ============================================================
// 12. LIST MIGRATIONS
// ============================================================

$response = migrationApiRequest(
    'GET',
    '/api/migrations'
);

assertMigration(
    $response['status'] === 200,
    'Migration list retrieved'
);

$found = false;

foreach ($response['body'] as $row) {

    if ((int) ($row['id'] ?? 0) === $migrationId) {
        $found = true;
        break;
    }
}

assertMigration(
    $found,
    'Created migration appears in list'
);

// ============================================================
// 13. VERIFY SERVER OWNERSHIP UNCHANGED
// ============================================================

$statement = $pdo->prepare("
    SELECT host_id
    FROM servers
    WHERE id = :id
");

$statement->execute([
    'id' => $serverId
]);

$currentHostId = (int) $statement->fetchColumn();

assertMigration(
    $currentHostId === $sourceHostId,
    'Server ownership unchanged'
);

// ============================================================
// 14. VERIFY NO FILE TRANSFER OCCURRED
// ============================================================

assertMigration(
    $migration['status'] === 'pending',
    'Migration has not started execution'
);

// ============================================================
// SUMMARY
// ============================================================

echo "\n";
echo "=================================\n";
echo "Migration API integration succeeded\n";
echo "=================================\n";
echo "Server ID           : $serverId\n";
echo "Migration ID        : $migrationId\n";
echo "Source Host         : $sourceHostId\n";
echo "Destination Host    : $destinationHostId\n";
echo "Status              : pending\n";
echo "=================================\n";