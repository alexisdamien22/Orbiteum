package com.alexisdamien22.servermanager.installer.minecraft.paper;

public class PaperBuild {

    private final String version;

    private final int build;

    private final String downloadUrl;

    public PaperBuild(
            String version,
            int build,
            String downloadUrl) {

        this.version = version;
        this.build = build;
        this.downloadUrl = downloadUrl;
    }

    public String getVersion() {

        return version;
    }

    public int getBuild() {

        return build;
    }

    public String getDownloadUrl() {

        return downloadUrl;
    }
}