package com.alexisdamien22.servermanager.http;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpHandler;

import java.io.IOException;
import java.io.OutputStream;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Files;
import java.nio.file.Path;

import java.time.Duration;

public class MigrationArchiveHandler implements HttpHandler {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final Path archiveRoot;
    private final HttpClient client;

    public MigrationArchiveHandler(
            String apiUrl,
            AgentInfo agentInfo,
            Path archiveRoot) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;

        this.archiveRoot =
            archiveRoot.toAbsolutePath().normalize();

        this.client = HttpClient.newHttpClient();
    }

    @Override
    public void handle(HttpExchange exchange)
            throws IOException {

        if (!exchange.getRequestMethod()
                .equalsIgnoreCase("GET")) {

            exchange.sendResponseHeaders(405, -1);
            return;
        }


        String path = exchange.getRequestURI().getPath();

        String[] parts = path.split("/");

        if (
            parts.length != 4
            || !parts[1].equals("migrations")
            || !parts[3].equals("archive")
        ) {

            exchange.sendResponseHeaders(404, -1);
            return;
        }

        long migrationId;

        try {
            migrationId = Long.parseLong(parts[2]);

            if (migrationId <= 0) {
                throw new NumberFormatException();
            }

        } catch (NumberFormatException exception) {

            exchange.sendResponseHeaders(400, -1);
            return;
        }

        String authorization =
            exchange.getRequestHeaders()
                .getFirst("Authorization");

        if (
            authorization == null
            || !authorization.startsWith("Bearer ")
        ) {

            exchange.sendResponseHeaders(401, -1);
            return;
        }

        String transferToken =
            authorization.substring(7);

        String payload = """
            {
                "transfer_token": "%s"
            }
            """.formatted(transferToken);

        HttpRequest validationRequest =
            HttpRequest.newBuilder()
                .uri(URI.create(
                    apiUrl
                    + "/api/agents/migrations/"
                    + migrationId
                    + "/validate-transfer-token"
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
                .POST(
                    HttpRequest.BodyPublishers.ofString(payload)
                )
                .build();

        try {

            HttpResponse<String> validationResponse =
                client.send(
                    validationRequest,
                    HttpResponse.BodyHandlers.ofString()
                );

            if (validationResponse.statusCode() != 200) {

                exchange.sendResponseHeaders(403, -1);
                return;
            }

        } catch (InterruptedException exception) {

            Thread.currentThread().interrupt();

            exchange.sendResponseHeaders(503, -1);
            return;

        } catch (Exception exception) {

            exchange.sendResponseHeaders(503, -1);
            return;
        }

        Path archivePath = archiveRoot.resolve(
            "migration-" + migrationId + ".zip"
        ).normalize();

        if (!archivePath.startsWith(archiveRoot)) {

            exchange.sendResponseHeaders(403, -1);
            return;
        }

        if (!Files.isRegularFile(archivePath)) {

            exchange.sendResponseHeaders(404, -1);
            return;
        }

        long archiveSize = Files.size(archivePath);

        exchange.getResponseHeaders().set(
            "Content-Type",
            "application/zip"
        );

        exchange.getResponseHeaders().set(
            "Content-Length",
            Long.toString(archiveSize)
        );

        exchange.sendResponseHeaders(200, archiveSize);

        try (OutputStream output =
                exchange.getResponseBody()) {

            Files.copy(archivePath, output);
        }
    }
}