package com.alexisdamien22.servermanager.installer.minecraft.paper;

public class PaperVersion {

    private final String version;

    public PaperVersion(
            String version) {

        this.version = version;
    }

    public String getVersion() {

        return version;
    }

    @Override
    public String toString() {

        return version;
    }
}