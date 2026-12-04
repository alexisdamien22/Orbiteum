package com.alexisdamien22.servermanager.installer;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.profile.ProfileInfo;

import java.nio.file.Path;

public class InstallationContext {

    private final Path installPath;

    private final ProfileInfo profile;

    private final ApplicationManager applicationManager;

    public InstallationContext(
            Path installPath,
            ProfileInfo profile,
            ApplicationManager applicationManager) {

        this.installPath =
                installPath;

        this.profile =
                profile;

        this.applicationManager =
                applicationManager;
    }

    public Path getInstallPath() {

        return installPath;
    }

    public ProfileInfo getProfile() {

        return profile;
    }

    public ApplicationManager getApplicationManager() {

        return applicationManager;
    }
}