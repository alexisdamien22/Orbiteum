package com.alexisdamien22.servermanager.installer.minecraft.paper;

import java.io.IOException;

import java.net.URI;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.util.regex.Matcher;
import java.util.regex.Pattern;

public class PaperApiClient {

    private static final String API_URL =
            "https://fill.papermc.io/v3";

    private final HttpClient client;

    public PaperApiClient() {

        this.client =
                HttpClient.newHttpClient();
    }

    public PaperBuild resolveLatestBuild(
            String version)
            throws IOException,
                   InterruptedException {

        HttpRequest request =
                HttpRequest.newBuilder()
                        .uri(
                                URI.create(
                                        API_URL
                                        + "/projects/paper/versions/"
                                        + version
                                        + "/builds?channel=STABLE"
                                )
                        )
                        .header(
                                "User-Agent",
                                "ServerManager/0.6.0"
                        )
                        .GET()
                        .build();

        HttpResponse<String> response =
                client.send(
                        request,
                        HttpResponse
                                .BodyHandlers
                                .ofString()
                );

        if (
                response.statusCode()
                != 200
        ) {

            throw new IOException(
                    "Paper API request failed: "
                    + response.statusCode()
            );
        }

        String body =
                response.body();

        int build =
                extractFirstBuild(
                        body
                );

        String downloadUrl =
                extractFirstDownloadUrl(
                        body
                );

        return new PaperBuild(
                version,
                build,
                downloadUrl
        );
    }

    private int extractFirstBuild(
            String json) {

        Pattern pattern =
                Pattern.compile(
                        "\"id\"\\s*:\\s*(\\d+)"
                );

        Matcher matcher =
                pattern.matcher(
                        json
                );

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                    "No build found"
            );
        }

        return Integer.parseInt(
                matcher.group(1)
        );
    }

    private String extractFirstDownloadUrl(
            String json) {

        Pattern pattern =
                Pattern.compile(
                        "\"url\"\\s*:\\s*\"([^\"]+)\""
                );

        Matcher matcher =
                pattern.matcher(
                        json
                );

        if (!matcher.find()) {

            throw new IllegalArgumentException(
                    "No download url found"
            );
        }

        return matcher.group(1)
                .replace("\\/", "/");
    }
}