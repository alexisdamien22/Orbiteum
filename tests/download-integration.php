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
        'Download Test',
        'local',
        'localhost',
        'local'
    )
    RETURNING id
    "
)->fetchColumn();

$configuration = json_encode([
    'url' =>
        'https://httpbin.org/robots.txt',

    'destination' =>
        'downloads/robots.txt'
]);

$statement =
    $pdo->prepare(
        "
        INSERT INTO installation_jobs
        (
            host_id,
            installation_type,
            configuration
        )
        VALUES
        (
            :host_id,
            'automatic',
            :configuration
        )
        RETURNING id
        "
    );

$statement->execute([
    'host_id' => $hostId,
    'configuration' => $configuration
]);

$jobId =
    (int) $statement->fetchColumn();

echo "Created job $jobId\n";

$completed = false;

for ($i = 0; $i < 60; $i++) {

    $statement =
        $pdo->prepare(
            "
            SELECT
                status,
                error_message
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

        throw new RuntimeException(
            'Job failed: '
            . $error
        );
    }

    if ($status === 'completed') {

        $completed = true;

        break;
    }

    sleep(1);
}

assertTrue(
    $completed,
    'Job completed'
);