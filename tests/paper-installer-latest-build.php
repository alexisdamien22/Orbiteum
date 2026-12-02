<?php

declare(strict_types=1);

require_once __DIR__ . '/run-paper-installer-test.php';

runPaperInstallerTest(
    minecraftVersion: '1.21.10',
    build: 'latest',
    installPath: 'servers/paper-latest-test',
    profileName: 'Paper 1.21.10 Latest'
);