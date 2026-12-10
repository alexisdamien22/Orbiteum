package com.alexisdamien22.servermanager.installer.minecraft.paper;

import java.nio.file.Path;

public class PaperInstallationConfiguration {

    private final String name;

    private final String minecraftVersion;

    private final String build;

    private final Path installPath;

    public PaperInstallationConfiguration(
            String name,
            String minecraftVersion,
            String build,
            Path installPath) {

        this.name = name;
        this.minecraftVersion = minecraftVersion;
        this.build = build;
        this.installPath = installPath;
    }

    public String getName() {
        return name;
    }

    public String getMinecraftVersion() {
        return minecraftVersion;
    }

    public String getBuild() {
        return build;
    }

    public Path getInstallPath() {
        return installPath;
    }
}