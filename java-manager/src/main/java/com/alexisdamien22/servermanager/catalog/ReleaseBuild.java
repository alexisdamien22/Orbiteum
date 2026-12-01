package com.alexisdamien22.servermanager.catalog;

public class ReleaseBuild {

    private final String version;

    private final String build;

    private final String downloadUrl;

    public ReleaseBuild(
        String version,
        String build,
        String downloadUrl) {

        this.version = version;
        this.build = build;
        this.downloadUrl = downloadUrl;
    }

    public String getVersion() {

        return version;
    }

    public String getBuild() {

        return build;
    }

    public String getDownloadUrl() {

        return downloadUrl;
    }
}