package com.alexisdamien22.servermanager.migration;

import java.io.IOException;

import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.nio.file.AtomicMoveNotSupportedException;

public class MigrationPromotionService {

    private final Path installationRoot;

    public MigrationPromotionService(
            Path installationRoot) {

        this.installationRoot =
            installationRoot.toAbsolutePath().normalize();
    }

    public Path promote(
            Path stagingDirectory,
            String installPath)
            throws IOException {

        if (
            installPath == null
            || installPath.isBlank()
        ) {
            throw new IllegalArgumentException(
                "Installation path is required"
            );
        }

        Path staging =
            stagingDirectory.toAbsolutePath().normalize();

        if (!Files.isDirectory(staging)) {
            throw new IOException(
                "Staging directory does not exist: "
                + staging
            );
        }

        Path destination =
            installationRoot.resolve(
                installPath
            ).normalize();

        if (!destination.startsWith(
                installationRoot
        )) {
            throw new IOException(
                "Destination escapes installation root"
            );
        }

        if (Files.exists(destination)) {
            throw new IOException(
                "Destination installation already exists: "
                + destination
            );
        }

        Files.createDirectories(
            destination.getParent()
        );

        try {

            Files.move(
                staging,
                destination,
                StandardCopyOption.ATOMIC_MOVE
            );

        } catch (AtomicMoveNotSupportedException exception) {

            Files.move(
                staging,
                destination
            );
        }

        return destination;
    }
}