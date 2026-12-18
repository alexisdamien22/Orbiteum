package com.alexisdamien22.servermanager.agent;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.util.Properties;

public class AgentIdentityStore {

    private final Path path;

    public AgentIdentityStore(Path path) {
        this.path = path;
    }

    public boolean exists() {
        return Files.exists(path);
    }

    public AgentInfo load() throws IOException {

        Properties properties = new Properties();

        try (InputStream input = Files.newInputStream(path)) {
            properties.load(input);
        }

        String id = properties.getProperty("agentId");
        String token = properties.getProperty("token");

        if (id == null || token == null || token.isBlank()) {
            throw new IOException("Invalid agent identity file");
        }

        try {
            return new AgentInfo(
                Long.parseLong(id),
                token
            );
        } catch (NumberFormatException exception) {
            throw new IOException(
                "Invalid saved agent ID",
                exception
            );
        }
    }

    public void save(AgentInfo agent) throws IOException {

        Path parent = path.toAbsolutePath().getParent();
        Files.createDirectories(parent);

        Properties properties = new Properties();

        properties.setProperty(
            "agentId",
            Long.toString(agent.getAgentId())
        );

        properties.setProperty(
            "token",
            agent.getToken()
        );

        Path temporary = Files.createTempFile(
            parent,
            "agent-identity-",
            ".tmp"
        );

        try {
            try (OutputStream output = Files.newOutputStream(temporary)) {
                properties.store(output, "Agent identity");
            }

            Files.move(
                temporary,
                path,
                StandardCopyOption.ATOMIC_MOVE,
                StandardCopyOption.REPLACE_EXISTING
            );
        } finally {
            Files.deleteIfExists(temporary);
        }
    }
}