<?php

declare(strict_types=1);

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

echo "Waiting for manager startup...\n";

sleep(15);

echo "Creating host...\n";

$statement =
    $pdo->prepare(
        '
        INSERT INTO hosts
        (
            name,
            type,
            hostname,
            connection_type
        )
        VALUES
        (
            :name,
            :type,
            :hostname,
            :connection_type
        )
        RETURNING id
        '
    );

$statement->execute([
    'name' => 'Polling Test Host',
    'type' => 'local',
    'hostname' => 'localhost',
    'connection_type' => 'local'
]);

$hostId =
    (int) $statement->fetchColumn();

echo "Host created: $hostId\n";

echo "Creating installation job...\n";

$statement =
    $pdo->prepare(
        '
        INSERT INTO installation_jobs
        (
            host_id,
            installation_type,
            configuration
        )
        VALUES
        (
            :host_id,
            :installation_type,
            :configuration
        )
        RETURNING id
        '
    );

$statement->execute([
    'host_id' => $hostId,
    'installation_type' => 'automatic',
    'configuration' => '{}'
]);

$jobId =
    (int) $statement->fetchColumn();

echo "Job created: $jobId\n";

$completed = false;

for ($i = 0; $i < 60; $i++) {

    $statement =
        $pdo->prepare(
            '
            SELECT
                status,
                started_at,
                completed_at
            FROM installation_jobs
            WHERE id = :id
            '
        );

    $statement->execute([
        'id' => $jobId
    ]);

    $job =
        $statement->fetch(
            PDO::FETCH_ASSOC
        );

    if (
        $job !== false &&
        $job['status'] === 'completed'
    ) {

        assertTrue(
            !empty(
                $job['started_at']
            ),
            'Job started'
        );

        assertTrue(
            !empty(
                $job['completed_at']
            ),
            'Job completed'
        );

        $completed = true;

        break;
    }

    sleep(1);
}

assertTrue(
    $completed,
    'Manager discovered and executed job'
);

echo "\nPolling integration test passed.\n";