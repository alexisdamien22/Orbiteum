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

$softwareStatement =
    $pdo->prepare(
        "
        INSERT INTO server_software
        (
            game_id,
            name,
            slug,
            provider
        )
        VALUES
        (
            :game_id,
            'Paper',
            'paper',
            'PaperMC'
        )
        RETURNING id
        "
    );

$softwareStatement->execute([
    'game_id' => $gameId
]);

$softwareId =
    (int) $softwareStatement->fetchColumn();

$profileConfiguration = json_encode([
    'minecraftVersion' => '1.21.10',
    'build' => 'latest',
    'installPath' => 'servers/paper-test'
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
            configuration
        )
        VALUES
        (
            'Paper 1.21.10',
            :game_id,
            :software_id,
            'automatic',
            :configuration
        )
        RETURNING id
        "
    );

$profileStatement->execute([
    'game_id' => $gameId,
    'software_id' => $softwareId,
    'configuration' => $profileConfiguration
]);

$profileId =
    (int) $profileStatement->fetchColumn();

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
    (int) $jobStatement->fetchColumn();

echo "Created Paper installation job $jobId\n";

$completed = false;

for ($i = 0; $i < 180; $i++) {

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
            'Installation failed: '
            . $error
        );
    }

    if ($status === 'completed') {

        $completed = true;

        break;
    }

    sleep(2);
}

assertTrue(
    $completed,
    'Paper installation completed'
);

echo "\nPaper installer integration test passed.\n";