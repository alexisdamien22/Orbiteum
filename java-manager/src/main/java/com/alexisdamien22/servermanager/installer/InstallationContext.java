package com.alexisdamien22.servermanager.installer;

import com.alexisdamien22.servermanager.profile.ProfileInfo;

import java.nio.file.Path;

public class InstallationContext {

    private final Path installPath;

    private final ProfileInfo profile;

    public InstallationContext(
            Path installPath,
            ProfileInfo profile) {

        this.installPath = installPath;
        this.profile = profile;
    }

    public Path getInstallPath() {
        return installPath;
    }

    public ProfileInfo getProfile() {

        return profile;
    }
}