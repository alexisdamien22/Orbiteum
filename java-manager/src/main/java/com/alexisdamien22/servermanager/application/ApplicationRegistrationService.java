package com.alexisdamien22.servermanager.application;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.config.ApplicationConfig;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.util.List;
import java.time.Duration;

public class ApplicationRegistrationService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final HttpClient client;

    public ApplicationRegistrationService(
            String apiUrl,
            AgentInfo agentInfo) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.client = HttpClient.newHttpClient();
    }

    public void persist(
            long serverId,
            ApplicationConfig config)
            throws IOException, InterruptedException {

        List<String> args = config.getStartupCommand();

        if (args == null || args.isEmpty()) {
            throw new IllegalArgumentException(
                "Application has no startup command"
            );
        }

        StringBuilder json = new StringBuilder();

        json.append("{\"startup_args\":[");

        for (int i = 0; i < args.size(); i++) {

            if (i > 0) {
                json.append(",");
            }

            json.append("\"")
                .append(JsonUtils.escapeString(args.get(i)))
                .append("\"");
        }

        json.append("],\"autostart\":")
            .append(config.isAutoStart())
            .append("}");

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/servers/"
                + serverId
                + "/runtime-config"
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
                HttpRequest.BodyPublishers.ofString(
                    json.toString()
                )
            )
            .build();

        HttpResponse<String> response = client.send(
            request,
            HttpResponse.BodyHandlers.ofString()
        );

        if (response.statusCode() != 200) {
            throw new IOException(
                "Failed persisting application configuration: HTTP "
                + response.statusCode()
            );
        }
    }
}