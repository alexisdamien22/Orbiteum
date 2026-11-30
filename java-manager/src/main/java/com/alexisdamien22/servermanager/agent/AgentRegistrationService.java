package com.alexisdamien22.servermanager.agent;

import java.io.IOException;

import java.net.HttpURLConnection;
import java.net.URL;

import java.nio.charset.StandardCharsets;

import com.alexisdamien22.servermanager.util.JsonUtils;

public class AgentRegistrationService implements AgentClient {

    private final String apiUrl;

    private final String agentName;

    public AgentRegistrationService(
            String apiUrl,
            String agentName) {

        this.apiUrl = apiUrl;
        this.agentName = agentName;
    }

    public AgentInfo register()
            throws IOException {

        URL url =
                new URL(
                        apiUrl
                        + "/api/agents/register"
                );

        HttpURLConnection connection =
                (HttpURLConnection)
                        url.openConnection();

        connection.setRequestMethod(
                "POST"
        );

        connection.setDoOutput(
                true
        );

        connection.setRequestProperty(
                "Content-Type",
                "application/json"
        );

        String payload =
                """
                {
                    "name":"%s",
                    "version":"0.3.0"
                }
                """
                .formatted(
                        agentName
                );

        connection
                .getOutputStream()
                .write(
                        payload.getBytes(
                                StandardCharsets.UTF_8
                        )
                );

        if (connection.getResponseCode()
                != 200) {

            throw new IOException(
                    "Registration failed: "
                    + connection.getResponseCode()
            );
        }

        String response =
                new String(
                        connection
                                .getInputStream()
                                .readAllBytes(),
                        StandardCharsets.UTF_8
                );

        long agentId =
                JsonUtils.extractLong(
                        response,
                        "agentId"
                );

        String token =
                JsonUtils.extractString(
                        response,
                        "token"
                );

        return new AgentInfo(
                agentId,
                token
        );
    }

    public void heartbeat(
        AgentInfo agentInfo)
        throws IOException {

        URL url =
            new URL(
                apiUrl
                + "/api/agents/heartbeat"
            );

        HttpURLConnection connection =
            (HttpURLConnection)
                url.openConnection();

        connection.setRequestMethod(
            "POST"
        );

        connection.setDoOutput(
            true
        );

        connection.setRequestProperty(
            "Authorization",
            "Bearer "
            + agentInfo.getToken()
        );

        int responseCode =
            connection.getResponseCode();

        if (responseCode != 200) {

            throw new IOException(
                "Heartbeat failed: "
                + responseCode
            );
        }

        connection
            .getInputStream()
            .close();
    }
}