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

import java.util.List;

public class MigrationSourceCleanupService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final ApplicationManager applicationManager;

    private final HttpClient client;

    public MigrationSourceCleanupService(
            String apiUrl,
            AgentInfo agentInfo,
            ApplicationManager applicationManager) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.applicationManager = applicationManager;

        this.client = HttpClient.newHttpClient();
    }

    public int processPending()
            throws IOException, InterruptedException {

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/migrations/pending-unregistration"
            ))
            .timeout(Duration.ofSeconds(30))
            .header(
                "Authorization",
                "Bearer " + agentInfo.getToken()
            )
            .GET()
            .build();

        HttpResponse<String> response = client.send(
            request,
            HttpResponse.BodyHandlers.ofString()
        );

        System.out.println(
            "[" + java.time.Instant.now() + "] "
            + "Source cleanup response: HTTP "
            + response.statusCode()
            + " "
            + response.body()
        );

        if (response.statusCode() != 200) {
            throw new IOException(
                "Source cleanup polling failed: HTTP "
                + response.statusCode()
            );
        }

        String migrationsJson = JsonUtils.extractArray(
            response.body(),
            "migrations"
        );

        List<String> migrations = JsonUtils.splitJsonObjects(
            migrationsJson
        );

        int unregistered = 0;

        for (String migrationJson : migrations) {

            long serverId = JsonUtils.extractLong(
                migrationJson,
                "server_id"
            );

            String applicationId = "server-" + serverId;

            if (applicationManager.isRunning(applicationId)) {

                System.err.println(
                    "Cannot unregister running application "
                    + applicationId
                );

                continue;
            }

            if (
                applicationManager.getConfiguredApplication(
                    applicationId
                ) != null
            ) {

                applicationManager.unregisterApplication(
                    applicationId
                );

                unregistered++;

                System.out.println(
                    "Unregistered migrated application "
                    + applicationId
                );
            }
        }

        return unregistered;
    }
}