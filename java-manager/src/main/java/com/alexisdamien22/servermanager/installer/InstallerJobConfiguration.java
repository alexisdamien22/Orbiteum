package com.alexisdamien22.servermanager.installer;

public class InstallerJobConfiguration {

    private final String installer;

    private final String installPath;

    public InstallerJobConfiguration(
        String installer,
        String installPath) {

        this.installer = installer;
        this.installPath = installPath;
    }

    public String getInstaller() {
        return installer;
    }

    public String getInstallPath() {
        return installPath;
    }
}