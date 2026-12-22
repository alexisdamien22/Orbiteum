package com.alexisdamien22.servermanager.http;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpHandler;

import java.io.IOException;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;

public class StartApplicationHandler
        implements HttpHandler {

    private final ApplicationManager applicationManager;

    public StartApplicationHandler(
            ApplicationManager applicationManager) {

        this.applicationManager = applicationManager;
    }

    @Override
    public void handle(HttpExchange exchange)
            throws IOException {

        HttpUtils.addCorsHeaders(exchange);

        if (!exchange.getRequestMethod()
                .equalsIgnoreCase("POST")) {

            exchange.sendResponseHeaders(405, -1);
            return;
        }

        String query =
            exchange.getRequestURI().getQuery();

        if (
            query == null
            || !query.startsWith("id=")
            || query.length() <= 3
        ) {

            sendJson(
                exchange,
                400,
                "{\"error\":\"Missing application ID\"}"
            );

            return;
        }

        String id = query.substring(3);

        try {

            applicationManager.startApplication(id);

            sendJson(
                exchange,
                200,
                "{\"status\":\"started\"}"
            );

        } catch (IllegalArgumentException exception) {

            sendJson(
                exchange,
                404,
                "{\"error\":\"Unknown application\"}"
            );

        } catch (Exception exception) {

            exception.printStackTrace();

            sendJson(
                exchange,
                500,
                "{\"status\":\"error\","
                + "\"message\":\"Failed to start application\"}"
            );
        }
    }

    private void sendJson(
            HttpExchange exchange,
            int statusCode,
            String response)
            throws IOException {

        byte[] bytes = response.getBytes(
            StandardCharsets.UTF_8
        );

        exchange.getResponseHeaders().set(
            "Content-Type",
            "application/json; charset=UTF-8"
        );

        exchange.sendResponseHeaders(
            statusCode,
            bytes.length
        );

        try (OutputStream os =
                exchange.getResponseBody()) {

            os.write(bytes);
        }
    }
}