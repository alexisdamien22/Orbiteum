package com.alexisdamien22.servermanager.application;

import com.alexisdamien22.servermanager.agent.AgentInfo;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;

public class ApplicationStateService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final HttpClient client;

    public ApplicationStateService(
            String apiUrl,
            AgentInfo agentInfo) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.client = HttpClient.newHttpClient();
    }

    public void updateStatus(
            long serverId,
            String status)
            throws IOException, InterruptedException {

        String payload =
            "{\"status\":\"" + status + "\"}";

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/servers/"
                + serverId
                + "/status"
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
                "Failed updating server "
                + serverId
                + " status: HTTP "
                + response.statusCode()
            );
        }
    }
}