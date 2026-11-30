package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

public class AgentRegistrationService
        implements AgentClient {

    private final String apiUrl;

    private final String agentName;

    private final HttpClient client;

    public AgentRegistrationService(
            String apiUrl,
            String agentName) {

        this.apiUrl = apiUrl;
        this.agentName = agentName;

        this.client =
                HttpClient
                        .newHttpClient();
    }

    public AgentInfo register()
            throws IOException,
                   InterruptedException {

        String payload =
                """
                {
                    "name":"%s",
                    "version":"0.4.0"
                }
                """
                .formatted(
                        agentName
                );

        HttpRequest request =
                HttpRequest
                        .newBuilder()
                        .uri(
                                URI.create(
                                        apiUrl
                                        + "/api/agents/register"
                                )
                        )
                        .header(
                                "Content-Type",
                                "application/json"
                        )
                        .POST(
                                HttpRequest
                                        .BodyPublishers
                                        .ofString(
                                                payload
                                        )
                        )
                        .build();

        HttpResponse<String> response =
                client.send(
                        request,
                        HttpResponse
                                .BodyHandlers
                                .ofString()
                );

        if (
                response.statusCode()
                != 200
        ) {

            throw new IOException(
                    "Registration failed: "
                    + response.statusCode()
            );
        }

        String body =
                response.body();

        long agentId =
                JsonUtils.extractLong(
                        body,
                        "agentId"
                );

        String token =
                JsonUtils.extractString(
                        body,
                        "token"
                );

        return new AgentInfo(
                agentId,
                token
        );
    }

    @Override
    public void heartbeat(
            AgentInfo agentInfo)
            throws IOException,
                   InterruptedException {

        HttpRequest request =
                HttpRequest
                        .newBuilder()
                        .uri(
                                URI.create(
                                        apiUrl
                                        + "/api/agents/heartbeat"
                                )
                        )
                        .header(
                                "Authorization",
                                "Bearer "
                                + agentInfo.getToken()
                        )
                        .POST(
                                HttpRequest
                                        .BodyPublishers
                                        .noBody()
                        )
                        .build();

        HttpResponse<String> response =
                client.send(
                        request,
                        HttpResponse
                                .BodyHandlers
                                .ofString()
                );

        if (
                response.statusCode()
                != 200
        ) {

            throw new IOException(
                    "Heartbeat failed: "
                    + response.statusCode()
            );
        }
    }
}