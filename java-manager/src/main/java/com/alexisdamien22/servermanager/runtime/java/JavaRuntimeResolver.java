package com.alexisdamien22.servermanager.runtime.java;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.runtime.RuntimeResolver;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.nio.file.Path;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

public class JavaRuntimeResolver
        implements RuntimeResolver {

    @Override
    public RuntimeInfo resolve(
        RuntimeRequirement requirement)
        throws Exception {

        Process process =
            new ProcessBuilder(
                "java",
                "-version"
            )
            .redirectErrorStream(true)
            .start();

        BufferedReader reader =
            new BufferedReader(
                new InputStreamReader(
                    process.getInputStream()
                )
            );

        String line =
            reader.readLine();

        if (line == null) {

            return null;
        }

        Matcher matcher =
            Pattern.compile(
                "\"(\\d+)"
            )
            .matcher(
                line
            );

        if (!matcher.find()) {

            return null;
        }

        int version =
            Integer.parseInt(
                matcher.group(1)
            );

        if (
            version
            < requirement.getMinimumVersion()
        ) {

            return null;
        }

        return new RuntimeInfo(
            "java",
            version,
            Path.of(System.getProperty("java.home")),
            Path.of("java")
        );
    }
}