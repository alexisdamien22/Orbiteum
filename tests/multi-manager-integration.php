<?php

declare(strict_types=1);

// ============================================================
// MULTI-MANAGER INTEGRATION TEST
//
// Tests:
// 1. Two hosts exist
// 2. Two independent agents registered
// 3. Unique agent identities
// 4. One agent per host
// 5. Agent heartbeats
// 6. Host-specific installation job creation
// 7. Correct job claiming
// 8. Cross-host access rejection
// 9. Legitimate job execution and failure reporting
// ============================================================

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

// ============================================================
// APPLICATION RESTORATION TEST HELPERS
// ============================================================

function waitForManager(
    int $port,
    int $timeoutSeconds = 60
): void {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $url = "http://127.0.0.1:$port/health";

        $response = @file_get_contents($url);

        if ($response !== false) {
            return;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Manager on port $port did not become ready"
    );
}

function waitForApplication(
    int $port,
    string $applicationId,
    int $timeoutSeconds = 60
): array {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $response = managerRequest(
            $port,
            'GET',
            '/applications'
        );

        if ($response['status'] === 200) {

            foreach ($response['body'] as $app) {

                if (
                    ($app['id'] ?? null)
                    === $applicationId
                ) {
                    return $app;
                }
            }
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Application $applicationId not found on manager $port"
    );
}

