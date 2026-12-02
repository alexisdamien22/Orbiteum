<?php

declare(strict_types=1);

require_once __DIR__ . '/run-paper-installer-test.php';

runPaperInstallerTest(
    minecraftVersion: '1.21.10',
    build: '130',
    installPath: 'servers/paper-test',
    profileName: 'Paper 1.21.10 Build 130'
);