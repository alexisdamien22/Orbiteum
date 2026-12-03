package com.alexisdamien22.servermanager.runtime.providers;

public class ProviderBinary {

    private final String version;

    private final String downloadUrl;

    public ProviderBinary(
        String version,
        String downloadUrl) {

        this.version = version;
        this.downloadUrl = downloadUrl;
    }

    public String getVersion() {

        return version;
    }

    public String getDownloadUrl() {

        return downloadUrl;
    }
}