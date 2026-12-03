package com.alexisdamien22.servermanager.runtime;

import java.io.BufferedReader;
import java.io.InputStreamReader;

public class RuntimeValidator {

    public void validate(
        RuntimeInfo runtime)
        throws Exception {

        Process process =
            new ProcessBuilder(
                runtime
                    .getExecutable()
                    .toString(),
                "-version"
            )
            .redirectErrorStream(
                true
            )
            .start();

        StringBuilder output =
            new StringBuilder();

        try (
            BufferedReader reader =
                new BufferedReader(
                    new InputStreamReader(
                        process.getInputStream()
                    )
                )
        ) {

            String line;

            while (
                (line = reader.readLine())
                != null
            ) {

                output.append(
                    line
                );

                output.append(
                    '\n'
                );
            }
        }

        int exitCode =
            process.waitFor();

        if (exitCode != 0) {

            throw new IllegalStateException(
                "Runtime validation failed:\n"
                + output
            );
        }

        String versionOutput =
            output.toString();

        System.out.println(
            "Runtime version output:"
        );

        System.out.println(
            versionOutput
        );

        String expectedVersion =
            String.valueOf(
                runtime.getVersion()
            );

        if (
            !versionOutput.contains(
                expectedVersion
            )
        ) {

            throw new IllegalStateException(
                "Expected Java "
                + expectedVersion
                + " but got:\n"
                + versionOutput
            );
        }
    }
}