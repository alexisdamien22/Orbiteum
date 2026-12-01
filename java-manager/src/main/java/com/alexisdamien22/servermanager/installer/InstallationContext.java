package com.alexisdamien22.servermanager.installer;

import java.nio.file.Path;

public class InstallationContext {

    private final Path installPath;

    public InstallationContext(
        Path installPath) {

        this.installPath = installPath;
    }

    public Path getInstallPath() {

        return installPath;
    }
}