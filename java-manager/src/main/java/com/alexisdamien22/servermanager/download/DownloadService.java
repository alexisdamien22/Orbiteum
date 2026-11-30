package com.alexisdamien22.servermanager.download;

import java.io.IOException;

import java.net.URI;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;

public class DownloadService {

    private final HttpClient client;

    public DownloadService() {

        this.client =
            HttpClient
                .newBuilder()
                .followRedirects(
                    HttpClient.Redirect.NORMAL
                )
                    .build();
    }

    public void download(
        String url,
        Path destination)
        throws IOException,
            InterruptedException {

        Files.createDirectories(
            destination.getParent()
        );

        HttpRequest request =
            HttpRequest
                .newBuilder()
                .uri(
                    URI.create(
                        url
                    )
                )
                .GET()
                .build();

        HttpResponse<Path> response =
            client.send(
                request,
                HttpResponse
                    .BodyHandlers
                    .ofFile(
                        destination
                    )
            );

        if (
            response.statusCode()
            < 200
            || response.statusCode()
            >= 300
        ) {

            Files.deleteIfExists(
                destination
            );

            throw new IOException(
                "Download failed: "
                + response.statusCode()
            );
        }
    }
}