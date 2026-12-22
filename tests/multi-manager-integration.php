<?php

declare(strict_types=1);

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

echo "Waiting for both managers...\n";

$statement = $pdo->prepare("
    SELECT id, name
    FROM hosts
    WHERE id IN (:host_a, :host_b)
");

$statement->execute([
    'host_a' => $hostA,
    'host_b' => $hostB
]);

$hosts = $statement->fetchAll(
    PDO::FETCH_ASSOC
);

assertTrue(
    count($hosts) === 2,
    'Both hosts exist'
);

assertTrue(
    $hostA !== $hostB,
    'Hosts have different IDs'
);

$agents = [];

for ($i = 0; $i < 60; $i++) {

    $statement = $pdo->prepare("
        SELECT
            id,
            name,
            host_id,
            version,
            token,
            last_seen
        FROM agents
        WHERE host_id IN (:host_a, :host_b)
        ORDER BY host_id
    ");

    $statement->execute([
        'host_a' => $hostA,
        'host_b' => $hostB
    ]);

    $agents = $statement->fetchAll(
        PDO::FETCH_ASSOC
    );

    if (count($agents) === 2) {
        break;
    }

    sleep(2);
}

assertTrue(
    count($agents) === 2,
    'Both managers registered'
);

$agentA = null;
$agentB = null;

foreach ($agents as $agent) {

    if ((int) $agent['host_id'] === $hostA) {
        $agentA = $agent;
    }

    if ((int) $agent['host_id'] === $hostB) {
        $agentB = $agent;
    }
}

assertTrue(
    $agentA !== null,
    'Manager A belongs to Host A'
);

assertTrue(
    $agentB !== null,
    'Manager B belongs to Host B'
);

assertTrue(
    $agentA['id'] !== $agentB['id'],
    'Managers have different agent IDs'
);

assertTrue(
    !empty($agentA['token']),
    'Manager A has an authentication token'
);

assertTrue(
    !empty($agentB['token']),
    'Manager B has an authentication token'
);

assertTrue(
    $agentA['token'] !== $agentB['token'],
    'Managers have different authentication tokens'
);

$statement = $pdo->prepare("
    SELECT
        host_id,
        COUNT(*) AS agent_count
    FROM agents
    WHERE host_id IN (:host_a, :host_b)
    GROUP BY host_id
");

$statement->execute([
    'host_a' => $hostA,
    'host_b' => $hostB
]);

$counts = $statement->fetchAll(
    PDO::FETCH_ASSOC
);

foreach ($counts as $row) {

    assertTrue(
        (int) $row['agent_count'] === 1,
        'Host '
        . $row['host_id']
        . ' has exactly one agent'
    );
}

foreach ([$agentA, $agentB] as $agent) {

    assertTrue(
        !empty($agent['last_seen']),
        'Agent '
        . $agent['id']
        . ' has a heartbeat timestamp'
    );
}

$statement = $pdo->prepare("
    SELECT COUNT(*)
    FROM installation_jobs
    WHERE host_id NOT IN (
        SELECT id FROM hosts
    )
");

$statement->execute();

assertTrue(
    (int) $statement->fetchColumn() === 0,
    'Installation jobs reference valid hosts'
);

echo "\n";
echo "=================================\n";
echo "Multi-manager integration succeeded\n";
echo "=================================\n";
echo "Host A ID  : $hostA\n";
echo "Agent A ID : {$agentA['id']}\n";
echo "Host B ID  : $hostB\n";
echo "Agent B ID : {$agentB['id']}\n";
echo "=================================\n";