function getAgentIdForHost(
    PDO $pdo,
    int $hostId
): int {

    $statement = $pdo->prepare("
        SELECT id
        FROM agents
        WHERE host_id = :host_id
    ");

    $statement->execute([
        'host_id' => $hostId
    ]);

    return (int) $statement->fetchColumn();
}

function countInstallationJobs(
    PDO $pdo,
    int $serverId
): int {

    $statement = $pdo->prepare("
        SELECT COUNT(*)
        FROM installation_jobs
        WHERE server_id = :server_id
    ");

    $statement->execute([
        'server_id' => $serverId
    ]);

    return (int) $statement->fetchColumn();
}

// ============================================================
// APPLICATION STATE SYNCHRONIZATION HELPERS
// ============================================================

function getServerStatus(
    PDO $pdo,
    int $serverId
): string {

    $statement = $pdo->prepare("
        SELECT status
        FROM servers
        WHERE id = :id
    ");

    $statement->execute([
        'id' => $serverId
    ]);

    $status = $statement->fetchColumn();

    if ($status === false) {
        throw new RuntimeException(
            "Server $serverId not found"
        );
    }

    return (string) $status;
}

function waitForServerStatus(
    PDO $pdo,
    int $serverId,
    string $expectedStatus,
    int $timeoutSeconds = 60
): void {

    $deadline = time() + $timeoutSeconds;

    $lastStatus = '';

    while (time() < $deadline) {

        $lastStatus = getServerStatus(
            $pdo,
            $serverId
        );

        if ($lastStatus === $expectedStatus) {
            return;
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Server $serverId expected status "
        . "'$expectedStatus', got '$lastStatus'"
    );
}

function waitForApplicationRunning(
    int $port,
    string $applicationId,
    bool $expectedRunning,
    int $timeoutSeconds = 60
): void {

    $deadline = time() + $timeoutSeconds;

    while (time() < $deadline) {

        $response = managerRequest(
            $port,
            'GET',
            '/applications'
        );

        if ($response['status'] === 200) {

            foreach ($response['body'] as $app) {

                if (
                    ($app['id'] ?? null)
                    === $applicationId
                ) {

                    if (
                        ($app['running'] ?? false)
                        === $expectedRunning
                    ) {
                        return;
                    }
                }
            }
        }

        sleep(2);
    }

    throw new RuntimeException(
        "Application $applicationId did not reach "
        . ($expectedRunning ? 'running' : 'stopped')
        . " state"
    );
}

// ============================================================
// 1. DATABASE CONNECTION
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
echo "Multi-manager integration test\n";
echo "=================================\n";

// ============================================================
// 2. VERIFY HOSTS
// ============================================================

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

// ============================================================
// 3. WAIT FOR BOTH AGENTS
// ============================================================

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

// ============================================================
// VERIFY MANAGER ROOT REPORTING
// ============================================================

$deadline = time() + 60;

$roots = [];

while (time() < $deadline) {

    $statement = $pdo->prepare("
        SELECT id, manager_root
        FROM hosts
        WHERE id IN (:host_a, :host_b)
    ");

    $statement->execute([
        'host_a' => $hostA,
        'host_b' => $hostB
    ]);

    $roots = [];

    foreach (
        $statement->fetchAll(PDO::FETCH_ASSOC)
        as $row
    ) {
        $roots[(int) $row['id']] =
            $row['manager_root'];
    }

    if (
        !empty($roots[$hostA])
        && !empty($roots[$hostB])
    ) {
        break;
    }

    sleep(2);
}

assertTrue(
    !empty($roots[$hostA]),
    'Manager A root reported'
);

assertTrue(
    !empty($roots[$hostB]),
    'Manager B root reported'
);

// ============================================================
// VERIFY HOST RUNTIME ISOLATION
// ============================================================

$statement = $pdo->prepare("
    SELECT
        host_id,
        runtime_type,
        runtime_version,
        executable_path
    FROM host_runtimes
    WHERE host_id IN (:host_a, :host_b)
    ORDER BY host_id, runtime_type, runtime_version
");

$statement->execute([
    'host_a' => $hostA,
    'host_b' => $hostB
]);

$runtimes = $statement->fetchAll(
    PDO::FETCH_ASSOC
);

foreach ($runtimes as $runtime) {

    assertTrue(
        in_array(
            (int) $runtime['host_id'],
            [$hostA, $hostB],
            true
        ),
        'Runtime belongs to a valid host'
    );
}

echo "[PASS] Host runtime registry queried successfully\n";

// ============================================================
// 4. IDENTIFY AGENTS
// ============================================================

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

// ============================================================
// 5. VERIFY ONE AGENT PER HOST
// ============================================================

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

// ============================================================
// 6. VERIFY HEARTBEATS
// ============================================================

foreach ([$agentA, $agentB] as $agent) {

    assertTrue(
        !empty($agent['last_seen']),
        'Agent '
        . $agent['id']
        . ' has a heartbeat timestamp'
    );
}

// ============================================================
// 7. GET MINECRAFT GAME AND PAPER SOFTWARE
// ============================================================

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

// ============================================================
// 8. CREATE INSTALLATION JOBS THROUGH SERVER API
// ============================================================

// Deliberately invalid installer slugs allow us to test
// job claiming and failure reporting without downloading
// a real Minecraft server.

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

// ============================================================
// 9. WAIT FOR JOB CLAIMING
// ============================================================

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

// ============================================================
// 10. VERIFY CROSS-HOST ACCESS IS REJECTED
// ============================================================

$operations = [
    'start',
    'complete',
    'fail'
];

foreach ($operations as $operation) {

    $payload = $operation === 'fail'
        ? ['error' => 'Unauthorized test']
        : null;

    // Agent A attempts to modify Agent B's job.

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

    // Agent B attempts to modify Agent A's job.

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

// ============================================================
// 11. VERIFY UNAUTHENTICATED ACCESS IS REJECTED
// ============================================================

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

// ============================================================
// 12. VERIFY JOB EXECUTION RESULTS
// ============================================================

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

// ============================================================
// 13. VERIFY APPLICATION ISOLATION
// ============================================================

echo "Verifying application isolation...\n";

function managerRequest(
    int $port,
    string $method,
    string $path
): array {

    $url =
        "http://127.0.0.1:$port"
        . $path;

    $context = stream_context_create([
        'http' => [
            'method' => $method,
            'ignore_errors' => true,
            'timeout' => 30
        ]
    ]);

    $response = file_get_contents(
        $url,
        false,
        $context
    );

    if ($response === false) {
        throw new RuntimeException(
            "Manager request failed: $url"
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

$managerAPort = 9000;
$managerBPort = 9001;

$appAId = 'server-' . $serverA['server_id'];
$appBId = 'server-' . $serverB['server_id'];

$responseA = managerRequest(
    $managerAPort,
    'GET',
    '/applications'
);

$responseB = managerRequest(
    $managerBPort,
    'GET',
    '/applications'
);

assertTrue(
    $responseA['status'] === 200,
    'Manager A application endpoint available'
);

assertTrue(
    $responseB['status'] === 200,
    'Manager B application endpoint available'
);

$appsA = array_column(
    $responseA['body'],
    'id'
);

$appsB = array_column(
    $responseB['body'],
    'id'
);

assertTrue(
    !in_array($appBId, $appsA, true),
    'Manager A cannot see Server B'
);

assertTrue(
    !in_array($appAId, $appsB, true),
    'Manager B cannot see Server A'
);

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/start?id='
    . urlencode($appBId)
);

assertTrue(
    $response['status'] === 404,
    'Manager A cannot start Server B'
);

$response = managerRequest(
    $managerBPort,
    'POST',
    '/applications/start?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 404,
    'Manager B cannot start Server A'
);

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/stop?id='
    . urlencode($appBId)
);

assertTrue(
    $response['status'] === 404,
    'Manager A cannot stop Server B'
);

$response = managerRequest(
    $managerBPort,
    'POST',
    '/applications/stop?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 404,
    'Manager B cannot stop Server A'
);

// ============================================================
// 14. MANAGER RESTART AND APPLICATION RESTORATION
// ============================================================

echo "\n";
echo "=================================\n";
echo "Testing Manager A restart recovery\n";
echo "=================================\n";

$managerAPort = 9000;

$appAId = 'server-' . $serverA['server_id'];
$appBId = 'server-' . $serverB['server_id'];

// ============================================================
// 14.1 VERIFY APPLICATION EXISTS BEFORE RESTART
// ============================================================

$applicationBefore = waitForApplication(
    $managerAPort,
    $appAId
);

assertTrue(
    $applicationBefore['id'] === $appAId,
    'Application A exists before restart'
);

// ============================================================
// 14.2 RECORD CURRENT AGENT ID
// ============================================================

$agentIdBefore = getAgentIdForHost(
    $pdo,
    $hostA
);

assertTrue(
    $agentIdBefore > 0,
    'Agent A identity recorded'
);

// ============================================================
// 14.3 RECORD INSTALLATION JOB COUNT
// ============================================================

$jobCountBefore = countInstallationJobs(
    $pdo,
    $serverA['server_id']
);

assertTrue(
    $jobCountBefore > 0,
    'Installation job exists before restart'
);

// ============================================================
// 14.4 STOP MANAGER A
// ============================================================

$pidFile = '/tmp/manager-a.pid';

assertTrue(
    file_exists($pidFile),
    'Manager A PID file exists'
);

$pid = (int) trim(
    file_get_contents($pidFile)
);

assertTrue(
    $pid > 0,
    'Manager A PID valid'
);

exec(
    'kill ' . $pid,
    $output,
    $exitCode
);

assertTrue(
    $exitCode === 0,
    'Manager A stopped'
);

sleep(5);

// ============================================================
// 14.5 RESTART MANAGER A
// ============================================================

$projectRoot = dirname(__DIR__);

$managerDirectory =
    $projectRoot . '/java-manager';

$identityFile =
    '/tmp/orbiteum-manager-a/agent-identity.properties';

$apiUrl =
    getenv('API_URL')
    ?: 'http://127.0.0.1:8000';

$command =
    'cd '
    . escapeshellarg($managerDirectory)
    . ' && '
    . 'env '
    . 'HOST_ID=1 '
    . 'AGENT_NAME=manager-a '
    . 'AGENT_IDENTITY_FILE='
    . escapeshellarg($identityFile)
    . ' AGENT_ENROLLMENT_TOKEN=test '
    . 'API_URL='
    . escapeshellarg($apiUrl)
    . ' MANAGER_PORT=9000 '
    . 'ENABLE_TEST_ENDPOINTS=true '
    . 'ENABLE_MIGRATION_SOURCE_CLEANUP=true '
    . 'MIGRATION_ARCHIVE_ROOT='
    . escapeshellarg(
        '/tmp/orbiteum-manager-a/migration-archives'
    )
    . ' '
    . 'ENABLE_TEST_ENDPOINTS=true '
    . 'nohup mvn -q exec:java '
    . '-Dexec.mainClass='
    . 'com.alexisdamien22.servermanager.Main '
    . '> /tmp/manager-a-restart.log 2>&1 '
    . '< /dev/null & echo $!';

$newPid = (int) trim(
    shell_exec($command)
);

assertTrue(
    $newPid > 0,
    'Manager A restart process launched'
);

file_put_contents(
    '/tmp/manager-a.pid',
    (string) $newPid
);

waitForManager(
    $managerAPort
);

assertTrue(
    true,
    'Manager A restarted successfully'
);

// ============================================================
// 14.6 VERIFY AGENT IDENTITY PERSISTED
// ============================================================

$agentIdAfter = getAgentIdForHost(
    $pdo,
    $hostA
);

assertTrue(
    $agentIdAfter === $agentIdBefore,
    'Agent identity preserved after restart'
);

// ============================================================
// 14.7 VERIFY APPLICATION RESTORED
// ============================================================

$applicationAfter = waitForApplication(
    $managerAPort,
    $appAId
);

assertTrue(
    $applicationAfter['id'] === $appAId,
    'Application A restored after restart'
);

// ============================================================
// 14.8 VERIFY HOST ISOLATION
// ============================================================

$response = managerRequest(
    $managerAPort,
    'GET',
    '/applications'
);

$applicationIds = array_column(
    $response['body'],
    'id'
);

assertTrue(
    !in_array(
        $appBId,
        $applicationIds,
        true
    ),
    'Manager A did not restore Server B'
);

// ============================================================
// 14.9 VERIFY NO REINSTALLATION
// ============================================================

$jobCountAfter = countInstallationJobs(
    $pdo,
    $serverA['server_id']
);

assertTrue(
    $jobCountAfter === $jobCountBefore,
    'No duplicate installation jobs created'
);

// ============================================================
// 14.10 VERIFY RESTORED APPLICATION CAN START
// ============================================================

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/start?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Restored application start request succeeded'
);

sleep(15);

$response = managerRequest(
    $managerAPort,
    'GET',
    '/applications'
);

$running = false;

foreach ($response['body'] as $app) {

    if (
        ($app['id'] ?? null) === $appAId
        && ($app['running'] ?? false) === true
    ) {
        $running = true;
        break;
    }
}

assertTrue(
    $running,
    'Restored Paper server is running'
);

// ============================================================
// 14.11 STOP RESTORED APPLICATION
// ============================================================

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/stop?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Restored application stop request succeeded'
);

sleep(5);

$response = managerRequest(
    $managerAPort,
    'GET',
    '/applications'
);

$running = false;

foreach ($response['body'] as $app) {

    if (
        ($app['id'] ?? null) === $appAId
        && ($app['running'] ?? false) === true
    ) {
        $running = true;
        break;
    }
}

assertTrue(
    !$running,
    'Restored Paper server stopped'
);

echo "\n";
echo "=================================\n";
echo "Manager restart recovery succeeded\n";
echo "=================================\n";

// ============================================================
// 15. APPLICATION STATE SYNCHRONIZATION
// ============================================================

echo "\n";
echo "=================================\n";
echo "Testing application state synchronization\n";
echo "=================================\n";

$serverAId = $serverA['server_id'];

$appAId = 'server-' . $serverAId;

$managerAPort = 9000;

// ============================================================
// 15.1 VERIFY SERVER IS STOPPED
// ============================================================

$response = managerRequest(
    $managerAPort,
    'GET',
    '/applications'
);

$applicationFound = false;

foreach ($response['body'] as $app) {

    if (($app['id'] ?? null) === $appAId) {

        $applicationFound = true;

        assertTrue(
            ($app['running'] ?? true) === false,
            'Server A initially stopped'
        );

        break;
    }
}

assertTrue(
    $applicationFound,
    'Server A registered in Manager A'
);

// ============================================================
// 15.2 START SERVER A
// ============================================================

echo "[STEP] Starting Server A\n";

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/start?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Server A start request succeeded'
);

waitForApplicationRunning(
    $managerAPort,
    $appAId,
    true
);

assertTrue(
    true,
    'Server A process running'
);

waitForServerStatus(
    $pdo,
    $serverAId,
    'running'
);

assertTrue(
    true,
    'PostgreSQL status updated to running'
);

// ============================================================
// 15.3 STOP SERVER A
// ============================================================

echo "[STEP] Stopping Server A\n";

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/stop?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Server A stop request succeeded'
);

waitForApplicationRunning(
    $managerAPort,
    $appAId,
    false
);

assertTrue(
    true,
    'Server A process stopped'
);

waitForServerStatus(
    $pdo,
    $serverAId,
    'stopped'
);

assertTrue(
    true,
    'PostgreSQL status updated to stopped'
);

// ============================================================
// 15.4 VERIFY CROSS-HOST STATUS UPDATE REJECTED
// ============================================================

echo "[STEP] Testing cross-host status update\n";

// Record the database status before the unauthorized request.

$statusBefore = getServerStatus(
    $pdo,
    $serverAId
);

echo "[DEBUG] Status before: $statusBefore\n";

// Agent B attempts to change Server A's status.

$response = apiRequest(
    'PUT',
    '/api/agents/servers/'
    . $serverAId
    . '/status',
    [
        'status' => 'running'
    ],
    $agentB['token']
);

echo "[DEBUG] Unauthorized response: "
    . $response['status']
    . "\n";

echo "[DEBUG] Response body: "
    . json_encode($response['body'])
    . "\n";

// Verify that Agent B was rejected.

assertTrue(
    $response['status'] === 404,
    'Agent B cannot update Server A status'
);

// Retrieve the database status after the request.

$statusAfter = getServerStatus(
    $pdo,
    $serverAId
);

echo "[DEBUG] Status after: $statusAfter\n";

// Verify that the unauthorized request did not modify
// the database status.

assertTrue(
    $statusAfter === $statusBefore,
    'Server A status unchanged after unauthorized update'
);

// Verify that the application is still stopped.

waitForApplicationRunning(
    $managerAPort,
    $appAId,
    false
);

echo "[PASS] Server A remains stopped in Manager A\n";

// ============================================================
// 15.5 VERIFY INVALID STATUS REJECTED
// ============================================================

$response = apiRequest(
    'PUT',
    '/api/agents/servers/'
    . $serverAId
    . '/status',
    [
        'status' => 'invalid_status'
    ],
    $agentA['token']
);

assertTrue(
    $response['status'] === 400,
    'Invalid server status rejected'
);

// ============================================================
// 15.6 VERIFY UNAUTHENTICATED UPDATE REJECTED
// ============================================================

$response = apiRequest(
    'PUT',
    '/api/agents/servers/'
    . $serverAId
    . '/status',
    [
        'status' => 'running'
    ]
);

assertTrue(
    $response['status'] === 401,
    'Unauthenticated status update rejected'
);

// ============================================================
// 15.7 VERIFY FINAL STATE
// ============================================================

assertTrue(
    getServerStatus(
        $pdo,
        $serverAId
    ) === 'stopped',
    'Server A final status is stopped'
);

echo "\n";
echo "=================================\n";
echo "Application state synchronization succeeded\n";
echo "=================================\n";

// ============================================================
// 16. UNEXPECTED APPLICATION CRASH DETECTION
// ============================================================

echo "\n";
echo "=================================\n";
echo "Testing unexpected application crash\n";
echo "=================================\n";

$serverAId = $serverA['server_id'];

$appAId = 'server-' . $serverAId;

$managerAPort = 9000;

// ============================================================
// 16.1 START PAPER
// ============================================================

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/start?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Paper start request succeeded'
);

waitForApplicationRunning(
    $managerAPort,
    $appAId,
    true
);

waitForServerStatus(
    $pdo,
    $serverAId,
    'running'
);

echo "[PASS] Paper running before crash\n";

// ============================================================
// 16.2 GET PAPER PROCESS ID
// ============================================================

$response = managerRequest(
    $managerAPort,
    'GET',
    '/applications/process?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Paper process endpoint available'
);

$pid = (int) (
    $response['body']['pid'] ?? 0
);

assertTrue(
    $pid > 0,
    'Paper process ID retrieved'
);

// ============================================================
// 16.3 TERMINATE PAPER UNEXPECTEDLY
// ============================================================

echo "[STEP] Simulating unexpected Paper crash\n";

exec(
    'kill -9 ' . escapeshellarg((string) $pid),
    $output,
    $exitCode
);

assertTrue(
    $exitCode === 0,
    'Paper process terminated unexpectedly'
);

// ============================================================
// 16.4 VERIFY DATABASE STATUS
// ============================================================

waitForServerStatus(
    $pdo,
    $serverAId,
    'error'
);

assertTrue(
    true,
    'PostgreSQL status updated to error'
);

// ============================================================
// 16.5 VERIFY PROCESS NO LONGER RUNNING
// ============================================================

waitForApplicationRunning(
    $managerAPort,
    $appAId,
    false
);

assertTrue(
    true,
    'Paper removed from running applications'
);

// ============================================================
// 16.6 VERIFY APPLICATION CAN RESTART
// ============================================================

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/start?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Paper restart request succeeded'
);

waitForApplicationRunning(
    $managerAPort,
    $appAId,
    true
);

waitForServerStatus(
    $pdo,
    $serverAId,
    'running'
);

assertTrue(
    true,
    'Paper recovered after crash'
);

// ============================================================
// 16.7 CLEAN SHUTDOWN
// ============================================================

$response = managerRequest(
    $managerAPort,
    'POST',
    '/applications/stop?id='
    . urlencode($appAId)
);

assertTrue(
    $response['status'] === 200,
    'Paper stopped after recovery'
);

waitForServerStatus(
    $pdo,
    $serverAId,
    'stopped'
);

echo "\n";
echo "=================================\n";
echo "Unexpected crash detection succeeded\n";
echo "=================================\n";

// ============================================================
// SUMMARY
// ============================================================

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
