package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.HttpURLConnection;
import java.net.URL;

import java.nio.charset.StandardCharsets;

import java.util.Optional;

public class AgentJobService {

    private final String apiUrl;

    private final AgentInfo agentInfo;

    public AgentJobService(
            String apiUrl,
            AgentInfo agentInfo) {

        this.apiUrl = apiUrl;
        this.agentInfo = agentInfo;
    }

    public Optional<JobInfo> claimJob()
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

        int responseCode =
                connection.getResponseCode();

        if (responseCode != 200) {

            throw new IOException(
                    "Job claim failed: "
                    + responseCode
            );
        }

        String response =
                new String(
                        connection
                                .getInputStream()
                                .readAllBytes(),
                        StandardCharsets.UTF_8
                );

        if (
                JsonUtils.containsNull(
                        response,
                        "job"
                )
        ) {

            return Optional.empty();
        }

        long id =
                JsonUtils.extractLong(
                        response,
                        "id"
                );

        String status =
                JsonUtils.extractString(
                        response,
                        "status"
                );

        String installationType =
                JsonUtils.extractString(
                        response,
                        "installation_type"
                );

        JobInfo job =
                new JobInfo(
                        id,
                        null,
                        null,
                        installationType,
                        status
                );

        return Optional.of(
                job
        );
    }
}