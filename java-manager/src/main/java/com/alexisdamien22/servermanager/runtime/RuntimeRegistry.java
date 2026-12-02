package com.alexisdamien22.servermanager.runtime;

import java.nio.file.Files;
import java.nio.file.Path;

public class RuntimeRegistry {

    private final Path runtimesDirectory;

    public RuntimeRegistry() {

        this.runtimesDirectory =
            Path.of(
                "runtimes"
            );
    }

    public RuntimeInfo findRuntime(
        RuntimeRequirement requirement) {

        Path runtimeDirectory =
            runtimesDirectory.resolve(
                requirement.getType()
                + "-"
                + requirement.getMinimumVersion()
            );

        if (
            Files.exists(
                runtimeDirectory
            )
        ) {

            return new RuntimeInfo(
                requirement.getType(),
                requirement.getMinimumVersion(),
                runtimeDirectory
            );
        }

        return null;
    }
}