package com.alexisdamien22.servermanager.runtime.java;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.util.ArrayList;
import java.util.List;

public class JavaApiClient {

    private static final String API_URL =
            "https://api.adoptium.net";

    private final HttpClient client;

    public JavaApiClient() {

        this.client =
                HttpClient.newHttpClient();
    }

    public List<JavaRelease> getVersions()
            throws IOException,
                   InterruptedException {

        HttpRequest request =
                HttpRequest.newBuilder()
                        .uri(
                                URI.create(
                                        API_URL
                                        + "/v3/info/available_releases"
                                )
                        )
                        .GET()
                        .build();

        HttpResponse<String> response =
                client.send(
                        request,
                        HttpResponse.BodyHandlers.ofString()
                );

        if (response.statusCode() != 200) {

            throw new IOException(
                    "Failed to retrieve Java versions"
            );
        }

        String body =
                response.body();

        String releases =
                JsonUtils.extractArray(
                        body,
                        "available_releases"
                );

        List<JavaRelease> result =
                new ArrayList<>();

        for (
                String value
                : releases
                        .replace("[", "")
                        .replace("]", "")
                        .split(",")
        ) {

            String trimmed =
                    value.trim();

            if (trimmed.isEmpty()) {

                continue;
            }

            result.add(
                    new JavaRelease(
                            Integer.parseInt(
                                    trimmed
                            )
                    )
            );
        }

        return result;
    }

    public List<JavaRelease> getLtsVersions()
            throws IOException,
                   InterruptedException {

        HttpRequest request =
                HttpRequest.newBuilder()
                        .uri(
                                URI.create(
                                        API_URL
                                        + "/v3/info/available_releases"
                                )
                        )
                        .GET()
                        .build();

        HttpResponse<String> response =
                client.send(
                        request,
                        HttpResponse.BodyHandlers.ofString()
                );

        if (response.statusCode() != 200) {

            throw new IOException(
                    "Failed to retrieve Java LTS versions"
            );
        }

        String body =
                response.body();

        String releases =
                JsonUtils.extractArray(
                        body,
                        "available_lts_releases"
                );

        List<JavaRelease> result =
                new ArrayList<>();

        for (
                String value
                : releases
                        .replace("[", "")
                        .replace("]", "")
                        .split(",")
        ) {

            String trimmed =
                    value.trim();

            if (trimmed.isEmpty()) {

                continue;
            }

            result.add(
                    new JavaRelease(
                            Integer.parseInt(
                                    trimmed
                            )
                    )
            );
        }

        return result;
    }
}