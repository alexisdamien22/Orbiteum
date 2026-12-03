package com.alexisdamien22.servermanager.runtime;

import com.alexisdamien22.servermanager.runtime.extractors.ExtractionManager;

import java.nio.file.Files;
import java.nio.file.Path;

public class RuntimeExtractor {

    private final ExtractionManager
        extractionManager;

    public RuntimeExtractor() {

        this.extractionManager =
            new ExtractionManager();
    }

    public RuntimeInfo extract(
        Path archive,
        RuntimeRequirement requirement)
        throws Exception {

        Path runtimeDirectory =
            Path.of(
                "runtimes",
                requirement.getType()
                + "-"
                + requirement.getMinimumVersion()
            );

        Path executable =
            runtimeDirectory
                .resolve("bin")
                .resolve("java");

        if (
            Files.exists(
                executable
            )
        ) {

            return new RuntimeInfo(
                requirement.getType(),
                requirement.getMinimumVersion(),
                runtimeDirectory,
                executable
            );
        }

        extractionManager.extract(
            archive,
            runtimeDirectory
        );

        if (
            !Files.exists(
                executable
            )
        ) {

            throw new IllegalStateException(
                "Runtime executable not found: "
                + executable
            );
        }

        RuntimeInfo runtime =
            new RuntimeInfo(
                requirement.getType(),
                requirement.getMinimumVersion(),
                runtimeDirectory,
                executable
            );

        RuntimeValidator validator =
            new RuntimeValidator();

        validator.validate(
            runtime
        );

        return runtime;
    }
}