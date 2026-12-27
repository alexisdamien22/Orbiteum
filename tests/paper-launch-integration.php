<?php

declare(strict_types=1);

require_once __DIR__ . '/run-paper-installer-test.php';

$serverId = runPaperInstallerTest(
    minecraftVersion: '26.3',
    build: 'latest',
    installPath: 'servers/paper-launch-test',
    profileName: 'Paper Launch Test'
);

echo "[PASS] Installation complete\n";

$applications =
    json_decode(
        file_get_contents(
            'http://127.0.0.1:9000/applications'
        ),
        true
    );

assertTrue(
    !empty($applications),
    'Application registered'
);

$expectedId = 'server-' . $serverId;

$application = null;

foreach ($applications as $app) {

    if (
        $app['id'] === $expectedId
    ) {

        $application = $app;

        break;
    }
}

assertTrue(
    $application !== null,
    'Paper application found'
);

// ============================================================
// VERIFY INSTALLED RUNTIME REGISTERED FOR HOST
// ============================================================

$pdo = new PDO(
    getenv('DB_DSN')
        ?: 'pgsql:host=127.0.0.1;port=5432;dbname=server_manager_test',
    getenv('DB_USER') ?: 'test_user',
    getenv('DB_PASSWORD') ?: 'test_password',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]
);

// Retrieve the host that owns the installed server.

$statement = $pdo->prepare("
    SELECT host_id
    FROM servers
    WHERE id = :server_id
");

$statement->execute([
    'server_id' => $serverId
]);

$hostId = $statement->fetchColumn();

assertTrue(
    $hostId !== false,
    'Installed server has a host'
);

// Wait for runtime synchronization.
//
// Job completion happens before synchronization,
// so the runtime record might not exist immediately.

$runtimeRegistered = false;

$deadline = time() + 30;

while (time() < $deadline) {

    $statement = $pdo->prepare("
        SELECT COUNT(*)
        FROM host_runtimes
        WHERE host_id = :host_id
          AND runtime_type = 'java'
    ");

    $statement->execute([
        'host_id' => $hostId
    ]);

    if ((int) $statement->fetchColumn() > 0) {

        $runtimeRegistered = true;

        break;
    }

    sleep(2);
}

assertTrue(
    $runtimeRegistered,
    'Installed Java runtime registered for host'
);

$id =
    $application['id'];

echo "Application ID: $id\n";

$context =
    stream_context_create([
        'http' => [
            'method' => 'POST'
        ]
    ]);

echo "[STEP] Starting server\n";

$response =
    file_get_contents(
        'http://127.0.0.1:9000/applications/start?id='
        . urlencode($id),
        false,
        $context
    );

assertTrue(
    $response !== false,
    'Application start request succeeded'
);

sleep(15);

$applications =
    json_decode(
        file_get_contents(
            'http://127.0.0.1:9000/applications'
        ),
        true
    );

$running = false;

foreach ($applications as $app) {

    if (
        $app['id'] === $id
        && $app['running'] === true
    ) {

        $running = true;

        break;
    }
}

assertTrue(
    $running,
    'Paper server is running'
);

echo "[STEP] Stopping server\n";

$response =
    file_get_contents(
        'http://127.0.0.1:9000/applications/stop?id='
        . urlencode($id),
        false,
        $context
    );

assertTrue(
    $response !== false,
    'Application stop request succeeded'
);

sleep(5);

$applications =
    json_decode(
        file_get_contents(
            'http://127.0.0.1:9000/applications'
        ),
        true
    );

$running = false;

foreach ($applications as $app) {

    if (
        $app['id'] === $id
        && $app['running'] === true
    ) {

        $running = true;

        break;
    }
}

assertTrue(
    !$running,
    'Paper server stopped'
);

echo "[STEP] Restarting server\n";

$response =
    file_get_contents(
        'http://127.0.0.1:9000/applications/start?id='
        . urlencode($id),
        false,
        $context
    );

assertTrue(
    $response !== false,
    'Application restart request succeeded'
);

sleep(15);

$applications =
    json_decode(
        file_get_contents(
            'http://127.0.0.1:9000/applications'
        ),
        true
    );

$running = false;

foreach ($applications as $app) {

    if (
        $app['id'] === $id
        && $app['running'] === true
    ) {

        $running = true;

        break;
    }
}

assertTrue(
    $running,
    'Paper server restarted'
);

echo "\n";
echo "=================================\n";
echo "Paper launch integration succeeded\n";
echo "=================================\n";
echo "Application ID : $id\n";
echo "=================================\n";
