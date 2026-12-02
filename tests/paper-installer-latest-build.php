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

assertTrue(
    $gameId > 0,
    'Minecraft game found'
);

$softwareStatement =
    $pdo->prepare(
        "
        INSERT INTO server_software
        (
            game_id,
            name,
            slug,
            provider,
            installer_slug,
            metadata
        )
        VALUES
        (
            :game_id,
            :name,
            :slug,
            :provider,
            :installer_slug,
            CAST(:metadata AS JSONB)
        )
        RETURNING id
        "
    );

$softwareStatement->execute([
    'game_id' => $gameId,
    'name' => 'Paper',
    'slug' => 'paper',
    'provider' => 'PaperMC',

    'installer_slug' => 'paper',

    'metadata' => json_encode([
        'runtime' => 'java',
        'supportsPlugins' => true,
        'supportsMods' => false
    ])
]);

$softwareId =
    (int) $softwareStatement->fetchColumn();

echo "Created software $softwareId\n";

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
            configuration,
            configuration_schema
        )
        VALUES
        (
            'Paper 1.21.10',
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
    'game_id' => $gameId,

    'software_id' => $softwareId,

    'configuration' => $profileConfiguration,

    'configuration_schema' => json_encode([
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
    (int) $profileStatement->fetchColumn();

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
    (int) $jobStatement->fetchColumn();

echo "Created Paper installation job $jobId\n";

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

$statement =
    $pdo->prepare(
        "
        SELECT
            completed_at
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

echo "\n";
echo "=================================\n";
echo "Paper installer test succeeded\n";
echo "=================================\n";
echo "Host ID      : $hostId\n";
echo "Software ID  : $softwareId\n";
echo "Profile ID   : $profileId\n";
echo "Job ID       : $jobId\n";
echo "=================================\n";