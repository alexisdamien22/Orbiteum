package com.alexisdamien22.servermanager.runtime.providers.java;

import com.alexisdamien22.servermanager.runtime.RuntimeDownloader;
import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.runtime.providers.ProviderBinary;
import com.alexisdamien22.servermanager.runtime.providers.ProviderRelease;
import com.alexisdamien22.servermanager.runtime.providers.RuntimeProvider;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

public class JavaProvider
    implements RuntimeProvider {

    private final JavaApiClient apiClient;

    public JavaProvider() {

        this.apiClient =
            new JavaApiClient();
    }

    @Override
    public String getType() {

        return "java";
    }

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
            Path.of(
                System.getProperty(
                    "java.home"
                )
            ),
            Path.of("java")
        );
    }

    @Override
    public RuntimeInfo install(
        RuntimeRequirement requirement)
        throws Exception {

        ProviderBinary binary =
            apiClient.getLatestBinary(
                requirement.getMinimumVersion()
            );

        RuntimeDownloader downloader =
            new RuntimeDownloader();

        Path archive =
            downloader.download(
                binary
            );

        System.out.println(
            "Downloaded runtime archive: "
            + archive
        );

        Path runtimeDirectory =
            Path.of(
                "runtimes",
                "java-"
                + requirement.getMinimumVersion()
            );

        Files.createDirectories(
            runtimeDirectory
        );

        return new RuntimeInfo(
            "java",
            requirement.getMinimumVersion(),
            runtimeDirectory,
            runtimeDirectory.resolve(
                "bin"
            ).resolve(
                "java"
            )
        );
    }

    @Override
    public List<ProviderRelease> getVersions()
        throws Exception {

        return apiClient.getVersions();
    }

    public List<ProviderRelease> getLtsVersions()
        throws Exception {

        return apiClient.getLtsVersions();
    }
}