package com.alexisdamien22.servermanager.runtime.providers.java;

import com.alexisdamien22.servermanager.runtime.providers.ProviderBinary;
import com.alexisdamien22.servermanager.runtime.providers.ProviderRelease;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.util.ArrayList;
import java.util.List;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

public class JavaApiClient {

    private static final String API_URL =
        "https://api.adoptium.net/v3/info/available_releases";

    private final HttpClient client;

    public JavaApiClient() {

        this.client =
            HttpClient.newHttpClient();
    }

    public List<ProviderRelease> getVersions()
        throws IOException,
           InterruptedException {

        String body =
            getAvailableReleasesJson();

        return parseReleases(
            body,
            "available_releases"
        );
    }

    public List<ProviderRelease> getLtsVersions()
        throws IOException,
           InterruptedException {

        String body =
            getAvailableReleasesJson();

        return parseReleases(
            body,
            "available_lts_releases"
        );
    }

    private String getAvailableReleasesJson()
        throws IOException,
           InterruptedException {

        HttpRequest request =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(
                        API_URL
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
                "Failed to call Adoptium API. HTTP "
                + response.statusCode()
            );
        }

        System.out.println(
            response.body()
        );

        return response.body();
    }

    private List<ProviderRelease> parseReleases(
        String json,
        String fieldName) {

        Pattern pattern =
            Pattern.compile(
                "\""
                + fieldName
                + "\"\\s*:\\s*\\[(.*?)\\]",
                Pattern.DOTALL
            );

        Matcher matcher =
            pattern.matcher(
                json
            );

        if (!matcher.find()) {

            throw new IllegalStateException(
                "Missing field: "
                + fieldName
            );
        }

        String value =
            matcher.group(1);

        List<ProviderRelease> releases =
            new ArrayList<>();

        if (value.isBlank()) {

            return releases;
        }

        String[] tokens =
            value.split(",");

        for (String token : tokens) {

            releases.add(
                new ProviderRelease(
                    token.trim()
                )
            );
        }

        return releases;
    }

    public ProviderBinary getLatestBinary(
        int version)
        throws Exception {

        String url =
            "https://api.adoptium.net/v3/assets/latest/"
            + version
            + "/hotspot";

        HttpRequest request =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(url)
                )
                .GET()
                .build();

        HttpResponse<String> response =
            client.send(
                request,
                HttpResponse.BodyHandlers.ofString()
            );

        String body =
            response.body();

        Matcher matcher =
            Pattern.compile(
                "\"link\"\\s*:\\s*\"([^\"]+)\""
            )
            .matcher(
                body
            );

        if (!matcher.find()) {

            throw new IllegalStateException(
                "Unable to find binary URL"
            );
        }

        String downloadUrl =
            matcher.group(1);

        String fileName =
            downloadUrl.substring(
                downloadUrl.lastIndexOf('/')
                + 1
            );

        return new ProviderBinary(
            String.valueOf(version),
            fileName,
            downloadUrl
        );
    }
}