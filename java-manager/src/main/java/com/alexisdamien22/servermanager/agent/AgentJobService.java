package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

import java.util.Optional;

public class AgentJobService {

    private final String apiUrl;

    private final AgentInfo agentInfo;

    private final HttpClient client;

    public AgentJobService(
        String apiUrl,
        AgentInfo agentInfo) {

        this.apiUrl = apiUrl;
        this.agentInfo = agentInfo;

        this.client =
            HttpClient
                .newHttpClient();
    }

    public Optional<JobInfo> claimJob()
            throws IOException,
                InterruptedException {

        HttpRequest request =
            HttpRequest
                .newBuilder()
                .uri(
                    URI.create(
                        apiUrl
                        + "/api/agents/jobs/claim"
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
                "Job claim failed: "
                + response.statusCode()
            );
        }

        String body =
            response.body();

        if (
            JsonUtils.containsNull(
                body,
                "job"
            )
        ) {

            return Optional.empty();
        }

        long id =
            JsonUtils.extractLong(
                body,
                "id"
            );

        Long hostId =
            JsonUtils.extractNullableLong(
                body,
                "host_id"
            );

        Long serverId =
            JsonUtils.extractNullableLong(
                body,
                "server_id"
            );
		
		Long profileId =
			JsonUtils.extractNullableLong(
					body,
					"profile_id"
			);

        String status =
            JsonUtils.extractString(
            	body,
                "status"
            );

        String installationType =
            JsonUtils.extractString(
                body,
                "installation_type"
            );

		String configuration =
			JsonUtils.extractJson(
				body,
				"configuration"
			);

        JobInfo job =
            new JobInfo(
                id,
                hostId,
                serverId,
				profileId,
                installationType,
                status,
				configuration
            );
        
        System.out.println(
            "Claimed job #"
            + job.getId()
            + " for server #"
            + job.getServerId()
        );

        return Optional.of(
            job
        );
    }

    public void startJob(
        long jobId)
        throws IOException,
            InterruptedException {

        HttpRequest request =
        HttpRequest
            .newBuilder()
            .uri(
                URI.create(
                    apiUrl
                        + "/api/jobs/"
                        + jobId
                        + "/start"
                        )
                    )
                    .header(
                        "Authorization",
                        "Bearer " + agentInfo.getToken()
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
                "Failed to start job "
                + jobId
            );
        }
    }

	public void completeJob(
        long jobId)
        throws IOException,
            InterruptedException {

		HttpRequest request =
			HttpRequest
				.newBuilder()
				.uri(
					URI.create(
						apiUrl
						+ "/api/jobs/"
						+ jobId
						+ "/complete"
					)
				)
                .header(
                    "Authorization",
                    "Bearer " + agentInfo.getToken()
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
				"Failed to complete job "
				+ jobId
			);
		}
	}

	public void failJob(
        long jobId,
        String error)
        throws IOException,
            InterruptedException {

		String payload =
            """
            {
                "error":"%s"
            }
            """
            .formatted(
                JsonUtils.escapeString(
                    error != null
                        ? error
                        : "Unknown error"
                )
            );

		HttpRequest request =
			HttpRequest
				.newBuilder()
				.uri(
					URI.create(
						apiUrl
						+ "/api/jobs/"
						+ jobId
						+ "/fail"
					)
				)
				.header(
                    "Authorization",
                    "Bearer " + agentInfo.getToken()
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
				"Failed to fail job "
				+ jobId
			);
		}
	}
}