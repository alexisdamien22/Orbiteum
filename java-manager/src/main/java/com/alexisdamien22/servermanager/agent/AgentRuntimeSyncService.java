package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Files;
import java.nio.file.Path;

import java.time.Duration;

import java.util.ArrayList;
import java.util.List;

public class AgentRuntimeSyncService {

    private final String apiUrl;
    private final AgentInfo agentInfo;
    private final Path managerRoot;

    private final HttpClient client;

    public AgentRuntimeSyncService(
            String apiUrl,
            AgentInfo agentInfo,
            Path managerRoot) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");
        this.agentInfo = agentInfo;

        this.managerRoot =
            managerRoot.toAbsolutePath().normalize();

        this.client = HttpClient.newHttpClient();
    }

    public void synchronize()
            throws IOException, InterruptedException {

        Path runtimesDirectory =
            managerRoot.resolve("runtimes");

        List<String> runtimes = new ArrayList<>();

        if (Files.isDirectory(runtimesDirectory)) {

            try (var directories =
                    Files.list(runtimesDirectory)) {

                for (Path directory :
                        directories.toList()) {

                    if (!Files.isDirectory(directory)) {
                        continue;
                    }

                    String name =
                        directory.getFileName().toString();

                    if (!name.startsWith("java-")) {
                        continue;
                    }

                    String version =
                        name.substring("java-".length());

                    if (version.isBlank()) {
                        continue;
                    }

                    String executableName =
                        System.getProperty("os.name")
                            .toLowerCase()
                            .contains("win")
                            ? "java.exe"
                            : "java";

                    Path executable =
                        directory.resolve("bin")
                            .resolve(executableName);

                    if (!Files.isRegularFile(executable)) {
                        continue;
                    }

                    String relativePath =
                        managerRoot.relativize(executable)
                            .toString()
                            .replace('\\', '/');

                    runtimes.add(
                        """
                        {
                            "runtime_type": "java",
                            "runtime_version": "%s",
                            "executable_path": "%s",
                            "managed": true
                        }
                        """.formatted(
                            JsonUtils.escapeString(version),
                            JsonUtils.escapeString(relativePath)
                        )
                    );
                }
            }
        }

        String payload =
            "{\"runtimes\":["
            + String.join(",", runtimes)
            + "]}";

        HttpRequest request = HttpRequest.newBuilder()
            .uri(URI.create(
                apiUrl + "/api/agents/runtimes"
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
                "Runtime synchronization failed: HTTP "
                + response.statusCode()
            );
        }

        System.out.println(
            "Synchronized "
            + runtimes.size()
            + " managed Java runtimes"
        );
    }
}