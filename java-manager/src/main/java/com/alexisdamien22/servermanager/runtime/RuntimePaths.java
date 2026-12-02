package com.alexisdamien22.servermanager.runtime;

import java.nio.file.Path;

public final class RuntimePaths {

    private RuntimePaths() {
    }

    public static final Path RUNTIMES_DIRECTORY =
        Path.of("runtimes");

    public static final Path CACHE_DIRECTORY =
        Path.of("runtime-cache");
}