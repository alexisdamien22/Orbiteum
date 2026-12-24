package com.alexisdamien22.servermanager.application;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.config.ApplicationConfig;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.nio.file.Path;

import java.time.Duration;

import java.util.List;

public class ApplicationRestorationService {

    private final String apiUrl;

    private final AgentInfo agentInfo;

    private final ApplicationManager applicationManager;

    private final HttpClient client;

    public ApplicationRestorationService(
            String apiUrl,
            AgentInfo agentInfo,
            ApplicationManager applicationManager) {

        this.apiUrl = apiUrl.replaceAll("/+$", "");

        this.agentInfo = agentInfo;

        this.applicationManager = applicationManager;

        this.client = HttpClient.newHttpClient();
    }

public int restore()
        throws IOException, InterruptedException {

    return restore(true);
}

public int restore(boolean allowAutoStart)
        throws IOException, InterruptedException {

        // ====================================================
        // 1. REQUEST APPLICATIONS FROM PHP API
        // ====================================================

        HttpRequest request = HttpRequest.newBuilder()
            .uri(
                URI.create(
                    apiUrl + "/api/agents/servers"
                )
            )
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
                "Application restoration failed: HTTP "
                + response.statusCode()
            );
        }

        // ====================================================
        // 2. PARSE SERVER ARRAY
        // ====================================================

        String serversJson;

        List<String> serverObjects;

        try {

            serversJson = JsonUtils.extractArray(
                response.body(),
                "servers"
            );

            serverObjects = JsonUtils.splitJsonObjects(
                serversJson
            );

        } catch (IllegalArgumentException exception) {

            throw new IOException(
                "Invalid application restoration response",
                exception
            );
        }

        // ====================================================
        // 3. RESTORE APPLICATIONS
        // ====================================================

        int restored = 0;

        for (String serverJson : serverObjects) {

            try {

                long serverId = JsonUtils.extractLong(
                    serverJson,
                    "id"
                );

                if (serverId <= 0) {
                    throw new IllegalArgumentException(
                        "Invalid server ID"
                    );
                }

                String name = JsonUtils.extractString(
                    serverJson,
                    "name"
                );

                String type = JsonUtils.extractString(
                    serverJson,
                    "server_type"
                );

                String installPath = JsonUtils.extractString(
                    serverJson,
                    "install_path"
                );

                String argsJson = JsonUtils.extractArray(
                    serverJson,
                    "startup_args"
                );

                List<String> startupCommand =
                    JsonUtils.parseStringArray(
                        argsJson
                    );

                if (startupCommand.isEmpty()) {
                    throw new IllegalArgumentException(
                        "Empty startup command"
                    );
                }

                boolean autoStart = Boolean.parseBoolean(
                    JsonUtils.extractBoolean(
                        serverJson,
                        "autostart"
                    )
                );

                // ============================================
                // 4. RECONSTRUCT APPLICATION CONFIG
                // ============================================

                ApplicationConfig config =
                    new ApplicationConfig();

                config.setId(
                    "server-" + serverId
                );

                config.setName(name);

                config.setType(type);

                Path installationRoot = Path.of(
                    System.getenv().getOrDefault(
                        "INSTALLATION_ROOT",
                        "."
                    )
                ).toAbsolutePath().normalize();

                Path workingDirectory = installationRoot
                    .resolve(installPath)
                    .normalize();

                if (!workingDirectory.startsWith(installationRoot)) {
                    throw new IOException(
                        "Installation path escapes manager root"
                    );
                }

                config.setWorkingDirectory(
                    workingDirectory.toString()
                );

                config.setStartupCommand(
                    startupCommand
                );

                config.setAutoStart(
                    autoStart
                );

                // ============================================
                // 5. REGISTER APPLICATION
                // ============================================

                applicationManager.registerApplication(
                    config
                );

                restored++;

                System.out.println(
                    "Restored application "
                    + config.getId()
                );

                // ============================================
                // 6. AUTOSTART IF ENABLED
                // ============================================

                if (allowAutoStart && config.isAutoStart()) {

                    try {

                        applicationManager.startApplication(
                            config.getId()
                        );

                        System.out.println(
                            "Autostarted application "
                            + config.getId()
                        );

                    } catch (Exception exception) {

                        System.err.println(
                            "Failed autostarting "
                            + config.getId()
                            + ": "
                            + exception.getMessage()
                        );
                    }
                }

            } catch (IllegalArgumentException exception) {

                System.err.println(
                    "Skipping invalid restored application: "
                    + exception.getMessage()
                );
            }
        }

        return restored;
    }

    public boolean restoreApplication(
        long serverId)
        throws IOException, InterruptedException {

        if (serverId <= 0) {
            throw new IllegalArgumentException(
                "Invalid server ID"
            );
        }

        restore(false);

        return applicationManager.getConfiguredApplication(
            "server-" + serverId
        ) != null;
    }
}