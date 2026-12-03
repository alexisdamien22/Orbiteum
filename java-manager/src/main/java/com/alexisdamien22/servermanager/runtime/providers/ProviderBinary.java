package com.alexisdamien22.servermanager.runtime.providers;

public class ProviderBinary {

    private final String version;

    private final String fileName;

    private final String downloadUrl;

    public ProviderBinary(
            String version,
            String fileName,
            String downloadUrl) {

        this.version = version;
        this.fileName = fileName;
        this.downloadUrl = downloadUrl;
    }

    public String getVersion() {

        return version;
    }

    public String getFileName() {

        return fileName;
    }

    public String getDownloadUrl() {

        return downloadUrl;
    }
}