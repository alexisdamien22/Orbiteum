package com.alexisdamien22.servermanager.installer.minecraft.paper;

import java.io.IOException;

import java.net.URI;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.util.ArrayList;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Set;
import java.util.regex.Matcher;
import java.util.regex.Pattern;

public class PaperApiClient {

    private static final String API_URL =
            "https://fill.papermc.io/v3";

    private final HttpClient client;

    public PaperApiClient() {

        this.client =
                HttpClient.newHttpClient();
    }

    private String get(
        String endpoint)
        throws IOException,
               InterruptedException {

        HttpRequest request =
            HttpRequest.newBuilder()
                .uri(
                    URI.create(
                        API_URL
                        + endpoint
                    )
                )
            	.header(
                    "User-Agent",
                    "ServerManager/0.6.1"
                )
                .GET()
                .build();

        HttpResponse<String> response =
            client.send(
                request,
                HttpResponse.BodyHandlers.ofString()
            );

        if (response.statusCode() != 200) {

            throw new IOException(
                "Paper API request failed: "
                + response.statusCode()
            );
        }

        return response.body();
	}

	public List<PaperVersion> getVersions()
        throws IOException,
            InterruptedException {

		String body =
			get(
				"/projects/paper"
			);

		Set<String> uniqueVersions =
        	new LinkedHashSet<>();

		Pattern pattern =
			Pattern.compile(
				"\"([0-9]+\\.[0-9]+(?:\\.[0-9]+)?)\""
			);

		Matcher matcher =
			pattern.matcher(
				body
			);

		while (matcher.find()) {

			uniqueVersions.add(
				matcher.group(1)
			);
		}

		List<PaperVersion> versions =
			new ArrayList<>();

		for (
			String version
			: uniqueVersions
		) {

			versions.add(
				new PaperVersion(
					version
				)
			);
		}

		return versions;
	}

	public List<PaperBuild> getBuilds(
        String version)
        throws IOException,
            InterruptedException {

		String body =
			get(
				"/projects/paper/versions/"
				+ version
				+ "/builds?channel=STABLE"
			);

		List<PaperBuild> builds =
			new ArrayList<>();

		Pattern buildPattern =
			Pattern.compile(
				"\"id\"\\s*:\\s*(\\d+).*?\"url\"\\s*:\\s*\"([^\"]+)\"",
				Pattern.DOTALL
			);

		Matcher matcher =
			buildPattern.matcher(
				body
			);

		while (matcher.find()) {

			builds.add(
				new PaperBuild(
					version,
					Integer.parseInt(
						matcher.group(1)
					),
					matcher.group(2)
						.replace("\\/", "/")
				)
			);
		}

		return builds;
	}

	public PaperBuild resolveLatestBuild(
        String version)
        throws IOException,
            InterruptedException {

		List<PaperBuild> builds =
			getBuilds(
				version
			);

		if (builds.isEmpty()) {

			throw new IllegalArgumentException(
				"No builds found for "
				+ version
			);
		}

		return builds.get(0);
	}

	public PaperBuild resolveBuild(
        String version,
        String requestedBuild)
        throws IOException,
            InterruptedException {

		if (
			requestedBuild.equalsIgnoreCase(
				"latest"
			)
		) {

			return resolveLatestBuild(
				version
			);
		}

		int buildNumber =
			Integer.parseInt(
				requestedBuild
			);

		for (
			PaperBuild build
			: getBuilds(version)
		) {

			if (
				build.getBuild()
				== buildNumber
			) {

				return build;
			}
		}

		throw new IllegalArgumentException(
			"Paper build not found: "
			+ requestedBuild
		);
	}
}