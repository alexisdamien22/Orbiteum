package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Path;

import java.time.Duration;

public class AgentHostConfigurationService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final HttpClient client;

    public AgentHostConfigurationService(
            String apiUrl,
            AgentInfo agentInfo) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.client = HttpClient.newHttpClient();
    }

    public Path getManagerRoot() {

        String configuredRoot =
            System.getenv().getOrDefault(
                "INSTALLATION_ROOT",
                "."
            );

        return Path.of(configuredRoot)
            .toAbsolutePath()
            .normalize();
    }

    public void reportManagerRoot()
            throws IOException, InterruptedException {

        Path root = getManagerRoot();

        String payload = """
            {
                "manager_root": "%s"
            }
            """.formatted(
                JsonUtils.escapeString(
                    root.toString()
                )
            );

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/manager-root"
            ))
            .timeout(Duration.ofSeconds(15))
            .header(
                "Content-Type",
                "application/json"
            )
            .header(
                "Authorization",
                "Bearer " + agentInfo.getToken()
            )
            .PUT(
                HttpRequest.BodyPublishers.ofString(payload)
            )
            .build();

        HttpResponse<String> response = client.send(
            request,
            HttpResponse.BodyHandlers.ofString()
        );

        if (response.statusCode() != 200) {

            throw new IOException(
                "Failed reporting manager root: HTTP "
                + response.statusCode()
            );
        }

        System.out.println(
            "Manager root reported: " + root
        );
    }
}