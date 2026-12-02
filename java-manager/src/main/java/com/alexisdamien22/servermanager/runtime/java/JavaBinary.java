package com.alexisdamien22.servermanager.runtime.java;

public class JavaBinary {

    private final int version;

    private final String downloadUrl;

    public JavaBinary(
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