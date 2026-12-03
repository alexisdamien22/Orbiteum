package com.alexisdamien22.servermanager.runtime.providers;

public class ProviderRelease {

    private final String version;

    public ProviderRelease(
        String version) {

        this.version = version;
    }

    public String getVersion() {

        return version;
    }
}