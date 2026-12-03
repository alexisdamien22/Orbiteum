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

    private final HttpClient client;

    public RuntimeDownloader() {

        this.cacheDirectory =
            Path.of(
                "runtime-cache"
            );

        this.client =
            HttpClient.newBuilder()
                .followRedirects(
                    HttpClient.Redirect.ALWAYS
                )
                .build();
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

            long existingSize =
                Files.size(
                    destination
                );

            System.out.println(
                "Cached archive size: "
                + existingSize
                + " bytes"
            );

            if (existingSize > 1_000_000) {

                System.out.println(
                    "Using cached archive"
                );

                return destination;
            }

            System.out.println(
                "Deleting corrupted archive"
            );

            Files.delete(
                destination
            );
        }

        System.out.println(
            "Downloading from:"
        );

        System.out.println(
            binary.getDownloadUrl()
        );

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
            client.send(
                request,
                HttpResponse.BodyHandlers.ofInputStream()
            );

        System.out.println(
            "HTTP Status: "
            + response.statusCode()
        );

        if (
            response.statusCode() != 200
        ) {

            throw new IllegalStateException(
                "Download failed. HTTP "
                + response.statusCode()
            );
        }

        try (
            InputStream input =
                response.body()
        ) {

            Files.copy(
                input,
                destination,
                StandardCopyOption.REPLACE_EXISTING
            );
        }

        long size =
            Files.size(
                destination
            );

        System.out.println(
            "Downloaded "
            + size
            + " bytes"
        );

        if (size < 1_000_000) {

            throw new IllegalStateException(
                "Downloaded archive is suspiciously small: "
                + size
                + " bytes"
            );
        }

        System.out.println(
            "Archive: "
            + destination
        );

        System.out.println(
            "Size: "
            + size
            + " bytes"
        );

        return destination;
    }
}