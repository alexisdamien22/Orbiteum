package com.alexisdamien22.servermanager.migration;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.application.ApplicationRestorationService;
import com.alexisdamien22.servermanager.config.ApplicationConfig;

import java.io.IOException;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.util.List;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Files;
import java.nio.file.Path;

import java.time.Duration;

public class MigrationDestinationService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final ApplicationManager applicationManager;
    private final ApplicationRestorationService restorationService;
    private final Set<Long> registeredMigrations =
        ConcurrentHashMap.newKeySet();

    private final HttpClient client;

    public MigrationDestinationService(
            String apiUrl,
            AgentInfo agentInfo,
            ApplicationManager applicationManager) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.applicationManager = applicationManager;

        this.restorationService =
            new ApplicationRestorationService(
                apiUrl,
                agentInfo,
                applicationManager
            );

        this.client = HttpClient.newHttpClient();
    }

    public void registerDestination(
            long migrationId,
            long serverId)
            throws IOException, InterruptedException {

        // ====================================================
        // 1. RESTORE APPLICATION
        // ====================================================

        boolean restored =
            restorationService.restoreApplication(
                serverId
            );

        if (!restored) {
            throw new IOException(
                "Destination application restoration failed: "
                + serverId
            );
        }

        // ====================================================
        // 2. VERIFY APPLICATION CONFIGURATION
        // ====================================================

        String applicationId = "server-" + serverId;

        ApplicationConfig config =
            applicationManager.getConfiguredApplication(
                applicationId
            );

        if (config == null) {
            throw new IOException(
                "Destination application not registered"
            );
        }

        Path workingDirectory = Path.of(
            config.getWorkingDirectory()
        ).toAbsolutePath().normalize();

        if (!Files.isDirectory(workingDirectory)) {
            throw new IOException(
                "Destination installation directory missing: "
                + workingDirectory
            );
        }

        if (
            config.getStartupCommand() == null
            || config.getStartupCommand().isEmpty()
        ) {
            throw new IOException(
                "Destination startup command missing"
            );
        }

        // ====================================================
        // 3. CONFIRM DESTINATION READY
        // ====================================================

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/migrations/"
                + migrationId
                + "/destination-ready"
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
                "Destination readiness confirmation failed: HTTP "
                + response.statusCode()
            );
        }

        System.out.println(
            "Migration #"
            + migrationId
            + " destination application registered: "
            + applicationId
        );
    }

    public int processPending()
        throws IOException, InterruptedException {

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/migrations/pending-registration"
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

        if (response.statusCode() != 200) {
            throw new IOException(
                "Failed loading destination migrations: HTTP "
                + response.statusCode()
            );
        }

        String migrationsJson;

        List<String> migrations;

        try {

            migrationsJson = JsonUtils.extractArray(
                response.body(),
                "migrations"
            );

            migrations = JsonUtils.splitJsonObjects(
                migrationsJson
            );

        } catch (IllegalArgumentException exception) {

            throw new IOException(
                "Invalid destination migration response",
                exception
            );
        }

        int registered = 0;

        for (String migrationJson : migrations) {

            long migrationId = JsonUtils.extractLong(
                migrationJson,
                "id"
            );

            long serverId = JsonUtils.extractLong(
                migrationJson,
                "server_id"
            );

            if (registeredMigrations.contains(migrationId)) {
                continue;
            }

            try {

                registerDestination(
                    migrationId,
                    serverId
                );

                registeredMigrations.add(migrationId);

                registered++;

            } catch (Exception exception) {

                System.err.println(
                    "Failed registering destination migration #"
                    + migrationId
                    + ": "
                    + exception.getMessage()
                );
            }
        }

        return registered;
    }
}