package com.alexisdamien22.servermanager.http;

import com.alexisdamien22.servermanager.catalog.CatalogService;
import com.alexisdamien22.servermanager.catalog.ReleaseBuild;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpHandler;

import java.io.IOException;

import java.nio.charset.StandardCharsets;

import java.util.List;

public class CatalogHandler
    implements HttpHandler {

    private final CatalogService catalogService;

    public CatalogHandler() {

        this.catalogService =
            new CatalogService();
    }

    @Override
    public void handle(
        HttpExchange exchange)
        throws IOException {
        
        HttpUtils.addCorsHeaders(
            exchange
        );

        try {

            String path =
                exchange
                    .getRequestURI()
                    .getPath();

            String[] parts =
                path.split("/");

            String response;

            if (
                parts.length == 4
                && "versions".equals(parts[3])
            ) {

                String software =
                    parts[2];

                response =
                    serializeVersions(
                        catalogService
                            .getVersions(
                                software
                            )
                    );
            } else if (
                parts.length == 5
                && "builds".equals(parts[4])
            ) {

                String software =
                    parts[2];

                String version =
                    parts[3];

                response =
                    serializeBuilds(
                    catalogService
                        .getBuilds(
                            software,
                            version
                        )
                    );
            } else {

                exchange.sendResponseHeaders(
                    404,
                    -1
                );

                exchange.close();

                return;
            }

            byte[] body =
                response.getBytes(
                    StandardCharsets.UTF_8
                );

            exchange.getResponseHeaders()
                .add(
                    "Content-Type",
                    "application/json"
                );

            exchange.sendResponseHeaders(
                200,
                body.length
            );

            exchange.getResponseBody()
                .write(body);

            exchange.close();

        } catch (Exception exception) {

            exception.printStackTrace();

            exchange.sendResponseHeaders(
                500,
                -1
            );

            exchange.close();
        }
    }

    private String serializeVersions(
        List<String> versions) {

        StringBuilder json =
            new StringBuilder();

        json.append("[");

        for (
            int i = 0;
            i < versions.size();
            i++
        ) {

            if (i > 0) {

                json.append(",");
            }

            json.append("\"")
                .append(
                    versions.get(i)
                )
                .append("\"");
        }

        json.append("]");

        return json.toString();
    }

    private String serializeBuilds(
        List<ReleaseBuild> builds) {

        StringBuilder json =
            new StringBuilder();

        json.append("[");

        for (
            int i = 0;
            i < builds.size();
            i++
        ) {

            ReleaseBuild build =
                builds.get(i);

            if (i > 0) {

                json.append(",");
            }

            json.append("{");
            json.append("\"version\":\"")
                .append(
                    build.getVersion()
                )
                .append("\",");

            json.append("\"build\":\"")
                .append(
                    build.getBuild()
                )
                .append("\",");

            json.append("\"downloadUrl\":\"")
                .append(
                    build.getDownloadUrl()
                )
                .append("\"");

            json.append("}");
        }

        json.append("]");

        return json.toString();
    }
}