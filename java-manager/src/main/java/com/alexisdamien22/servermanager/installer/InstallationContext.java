package com.alexisdamien22.servermanager.installer;

import java.nio.file.Path;

public class InstallationContext {

    private final Path installPath;

    private final String configuration;

    public InstallationContext(
            Path installPath,
            String configuration) {

        this.installPath = installPath;
        this.configuration = configuration;
    }

    public Path getInstallPath() {
        return installPath;
    }

    public String getConfiguration() {
        return configuration;
    }
}