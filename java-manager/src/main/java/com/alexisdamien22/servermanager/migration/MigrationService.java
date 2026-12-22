package com.alexisdamien22.servermanager.migration;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.config.ApplicationConfig;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Path;

import java.time.Duration;

public class MigrationService {

    private final String apiUrl;

    private final AgentInfo agentInfo;

    private final ApplicationManager applicationManager;

    private final HttpClient client;

    private final MigrationArchiveService archiveService;

    public MigrationService(
            String apiUrl,
            AgentInfo agentInfo,
            ApplicationManager applicationManager) {

        this.apiUrl =
            apiUrl.replaceAll("/+$", "");

        this.agentInfo = agentInfo;

        this.applicationManager =
            applicationManager;

        this.client =
            HttpClient.newHttpClient();

        Path installationRoot = Path.of(
            System.getenv().getOrDefault(
                "INSTALLATION_ROOT",
                "."
            )
        );

        Path archiveRoot = Path.of(
            System.getenv().getOrDefault(
                "MIGRATION_ARCHIVE_ROOT",
                "data/migration-archives"
            )
        );

        this.archiveService =
            new MigrationArchiveService(
                installationRoot,
                archiveRoot
            );
    }

    public boolean processNext()
            throws IOException, InterruptedException {

        HttpRequest claimRequest =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(
                        apiUrl
                        + "/api/agents/migrations/claim"
                    )
                )
                .timeout(
                    Duration.ofSeconds(30)
                )
                .header(
                    "Authorization",
                    "Bearer "
                    + agentInfo.getToken()
                )
                .POST(
                    HttpRequest.BodyPublishers.noBody()
                )
                .build();

        HttpResponse<String> claimResponse =
            client.send(
                claimRequest,
                HttpResponse.BodyHandlers.ofString()
            );

        if (claimResponse.statusCode() != 200) {

            throw new IOException(
                "Migration claim failed: HTTP "
                + claimResponse.statusCode()
            );
        }

        String body =
            claimResponse.body();

        if (
            JsonUtils.containsNull(
                body,
                "migration"
            )
        ) {
            return false;
        }

        long migrationId =
            JsonUtils.extractLong(
                body,
                "id"
            );

        long serverId =
            JsonUtils.extractLong(
                body,
                "server_id"
            );

        String applicationId =
            "server-" + serverId;

        System.out.println(
            "Claimed migration #"
            + migrationId
            + " for application "
            + applicationId
        );

        ApplicationConfig config =
            applicationManager.getConfiguredApplication(
                applicationId
            );

        if (config == null) {

            throw new IOException(
                "Cannot migrate unknown application: "
                + applicationId
            );
        }

        if (
            applicationManager.isRunning(
                applicationId
            )
        ) {

            System.out.println(
                "Stopping application "
                + applicationId
                + " before migration"
            );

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
     // ====================================================

        if (
            applicationManager.isRunning(
                applicationId
            )
        ) {

            throw new IOException(
                "Application is still running: "
                + applicationId
            );
        }

        System.out.println(
            "Application "
            + applicationId
            + " stopped successfully"
        );

        HttpRequest preparedRequest =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(
                        apiUrl
                        + "/api/agents/migrations/"
                        + migrationId
                        + "/prepared"
                    )
                )
                .timeout(
                    Duration.ofSeconds(30)
                )
                .header(
                    "Authorization",
                    "Bearer "
                    + agentInfo.getToken()
                )
                .POST(
                    HttpRequest.BodyPublishers.noBody()
                )
                .build();

        HttpResponse<String> preparedResponse =
            client.send(
                preparedRequest,
                HttpResponse.BodyHandlers.ofString()
            );

        if (
            preparedResponse.statusCode()
            != 200
        ) {

            throw new IOException(
                "Migration preparation failed: HTTP "
                + preparedResponse.statusCode()
            );
        }

        System.out.println(
            "Migration #"
            + migrationId
            + " prepared for transfer"
        );

        String workingDirectory =
            config.getWorkingDirectory();

        if (
            workingDirectory == null
            || workingDirectory.isBlank()
        ) {

            throw new IOException(
                "Application has no working directory: "
                + applicationId
            );
        }

        Path installPath =
            Path.of(
                workingDirectory
            );

        System.out.println(
            "Creating migration archive for "
            + applicationId
        );

        MigrationArchiveService.ArchiveResult archive =
            archiveService.createArchive(
                migrationId,
                installPath
            );

        if (
            archive.size() <= 0
            || archive.sha256() == null
            || archive.sha256().isBlank()
        ) {

            throw new IOException(
                "Invalid migration archive for "
                + applicationId
            );
        }

        System.out.println(
            "Migration archive created: "
            + archive.path()
        );

        System.out.println(
            "Archive size: "
            + archive.size()
            + " bytes"
        );

        System.out.println(
            "Archive SHA-256: "
            + archive.sha256()
        );

        String payload =
            """
            {
                "archive_size": %d,
                "archive_sha256": "%s"
            }
            """
            .formatted(
                archive.size(),
                archive.sha256()
            );

        HttpRequest archiveRequest =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(
                        apiUrl
                        + "/api/agents/migrations/"
                        + migrationId
                        + "/archive-ready"
                    )
                )
                .timeout(
                    Duration.ofSeconds(30)
                )
                .header(
                    "Content-Type",
                    "application/json"
                )
                .header(
                    "Authorization",
                    "Bearer "
                    + agentInfo.getToken()
                )
                .POST(
                    HttpRequest.BodyPublishers.ofString(
                        payload
                    )
                )
                .build();

        HttpResponse<String> archiveResponse =
            client.send(
                archiveRequest,
                HttpResponse.BodyHandlers.ofString()
            );

        if (
            archiveResponse.statusCode()
            != 200
        ) {

            throw new IOException(
                "Failed reporting migration archive: HTTP "
                + archiveResponse.statusCode()
            );
        }

        System.out.println(
            "Migration #"
            + migrationId
            + " archive ready for transfer"
        );

        System.out.println(
            "Archive: "
            + archive.path()
        );

        System.out.println(
            "Size: "
            + archive.size()
            + " bytes"
        );

        System.out.println(
            "SHA-256: "
            + archive.sha256()
        );

        return true;
    }
}