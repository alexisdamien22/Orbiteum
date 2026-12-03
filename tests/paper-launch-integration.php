<?php

require_once __DIR__ . '/PaperTestHelpers.php';

echo "Waiting for manager startup...\n";

waitForManager();

$pdo = createDatabaseConnection();

$gameId = getMinecraftGameId($pdo);

echo "[PASS] Minecraft game found\n";

/*
 * Reuse existing Paper software/profile
 * from previous helpers.
 */

$profileId = createPaperProfile(
    $pdo,
    '26.3',
    'latest',
    'servers/paper-launch-test'
);

$jobId = createInstallationJob(
    $pdo,
    $profileId
);

waitForInstallationCompletion(
    $pdo,
    $jobId
);

echo "[PASS] Installation complete\n";

/*
 * Future step:
 * call launch endpoint
 * verify running
 * stop server
 */

echo "[PASS] Launch integration scaffold completed\n";