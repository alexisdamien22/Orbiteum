package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;
import java.net.URI;
import java.nio.file.Path;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

public class AgentRegistrationService
        implements AgentClient {

    private final String apiUrl;
    private final String agentName;
    private final long hostId;

    private final HttpClient client;
    private final AgentIdentityStore identityStore;

    public AgentRegistrationService(
            String apiUrl,
            String agentName,
            long hostId) {

        if (hostId <= 0) {
            throw new IllegalArgumentException(
                "hostId must be positive"
            );
        }

        this.apiUrl =
            apiUrl.replaceAll("/+$", "");

        this.agentName = agentName;
        this.hostId = hostId;

        this.client =
            HttpClient.newHttpClient();

        String identityFile =
			System.getenv().getOrDefault(
				"AGENT_IDENTITY_FILE",
				"data/agent-identity.properties"
			);

		this.identityStore =
			new AgentIdentityStore(
				Path.of(identityFile)
			);
    }

    public AgentInfo loadOrRegister()
            throws IOException,
                   InterruptedException {

        if (identityStore.exists()) {

            AgentInfo saved =
                identityStore.load();

            heartbeat(saved);

            System.out.println(
                "Authenticated existing agent #"
                + saved.getAgentId()
            );

            return saved;
        }

        AgentInfo registered =
            register();

        identityStore.save(
            registered
        );

        System.out.println(
            "Registered new agent #"
            + registered.getAgentId()
        );

        return registered;
    }

    public AgentInfo register()
            throws IOException,
                   InterruptedException {

        String enrollmentToken =
            System.getenv()
                .getOrDefault(
					"AGENT_ENROLLMENT_TOKEN",
					"test"
				);

        if (
            enrollmentToken == null
            || enrollmentToken.isBlank()
        ) {
            throw new IOException(
                "AGENT_ENROLLMENT_TOKEN is not configured"
            );
        }

        String payload =
            """
            {
                "name": "%s",
                "version": "0.8.0",
                "host_id": %d
            }
            """
            .formatted(
                JsonUtils.escapeString(agentName),
                hostId
            );

        HttpRequest request =
            HttpRequest.newBuilder()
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
                .header(
                    "X-Agent-Enrollment",
                    enrollmentToken
                )
                .POST(
                    HttpRequest.BodyPublishers
                        .ofString(payload)
                )
                .build();

        HttpResponse<String> response =
            client.send(
                request,
                HttpResponse.BodyHandlers
                    .ofString()
            );

        if (response.statusCode() != 200) {

            throw new IOException(
				"Registration failed for host "
				+ hostId
				+ ": HTTP "
				+ response.statusCode()
				+ " - "
				+ response.body()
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

        if (
            agentId <= 0
            || token == null
            || token.isBlank()
        ) {
            throw new IOException(
                "Invalid registration response"
            );
        }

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
            HttpRequest.newBuilder()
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
                    HttpRequest.BodyPublishers
                        .noBody()
                )
                .build();

        HttpResponse<String> response =
            client.send(
                request,
                HttpResponse.BodyHandlers
                    .ofString()
            );

        if (response.statusCode() != 200) {

            throw new IOException(
                "Heartbeat failed: HTTP "
                + response.statusCode()
            );
        }
    }
}