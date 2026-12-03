package com.alexisdamien22.servermanager.runtime.providers.java;

import com.alexisdamien22.servermanager.runtime.RuntimeDownloader;
import com.alexisdamien22.servermanager.runtime.RuntimeExtractor;
import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.runtime.platform.PlatformDetector;
import com.alexisdamien22.servermanager.runtime.platform.RuntimePlatform;
import com.alexisdamien22.servermanager.runtime.providers.ProviderBinary;
import com.alexisdamien22.servermanager.runtime.providers.ProviderRelease;
import com.alexisdamien22.servermanager.runtime.providers.RuntimeProvider;

import java.io.BufferedReader;
import java.io.InputStreamReader;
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

        PlatformDetector detector =
            new PlatformDetector();

        RuntimePlatform platform =
            detector.detect();

        ProviderBinary binary =
            apiClient.getLatestBinary(
                requirement.getMinimumVersion(),
                platform
            );

        RuntimeDownloader downloader =
            new RuntimeDownloader();

        Path archive =
            downloader.download(
                binary
            );

        RuntimeExtractor extractor =
            new RuntimeExtractor();

        return extractor.extract(
            archive,
            requirement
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