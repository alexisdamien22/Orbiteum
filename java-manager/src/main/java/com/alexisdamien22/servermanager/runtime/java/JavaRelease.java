package com.alexisdamien22.servermanager.runtime.java;

public class JavaRelease {

    private final int version;

    public JavaRelease(
            int version) {

        this.version = version;
    }

    public int getVersion() {

        return version;
    }
}