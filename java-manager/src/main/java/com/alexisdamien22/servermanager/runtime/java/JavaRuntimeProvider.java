package com.alexisdamien22.servermanager.runtime.java;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeProvider;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;

import java.nio.file.Files;
import java.nio.file.Path;

public class JavaRuntimeProvider
        implements RuntimeProvider {

    @Override
    public RuntimeInfo install(
            RuntimeRequirement requirement)
            throws Exception {

        Path runtimeDirectory =
            Path.of(
                "runtimes",
                "java-"
                + requirement.getMinimumVersion()
            );

        Path binDirectory =
            runtimeDirectory.resolve(
                "bin"
            );

        Files.createDirectories(
            binDirectory
        );

        Path executable =
            binDirectory.resolve(
                "java"
            );

        Files.writeString(
            executable,
            "mock-java-runtime"
        );

        return new RuntimeInfo(
            "java",
            requirement.getMinimumVersion(),
            runtimeDirectory,
            executable
        );
    }
}