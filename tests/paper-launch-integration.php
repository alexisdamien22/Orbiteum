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

/*
 * Next step:
 * - call manager application endpoint
 * - verify server process starts
 * - verify logs
 * - stop process
 */

echo "[PASS] Launch integration scaffold completed\n";