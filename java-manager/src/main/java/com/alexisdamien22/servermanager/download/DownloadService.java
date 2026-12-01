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
                HttpClient.newHttpClient();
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
                HttpRequest.newBuilder()
                        .uri(
                                URI.create(
                                        url
                                )
                        )
                        .header(
                                "User-Agent",
                                "ServerManager/0.6.0"
                        )
                        .GET()
                        .build();

        HttpResponse<java.io.InputStream>
                response =
                client.send(
                        request,
                        HttpResponse.BodyHandlers.ofInputStream()
                );

        if (
                response.statusCode()
                < 200
                || response.statusCode()
                >= 300
        ) {

            throw new IOException(
                    "Download failed: HTTP "
                    + response.statusCode()
            );
        }

        Files.copy(
                response.body(),
                destination,
                StandardCopyOption.REPLACE_EXISTING
        );
    }
}