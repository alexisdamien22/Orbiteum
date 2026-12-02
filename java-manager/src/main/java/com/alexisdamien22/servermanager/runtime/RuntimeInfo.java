package com.alexisdamien22.servermanager.runtime;

import java.nio.file.Path;

public class RuntimeInfo {

    private final String type;

    private final int version;

    private final Path home;

    private final Path executable;

    public RuntimeInfo(
            String type,
            int version,
            Path home,
            Path executable) {

        this.type = type;
        this.version = version;
        this.home = home;
        this.executable = executable;
    }

    public String getType() {
        return type;
    }

    public int getVersion() {
        return version;
    }

    public Path getHome() {
        return home;
    }

    public Path getExecutable() {
        return executable;
    }
}
