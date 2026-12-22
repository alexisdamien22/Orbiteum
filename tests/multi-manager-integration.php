<?php

declare(strict_types=1);

function assertTrue(
    bool $condition,
    string $message
): void {

    if (!$condition) {
        throw new RuntimeException($message);
    }

    echo "[PASS] $message\n";
}

function apiRequest(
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
        $headers[] = 'Authorization: Bearer ' . $token;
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

    $statusCode = (int) ($matches[1] ?? 0);

    $body = json_decode(
        $response,
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    return [
        'status' => $statusCode,
        'body' => $body
    ];
}

function getJob(
    PDO $pdo,
    int $jobId
): array {

    $statement = $pdo->prepare("
        SELECT
            id,
            server_id,
            host_id,
            profile_id,
            status,
            claimed_by_agent_id,
            claimed_at,
            error_message,
            completed_at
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
            "Installation job $jobId not found"
        );
    }

    return $job;
}

function waitForClaim(
    PDO $pdo,
    int $jobId,
    int $timeoutSeconds = 90
): array {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $job = getJob($pdo, $jobId);

        if ($job['claimed_by_agent_id'] !== null) {
            return $job;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Job $jobId was not claimed"
    );
}

function waitForTerminalStatus(
    PDO $pdo,
    int $jobId,
    int $timeoutSeconds = 90
): array {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $job = getJob($pdo, $jobId);

        if (
            in_array(
                $job['status'],
                ['completed', 'failed', 'cancelled'],
                true
            )
        ) {
            return $job;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Job $jobId did not reach a terminal status"
    );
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

echo "\n";
echo "=================================\n";
echo "Multi-manager integration test\n";
echo "=================================\n";

$statement = $pdo->prepare("
    SELECT id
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

echo "Waiting for agent registration...\n";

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
    !empty($agentA['token'])
    && !empty($agentB['token']),
    'Both managers have authentication tokens'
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

foreach (
    $statement->fetchAll(PDO::FETCH_ASSOC)
    as $row
) {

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

$gameId = (int) $pdo->query("
    SELECT id
    FROM games
    WHERE slug = 'minecraft'
")->fetchColumn();

assertTrue(
    $gameId > 0,
    'Minecraft game found'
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

assertTrue(
    $softwareId > 0,
    'Paper software found'
);

function createTestServer(
    int $hostId,
    int $gameId,
    int $softwareId,
    string $name,
    string $installPath
): array {

    $response = apiRequest(
        'POST',
        '/api/servers',
        [
            'host_id' => $hostId,
            'game_id' => $gameId,
            'software_id' => $softwareId,
            'name' => $name,
            'install_path' => $installPath,
            'configuration' => [
                'name' => $name,
                'minecraftVersion' => '26.3',
                'build' => 'latest'
            ]
        ]
    );

    assertTrue(
        in_array($response['status'], [200, 201], true),
        "$name created through API"
    );

    $body = $response['body'];

    assertTrue(
        !empty($body['server_id'])
        && !empty($body['job_id']),
        "$name installation job created"
    );

    return [
        'server_id' => (int) $body['server_id'],
        'job_id' => (int) $body['job_id']
    ];
}

$serverA = createTestServer(
    $hostA,
    $gameId,
    $softwareId,
    'Multi Manager Test A',
    'servers/multi-manager-a'
);

$serverB = createTestServer(
    $hostB,
    $gameId,
    $softwareId,
    'Multi Manager Test B',
    'servers/multi-manager-b'
);

$jobAId = $serverA['job_id'];
$jobBId = $serverB['job_id'];

echo "Job A: $jobAId\n";
echo "Job B: $jobBId\n";

echo "Waiting for both managers to claim jobs...\n";

$jobA = waitForClaim(
    $pdo,
    $jobAId
);

$jobB = waitForClaim(
    $pdo,
    $jobBId
);

assertTrue(
    (int) $jobA['claimed_by_agent_id']
        === (int) $agentA['id'],
    'Job A claimed by Agent A'
);

assertTrue(
    (int) $jobB['claimed_by_agent_id']
        === (int) $agentB['id'],
    'Job B claimed by Agent B'
);

assertTrue(
    (int) $jobA['host_id'] === $hostA,
    'Job A belongs to Host A'
);

assertTrue(
    (int) $jobB['host_id'] === $hostB,
    'Job B belongs to Host B'
);

assertTrue(
    !empty($jobA['claimed_at'])
    && !empty($jobB['claimed_at']),
    'Both jobs have claim timestamps'
);

$operations = [
    'start',
    'complete',
    'fail'
];

foreach ($operations as $operation) {

    $payload = $operation === 'fail'
        ? ['error' => 'Unauthorized test']
        : null;

    $response = apiRequest(
        'POST',
        "/api/jobs/$jobBId/$operation",
        $payload,
        $agentA['token']
    );

    assertTrue(
        $response['status'] === 403,
        "Agent A cannot $operation Job B"
    );

    $response = apiRequest(
        'POST',
        "/api/jobs/$jobAId/$operation",
        $payload,
        $agentB['token']
    );

    assertTrue(
        $response['status'] === 403,
        "Agent B cannot $operation Job A"
    );
}

$response = apiRequest(
    'POST',
    "/api/jobs/$jobAId/start"
);

assertTrue(
    $response['status'] === 401,
    'Unauthenticated job modification rejected'
);

$response = apiRequest(
    'POST',
    '/api/agents/jobs/claim'
);

assertTrue(
    $response['status'] === 401,
    'Unauthenticated job claiming rejected'
);

echo "Waiting for job execution results...\n";

$jobA = waitForTerminalStatus(
    $pdo,
    $jobAId
);

$jobB = waitForTerminalStatus(
    $pdo,
    $jobBId
);

assertTrue(
    in_array(
        $jobA['status'],
        ['completed', 'failed'],
        true
    ),
    'Job A reached a valid terminal status'
);

assertTrue(
    in_array(
        $jobB['status'],
        ['completed', 'failed'],
        true
    ),
    'Job B reached a valid terminal status'
);

assertTrue(
    (int) $jobA['claimed_by_agent_id']
        === (int) $agentA['id'],
    'Job A ownership preserved'
);

assertTrue(
    (int) $jobB['claimed_by_agent_id']
        === (int) $agentB['id'],
    'Job B ownership preserved'
);

echo "\n";
echo "=================================\n";
echo "Multi-manager integration succeeded\n";
echo "=================================\n";

echo "Host A ID  : $hostA\n";
echo "Agent A ID : {$agentA['id']}\n";
echo "Server A   : {$serverA['server_id']}\n";
echo "Job A      : $jobAId\n";
echo "Status A   : {$jobA['status']}\n";

echo "---------------------------------\n";

echo "Host B ID  : $hostB\n";
echo "Agent B ID : {$agentB['id']}\n";
echo "Server B   : {$serverB['server_id']}\n";
echo "Job B      : $jobBId\n";
echo "Status B   : {$jobB['status']}\n";

echo "=================================\n";