package com.alexisdamien22.servermanager.migration;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.time.Duration;

public class MigrationService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final ApplicationManager applicationManager;

    private final HttpClient client;

    public MigrationService(
            String apiUrl,
            AgentInfo agentInfo,
            ApplicationManager applicationManager) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.applicationManager = applicationManager;

        this.client = HttpClient.newHttpClient();
    }

    public boolean processNext()
            throws IOException, InterruptedException {

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl + "/api/agents/migrations/claim"
            ))
            .timeout(Duration.ofSeconds(30))
            .header(
                "Authorization",
                "Bearer " + agentInfo.getToken()
            )
            .POST(
                HttpRequest.BodyPublishers.noBody()
            )
            .build();

        HttpResponse<String> response = client.send(
            request,
            HttpResponse.BodyHandlers.ofString()
        );

        if (response.statusCode() != 200) {
            throw new IOException(
                "Migration claim failed: HTTP "
                + response.statusCode()
            );
        }

        String body = response.body();

        if (JsonUtils.containsNull(body, "migration")) {
            return false;
        }

        long migrationId = JsonUtils.extractLong(
            body,
            "id"
        );

        long serverId = JsonUtils.extractLong(
            body,
            "server_id"
        );

        String applicationId = "server-" + serverId;

        System.out.println(
            "Preparing migration "
            + migrationId
            + " for "
            + applicationId
        );

        if (applicationManager.isRunning(applicationId)) {

            boolean stopped =
                applicationManager.stopApplication(
                    applicationId
                );

            if (!stopped) {
                throw new IOException(
                    "Failed stopping application "
                    + applicationId
                );
            }
        }

        if (applicationManager.isRunning(applicationId)) {
            throw new IOException(
                "Application is still running: "
                + applicationId
            );
        }

        HttpRequest preparedRequest = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/migrations/"
                + migrationId
                + "/prepared"
            ))
            .timeout(Duration.ofSeconds(30))
            .header(
                "Authorization",
                "Bearer " + agentInfo.getToken()
            )
            .POST(
                HttpRequest.BodyPublishers.noBody()
            )
            .build();

        HttpResponse<String> preparedResponse = client.send(
            preparedRequest,
            HttpResponse.BodyHandlers.ofString()
        );

        if (preparedResponse.statusCode() != 200) {
            throw new IOException(
                "Migration preparation failed: HTTP "
                + preparedResponse.statusCode()
            );
        }

        System.out.println(
            "Migration "
            + migrationId
            + " prepared for transfer"
        );

        return true;
    }
}