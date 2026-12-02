package com.alexisdamien22.servermanager.runtime;

import java.nio.file.Path;

public class RuntimeInfo {

    private final String type;

    private final int version;

    private final Path executable;

    public RuntimeInfo(
        String type,
        int version,
        Path executable) {

        this.type = type;
        this.version = version;
        this.executable = executable;
    }

    public String getType() {
        return type;
    }

    public int getVersion() {
        return version;
    }

    public Path getExecutable() {
        return executable;
    }
}