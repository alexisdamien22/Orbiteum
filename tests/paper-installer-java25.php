<?php

declare(strict_types=1);

require_once __DIR__
    . '/run-paper-installer-test.php';

runPaperInstallerTest(
    minecraftVersion: '26.3',
    build: 'latest',
    installPath: 'servers/paper-26-test',
    profileName: 'Paper 26.3 Latest',
    expectFailure: true,
    expectedError: 'Java 25 required'
);