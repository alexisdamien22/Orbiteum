package com.alexisdamien22.servermanager.profile;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.io.IOException;

import java.net.URI;

import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;

public class ProfileService {

    private final String apiUrl;

    private final HttpClient client;

    public ProfileService(
            String apiUrl) {

        this.apiUrl = apiUrl;

        this.client =
            HttpClient
                .newHttpClient();
    }

    public ProfileInfo getProfile(
        long profileId)
        throws IOException,
           InterruptedException {

        HttpRequest request =
            HttpRequest
                .newBuilder()
    	        .uri(
                    URI.create(
                        apiUrl
                        + "/api/profiles/"
                        + profileId
                    )
                )
                .GET()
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
                "Failed to load profile "
                + profileId
            );
        }

        String body =
            response.body();

        long id =
            JsonUtils.extractLong(
                body,
                "id"
            );

        String name =
            JsonUtils.extractString(
                body,
                "name"
            );

        String softwareSlug =
            JsonUtils.extractString(
                body,
                "software_slug"
            );

		String configuration =
			JsonUtils.extractJson(
				body,
				"configuration"
			);
		
		System.out.println(
			"CONFIG PARSED: "
			+ configuration
		);

		String installerSlug = 
			JsonUtils.extractString(
                body,
                "installer_slug"
            );
		
		String metadata = 
			JsonUtils.extractJson(
                body,
                "metadata"
            );
		
		String configurationSchema = 
			JsonUtils.extractJson(
                body,
                "configuration_schema"
            );
		
		System.out.println(
			"PROFILE RESPONSE: "
			+ body
		);

		System.out.println(
			"PROFILE CONFIGURATION: "
			+ configuration
		);

        return new ProfileInfo(
                id,
                name,
                softwareSlug,
                configuration,
				installerSlug,
				metadata,
				configurationSchema
        );
    }
}