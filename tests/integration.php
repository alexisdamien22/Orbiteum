<?php

declare(strict_types=1);

$baseApi = 'http://127.0.0.1:8000';
$baseManager = 'http://127.0.0.1:9000';

$agentName =
    getenv('EXPECTED_AGENT_NAME')
    ?: 'local-manager';

function request(
    string $url,
    string $method = 'GET',
    array $headers = []
): array {

    $context =
        stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode(
                    "\r\n",
                    $headers
                ),
                'ignore_errors' => true,
                'timeout' => 3
            ]
        ]);

    $body =
        @file_get_contents(
            $url,
            false,
            $context
        );

    $status = 0;

    foreach (
        $http_response_header ?? []
        as $header
    ) {

        if (
            preg_match(
                '/^HTTP\/\S+\s+(\d+)/',
                $header,
                $matches
            )
        ) {

            $status =
                (int) $matches[1];
        }
    }

    return [
        'status' => $status,
        'body' => $body
    ];
}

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

function waitForService(
    string $url,
    int $timeout = 30
): void {

    $deadline =
        time() + $timeout;

    while (
        time() < $deadline
    ) {

        $response =
            request($url);

        if (
            $response['status'] >= 200
            && $response['status'] < 300
        ) {

            return;
        }

        sleep(1);
    }

    throw new RuntimeException(
        "Service did not become available: $url"
    );
}

try {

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

    echo "Database connection successful\n";

    /*
     * Wait for PHP API
     */

    waitForService(
        "$baseApi/api/hosts"
    );

    assertTrue(
        true,
        'PHP API is healthy'
    );

    /*
     * Wait for Manager
     */

    waitForService(
        "$baseManager/health"
    );

    assertTrue(
        true,
        'Java Manager is healthy'
    );

    /*
     * Verify Agent Registration
     */

    $statement =
        $pdo->prepare(
            '
            SELECT token,
                   last_seen
            FROM agents
            WHERE name = :name
            ORDER BY id DESC
            LIMIT 1
            '
        );

    $statement->execute([
        'name' => $agentName
    ]);

    $agent =
        $statement->fetch(
            PDO::FETCH_ASSOC
        );

    assertTrue(
        $agent !== false,
        'Agent was registered in PostgreSQL'
    );

    assertTrue(
        !empty($agent['token']),
        'Agent token was generated'
    );

    assertTrue(
        !empty($agent['last_seen']),
        'Agent last_seen was initialized'
    );

    $lastSeenBefore =
        $agent['last_seen'];

    /*
     * Verify Automatic Heartbeat
     */

    echo "Waiting for automatic heartbeat...\n";

    $heartbeatReceived =
        false;

    for (
        $i = 0;
        $i < 45;
        $i++
    ) {

        sleep(1);

        $statement->execute([
            'name' => $agentName
        ]);

        $updatedAgent =
            $statement->fetch(
                PDO::FETCH_ASSOC
            );

        if (
            $updatedAgent !== false
            && $updatedAgent['last_seen']
                !== $lastSeenBefore
        ) {

            $heartbeatReceived =
                true;

            break;
        }
    }

    assertTrue(
        $heartbeatReceived,
        'Manager heartbeat updated last_seen automatically'
    );

    echo "\nAll integration tests passed!\n";

} catch (
    Throwable $exception
) {

    fwrite(
        STDERR,
        "\nIntegration test failed: "
        . $exception->getMessage()
        . "\n"
    );

    exit(1);
}