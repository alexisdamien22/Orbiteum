package com.alexisdamien22.servermanager.agent;

import java.io.IOException;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

public class AgentJobService {

    private final String apiUrl;

    private final AgentInfo agentInfo;

    public AgentJobService(
            String apiUrl,
            AgentInfo agentInfo) {

        this.apiUrl = apiUrl;
        this.agentInfo = agentInfo;
    }

    public String claimJob()
            throws IOException {

        URL url =
                new URL(
                        apiUrl
                        + "/api/agents/jobs/claim"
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

        if (connection.getResponseCode()
                != 200) {

            throw new IOException(
                    "Job claim failed: "
                    + connection.getResponseCode()
            );
        }

        return new String(
                connection
                        .getInputStream()
                        .readAllBytes(),
                StandardCharsets.UTF_8
        );
    }
}