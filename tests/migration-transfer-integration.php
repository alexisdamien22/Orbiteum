<?php

declare(strict_types=1);

// ============================================================
// ORBITEUM - MIGRATION TRANSFER INTEGRATION
//
// Verifies:
// - Destination manager claims transfer
// - Transfer token is consumed
// - ZIP downloaded over HTTP
// - Archive size matches PostgreSQL
// - SHA-256 matches PostgreSQL
// - Migration progress reaches 60%
// - Server ownership remains unchanged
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
            transfer_token_used_at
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

function waitForTransfer(
    PDO $pdo,
    int $migrationId,
    int $timeoutSeconds = 180
): array {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $migration = getTransferMigration(
            $pdo,
            $migrationId
        );

        echo "Transfer progress: "
            . $migration['progress']
            . "%\n";

        if (
            $migration['status'] === 'transferring'
            && (int) $migration['progress'] === 60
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
                "Migration failed: "
                . $migration['status']
            );
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Migration $migrationId did not reach 60%"
    );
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
        PDO::ATTR_ERRMODE =>
            PDO::ERRMODE_EXCEPTION
    ]
);

$hostA = (int) (getenv('HOST_A_ID') ?: 1);
$hostB = (int) (getenv('HOST_B_ID') ?: 2);

echo "\n";
echo "=================================\n";
echo "Migration transfer integration\n";
echo "=================================\n";

// ============================================================
// 1. FIND ARCHIVE READY FOR TRANSFER
// ============================================================

$statement = $pdo->prepare("
    SELECT id
    FROM server_migrations
    WHERE source_host_id = :source_host
      AND destination_host_id = :destination_host
      AND status = 'transferring'
      AND progress = 40
      AND archive_size > 0
      AND archive_sha256 IS NOT NULL
    ORDER BY id DESC
    LIMIT 1
");

$statement->execute([
    'source_host' => $hostA,
    'destination_host' => $hostB
]);

$migrationId = (int) $statement->fetchColumn();

assertTransfer(
    $migrationId > 0,
    'Migration archive ready for transfer'
);

// ============================================================
// 2. WAIT FOR DESTINATION DOWNLOAD
// ============================================================

echo "Waiting for Manager B to download archive...\n";

$migration = waitForTransfer(
    $pdo,
    $migrationId
);

assertTransfer(
    (int) $migration['progress'] === 60,
    'Migration progress reached 60%'
);

// ============================================================
// 3. VERIFY DESTINATION AGENT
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
    (int) $migration['destination_agent_id']
        === $agentBId,
    'Transfer claimed by Manager B'
);

// ============================================================
// 4. VERIFY TRANSFER TOKEN CONSUMED
// ============================================================

assertTransfer(
    !empty($migration['transfer_token_used_at']),
    'Transfer token consumed'
);

// ============================================================
// 5. VERIFY DOWNLOADED ARCHIVE
// ============================================================

$downloadRoot =
    getenv('MIGRATION_DOWNLOAD_ROOT')
    ?: dirname(__DIR__)
        . '/java-manager/data/migration-downloads';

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
    'Downloaded archive size matches'
);

$actualSha256 = hash_file(
    'sha256',
    $archivePath
);

assertTransfer(
    hash_equals(
        $migration['archive_sha256'],
        $actualSha256
    ),
    'Downloaded SHA-256 matches'
);

// ============================================================
// 6. VERIFY SERVER OWNERSHIP UNCHANGED
// ============================================================

$statement = $pdo->prepare("
    SELECT host_id
    FROM servers
    WHERE id = :id
");

$statement->execute([
    'id' => $migration['server_id']
]);

$currentHost = (int) $statement->fetchColumn();

assertTransfer(
    $currentHost === $hostA,
    'Server ownership remains Host A'
);

// ============================================================
// SUMMARY
// ============================================================

echo "\n";
echo "=================================\n";
echo "Migration transfer succeeded\n";
echo "=================================\n";

echo "Migration ID : $migrationId\n";
echo "Server ID    : {$migration['server_id']}\n";
echo "Progress     : {$migration['progress']}%\n";
echo "Archive      : $archivePath\n";

echo "=================================\n";