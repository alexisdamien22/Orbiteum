package com.alexisdamien22.servermanager.runtime.java;

public class JavaRuntimeDownloadInfo {

    private final int version;

    private final String downloadUrl;

    public JavaRuntimeDownloadInfo(
        int version,
        String downloadUrl) {

        this.version = version;
        this.downloadUrl = downloadUrl;
    }

    public int getVersion() {
        return version;
    }

    public String getDownloadUrl() {
        return downloadUrl;
    }
}