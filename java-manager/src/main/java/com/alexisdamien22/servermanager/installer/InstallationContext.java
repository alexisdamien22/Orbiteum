package com.alexisdamien22.servermanager.installer;

import com.alexisdamien22.servermanager.application.ApplicationManager;

import java.nio.file.Path;

public class InstallationContext {

    private final Path installPath;

    private final String configuration;

    private final ApplicationManager applicationManager;

    public InstallationContext(
        Path installPath,
        String configuration,
        ApplicationManager applicationManager
    ) {

        this.installPath =
            installPath;

        this.configuration =
            configuration;

        this.applicationManager =
            applicationManager;
    }

    public Path getInstallPath() {

        return installPath;
    }

    public String getConfiguration() {

        return configuration;
    }

    public ApplicationManager getApplicationManager() {

        return applicationManager;
    }
}