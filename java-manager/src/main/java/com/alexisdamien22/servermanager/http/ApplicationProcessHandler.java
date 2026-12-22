package com.alexisdamien22.servermanager.http;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.application.ManagedApplication;

import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpHandler;

import java.io.IOException;
import java.io.OutputStream;
import java.nio.charset.StandardCharsets;

public class ApplicationProcessHandler implements HttpHandler {

    private final ApplicationManager applicationManager;

    public ApplicationProcessHandler(
            ApplicationManager applicationManager) {

        this.applicationManager = applicationManager;
    }

    @Override
    public void handle(HttpExchange exchange)
            throws IOException {

        HttpUtils.addCorsHeaders(exchange);

        if (!exchange.getRequestMethod()
                .equalsIgnoreCase("GET")) {

            exchange.sendResponseHeaders(405, -1);
            return;
        }

        String query = exchange.getRequestURI().getQuery();

        if (query == null || !query.startsWith("id=")) {

            sendJson(
                exchange,
                400,
                "{\"error\":\"Missing application ID\"}"
            );

            return;
        }

        String id = query.substring(3);

        ManagedApplication application =
            applicationManager.getApplication(id);

        if (
            application == null
            || !application.isRunning()
        ) {

            sendJson(
                exchange,
                404,
                "{\"error\":\"Application not running\"}"
            );

            return;
        }

        long pid = application.getProcess().pid();

        sendJson(
            exchange,
            200,
            "{\"pid\":" + pid + "}"
        );
    }

    private void sendJson(
            HttpExchange exchange,
            int status,
            String response)
            throws IOException {

        byte[] bytes = response.getBytes(
            StandardCharsets.UTF_8
        );

        exchange.getResponseHeaders().set(
            "Content-Type",
            "application/json"
        );

        exchange.sendResponseHeaders(
            status,
            bytes.length
        );

        try (OutputStream os =
                exchange.getResponseBody()) {

            os.write(bytes);
        }
    }
}