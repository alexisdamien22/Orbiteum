package com.alexisdamien22.servermanager.migration;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;

import java.security.MessageDigest;

import java.time.Duration;

import java.util.HexFormat;

public class MigrationDownloadService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final HttpClient client;
    private final Path downloadRoot;
    private final MigrationExtractionService extractionService;
    private final MigrationPromotionService promotionService;


    public MigrationDownloadService(
            String apiUrl,
            AgentInfo agentInfo,
            Path downloadRoot) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;
        this.client = HttpClient.newHttpClient();

        this.downloadRoot =
            downloadRoot.toAbsolutePath().normalize();

        Path stagingRoot = Path.of(
            System.getenv().getOrDefault(
                "MIGRATION_STAGING_ROOT",
                "data/migration-staging"
            )
        );
        
        this.extractionService =
            new MigrationExtractionService(
                stagingRoot
            );

        Path installationRoot = Path.of(
            System.getenv().getOrDefault(
                "INSTALLATION_ROOT",
                "."
            )
        );

        this.promotionService =
            new MigrationPromotionService(
                installationRoot
            );
    }

    public boolean processNext()
            throws Exception {

        HttpRequest claimRequest = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/migrations/claim-transfer"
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

        HttpResponse<String> claimResponse =
            client.send(
                claimRequest,
                HttpResponse.BodyHandlers.ofString()
            );

        if (claimResponse.statusCode() != 200) {
            throw new IOException(
                "Transfer claim failed: HTTP "
                + claimResponse.statusCode()
            );
        }

        String body = claimResponse.body();

        if (JsonUtils.containsNull(body, "migration")) {
            return false;
        }

        long migrationId = JsonUtils.extractLong(
            body,
            "id"
        );

        String sourceUrl = JsonUtils.extractString(
            body,
            "source_agent_url"
        );

        long expectedSize = JsonUtils.extractLong(
            body,
            "archive_size"
        );

        String expectedSha256 = JsonUtils.extractString(
            body,
            "archive_sha256"
        );

        String installPath = JsonUtils.extractString(
            body,
            "install_path"
        );

        long serverId = JsonUtils.extractLong(
            body,
            "server_id"
        );

        HttpRequest tokenRequest = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl
                + "/api/agents/migrations/"
                + migrationId
                + "/transfer-token"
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

        HttpResponse<String> tokenResponse =
            client.send(
                tokenRequest,
                HttpResponse.BodyHandlers.ofString()
            );

        if (tokenResponse.statusCode() != 200) {
            throw new IOException(
                "Transfer token request failed: HTTP "
                + tokenResponse.statusCode()
            );
        }

        String transferToken = JsonUtils.extractString(
            tokenResponse.body(),
            "transfer_token"
        );

        HttpRequest downloadRequest = HttpRequest.newBuilder()
            .uri(URI.create(
                sourceUrl
                + "/migrations/"
                + migrationId
                + "/archive"
            ))
            .timeout(Duration.ofMinutes(10))
            .header(
                "Authorization",
                "Bearer " + transferToken
            )
            .GET()
            .build();

        HttpResponse<InputStream> downloadResponse =
            client.send(
                downloadRequest,
                HttpResponse.BodyHandlers.ofInputStream()
            );

        if (downloadResponse.statusCode() != 200) {
            try (InputStream ignored = downloadResponse.body()) {

            }

            throw new IOException(
                "Archive download failed: HTTP "
                + downloadResponse.statusCode()
            );
        }

        Files.createDirectories(downloadRoot);

        Path tempFile = downloadRoot.resolve(
            "migration-" + migrationId + ".zip.part"
        );

        Path finalFile = downloadRoot.resolve(
            "migration-" + migrationId + ".zip"
        );

        try {

            try (
                InputStream input = downloadResponse.body();
                OutputStream output = Files.newOutputStream(
                    tempFile
                )
            ) {
                input.transferTo(output);
            }

            long actualSize = Files.size(tempFile);

            if (actualSize != expectedSize) {
                throw new IOException(
                    "Archive size mismatch"
                );
            }

            MessageDigest digest =
                MessageDigest.getInstance("SHA-256");

            try (InputStream input =
                    Files.newInputStream(tempFile)) {

                byte[] buffer = new byte[8192];

                int read;

                while ((read = input.read(buffer)) != -1) {
                    digest.update(buffer, 0, read);
                }
            }

            String actualSha256 =
                HexFormat.of().formatHex(
                    digest.digest()
                );

            if (!actualSha256.equalsIgnoreCase(
                    expectedSha256
            )) {
                throw new IOException(
                    "Archive SHA-256 mismatch"
                );
            }

            Files.move(
                tempFile,
                finalFile,
                StandardCopyOption.REPLACE_EXISTING
            );

            String payload = """
                {
                    "archive_size": %d,
                    "archive_sha256": "%s"
                }
                """.formatted(
                    actualSize,
                    actualSha256
                );

            HttpRequest downloadedRequest = HttpRequest.newBuilder()
                .uri(URI.create(
                    apiUrl
                    + "/api/agents/migrations/"
                    + migrationId
                    + "/downloaded"
                ))
                .timeout(Duration.ofSeconds(30))
                .header(
                    "Content-Type",
                    "application/json"
                )
                .header(
                    "Authorization",
                    "Bearer " + agentInfo.getToken()
                )
                .POST(
                    HttpRequest.BodyPublishers.ofString(
                        payload
                    )
                )
                .build();

            HttpResponse<String> downloadedResponse =
                client.send(
                    downloadedRequest,
                    HttpResponse.BodyHandlers.ofString()
                );

            if (downloadedResponse.statusCode() != 200) {

                throw new IOException(
                    "Failed confirming migration download: HTTP "
                    + downloadedResponse.statusCode()
                );
            }

            Path stagingDirectory =
                extractionService.extract(
                    migrationId,
                    finalFile
                );

            System.out.println(
                "Migration archive extracted to "
                + stagingDirectory
            );

            HttpRequest extractedRequest = HttpRequest.newBuilder()
                .uri(URI.create(
                    apiUrl
                    + "/api/agents/migrations/"
                    + migrationId
                    + "/extracted"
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

            HttpResponse<String> extractedResponse =
                client.send(
                    extractedRequest,
                    HttpResponse.BodyHandlers.ofString()
                );

            if (extractedResponse.statusCode() != 200) {

                throw new IOException(
                    "Failed confirming migration extraction: HTTP "
                    + extractedResponse.statusCode()
                );
            }

            Path destination =
                promotionService.promote(
                    stagingDirectory,
                    installPath
                );

            System.out.println(
                "Migration files promoted to "
                + destination
            );

            HttpRequest promotedRequest = HttpRequest.newBuilder()
                .uri(URI.create(
                    apiUrl
                    + "/api/agents/migrations/"
                    + migrationId
                    + "/promoted"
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

            HttpResponse<String> promotedResponse =
                client.send(
                    promotedRequest,
                    HttpResponse.BodyHandlers.ofString()
                );

            if (promotedResponse.statusCode() != 200) {

                throw new IOException(
                    "Failed confirming migration promotion: HTTP "
                    + promotedResponse.statusCode()
                );
            }

            System.out.println(
                "Migration #"
                + migrationId
                + " promoted successfully"
            );

            System.out.println(
                "Migration #"
                + migrationId
                + " extracted and verified"
            );

            System.out.println(
                "Migration #"
                + migrationId
                + " archive downloaded and verified"
            );

            System.out.println(
                "Migration archive downloaded: "
                + finalFile
            );

            return true;

        } catch (Exception exception) {

            Files.deleteIfExists(tempFile);

            throw exception;
        }
    }
}