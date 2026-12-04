<?php

declare(strict_types=1);

require_once __DIR__ . '/run-paper-installer-test.php';

runPaperInstallerTest(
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

$application =
    $applications[0];

$id =
    $application['id'];

echo "Application ID: $id\n";

$context =
    stream_context_create([
        'http' => [
            'method' => 'POST'
        ]
    ]);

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

foreach (
    $applications as $app
) {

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

$context =
    stream_context_create([
        'http' => [
            'method' => 'POST'
        ]
    ]);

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
echo "Paper launch test succeeded\n";
echo "=================================\n";