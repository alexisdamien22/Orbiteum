package com.alexisdamien22.servermanager.migration;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;

import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;

import java.util.zip.ZipEntry;
import java.util.zip.ZipInputStream;

public class MigrationExtractionService {

    private static final long MAX_EXTRACTED_BYTES =
        20L * 1024 * 1024 * 1024;

    private static final int MAX_FILES = 100_000;

    private final Path stagingRoot;

    public MigrationExtractionService(
            Path stagingRoot) {

        this.stagingRoot =
            stagingRoot.toAbsolutePath().normalize();
    }

    public Path extract(
            long migrationId,
            Path archivePath)
            throws IOException {

        if (migrationId <= 0) {
            throw new IllegalArgumentException(
                "Invalid migration ID"
            );
        }

        if (!Files.isRegularFile(archivePath)) {
            throw new IOException(
                "Migration archive not found"
            );
        }

        Files.createDirectories(stagingRoot);

        Path destination = stagingRoot.resolve(
            "migration-" + migrationId
        ).normalize();

        if (!destination.startsWith(stagingRoot)) {
            throw new IOException(
                "Invalid staging destination"
            );
        }

        if (Files.exists(destination)) {
            throw new IOException(
                "Migration staging directory already exists"
            );
        }

        Path temporary = stagingRoot.resolve(
            "migration-" + migrationId + ".tmp"
        ).normalize();

        if (Files.exists(temporary)) {
            throw new IOException(
                "Temporary migration staging directory already exists"
            );
        }

        Files.createDirectories(temporary);

        long extractedBytes = 0;
        int fileCount = 0;

        try {

            try (
                InputStream input =
                    Files.newInputStream(archivePath);

                ZipInputStream zip =
                    new ZipInputStream(input)
            ) {

                ZipEntry entry;

                while ((entry = zip.getNextEntry()) != null) {

                    Path target = temporary.resolve(
                        entry.getName()
                    ).normalize();

                    if (!target.startsWith(temporary)) {
                        throw new IOException(
                            "Unsafe ZIP entry: " + entry.getName()
                        );
                    }

                    if (entry.isDirectory()) {

                        Files.createDirectories(target);

                    } else {

                        fileCount++;

                        if (fileCount > MAX_FILES) {
                            throw new IOException(
                                "Archive contains too many files"
                            );
                        }

                        Files.createDirectories(
                            target.getParent()
                        );

                        try (
                            OutputStream output =
                                Files.newOutputStream(target)
                        ) {

                            byte[] buffer = new byte[8192];

                            int read;

                            while ((read = zip.read(buffer)) != -1) {

                                extractedBytes += read;

                                if (
                                    extractedBytes
                                    > MAX_EXTRACTED_BYTES
                                ) {
                                    throw new IOException(
                                        "Archive exceeds extraction limit"
                                    );
                                }

                                output.write(
                                    buffer,
                                    0,
                                    read
                                );
                            }
                        }
                    }

                    zip.closeEntry();
                }
            }

            if (fileCount == 0) {
                throw new IOException(
                    "Migration archive contains no files"
                );
            }

            Files.move(
                temporary,
                destination,
                StandardCopyOption.ATOMIC_MOVE
            );

            return destination;

        } catch (Exception exception) {

            throw exception instanceof IOException
                ? (IOException) exception
                : new IOException(
                    "Migration extraction failed",
                    exception
                );
        }
    }
}