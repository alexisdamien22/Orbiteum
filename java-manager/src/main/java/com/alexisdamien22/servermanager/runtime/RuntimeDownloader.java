package com.alexisdamien22.servermanager.runtime;

import com.alexisdamien22.servermanager.runtime.providers.ProviderBinary;

import java.io.InputStream;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;

public class RuntimeDownloader {

    private final Path cacheDirectory;

    public RuntimeDownloader() {

        this.cacheDirectory =
            Path.of(
                "runtime-cache"
            );
    }

    public Path download(
        ProviderBinary binary)
        throws Exception {

        Files.createDirectories(
            cacheDirectory
        );

        Path destination =
            cacheDirectory.resolve(
                binary.getFileName()
            );

        if (
            Files.exists(
                destination
            )
        ) {

            return destination;
        }

        HttpRequest request =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(
                        binary.getDownloadUrl()
                    )
                )
                .GET()
                .build();

        HttpResponse<InputStream> response =
            HttpClient
                .newHttpClient()
                .send(
                    request,
                    HttpResponse.BodyHandlers.ofInputStream()
                );

        try (
            InputStream input =
                response.body()
        ) {

            System.out.println(
                "HTTP Status: "
                + response.statusCode()
            );

            Files.copy(
                input,
                destination,
                StandardCopyOption.REPLACE_EXISTING
            );

            System.out.println(
                "Downloaded "
                + Files.size(destination)
                + " bytes"
            );

            long size =
                Files.size(
                        destination
                );

            if (size < 1_000_000) {

                throw new IllegalStateException(
                    "Downloaded archive is suspiciously small: "
                    + size
                    + " bytes"
                );
            }
        }

        System.out.println(
            "Archive: "
            + destination
        );

        System.out.println(
            "Size: "
            + Files.size(destination)
        );

        return destination;
    }
}