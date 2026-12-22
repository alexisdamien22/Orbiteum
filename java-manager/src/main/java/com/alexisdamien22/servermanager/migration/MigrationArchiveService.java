package com.alexisdamien22.servermanager.migration;

import java.io.IOException;
import java.io.InputStream;
import java.io.OutputStream;

import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardOpenOption;

import java.security.DigestInputStream;
import java.security.MessageDigest;
import java.security.NoSuchAlgorithmException;

import java.util.HexFormat;

import java.util.zip.ZipEntry;
import java.util.zip.ZipOutputStream;

public class MigrationArchiveService {

    private final Path installationRoot;
    private final Path archiveRoot;

    public MigrationArchiveService(
            Path installationRoot,
            Path archiveRoot) {

        this.installationRoot =
            installationRoot.toAbsolutePath().normalize();

        this.archiveRoot =
            archiveRoot.toAbsolutePath().normalize();
    }

    public ArchiveResult createArchive(
            long migrationId,
            Path installPath)
            throws IOException {

        if (migrationId <= 0) {
            throw new IllegalArgumentException(
                "Invalid migration ID"
            );
        }

        Path sourceDirectory =
            installationRoot.resolve(
                installPath
            ).normalize();

        if (!sourceDirectory.startsWith(
                installationRoot
        )) {
            throw new IOException(
                "Installation path escapes installation root"
            );
        }

        if (!Files.isDirectory(sourceDirectory)) {
            throw new IOException(
                "Installation directory not found: "
                + sourceDirectory
            );
        }

        Files.createDirectories(
            archiveRoot
        );

        Path archivePath =
            archiveRoot.resolve(
                "migration-" + migrationId + ".zip"
            );

        try (
            OutputStream output =
                Files.newOutputStream(
                    archivePath,
                    StandardOpenOption.CREATE,
                    StandardOpenOption.TRUNCATE_EXISTING
                );

            ZipOutputStream zip =
                new ZipOutputStream(output)
        ) {

            try (
                var files = Files.walk(
                    sourceDirectory
                )
            ) {

                for (Path file : files.toList()) {

                    if (!Files.isRegularFile(file)) {
                        continue;
                    }

                    String entryName =
                        sourceDirectory.relativize(file)
                            .toString()
                            .replace('\\', '/');

                    ZipEntry entry =
                        new ZipEntry(entryName);

                    zip.putNextEntry(entry);

                    Files.copy(file, zip);

                    zip.closeEntry();
                }
            }
        }

        long archiveSize =
            Files.size(archivePath);

        String sha256 =
            calculateSha256(archivePath);

        return new ArchiveResult(
            archivePath,
            archiveSize,
            sha256
        );
    }

    private String calculateSha256(
            Path file)
            throws IOException {

        try {

            MessageDigest digest =
                MessageDigest.getInstance(
                    "SHA-256"
                );

            try (
                InputStream input =
                    Files.newInputStream(file);

                DigestInputStream stream =
                    new DigestInputStream(
                        input,
                        digest
                    )
            ) {

                stream.transferTo(
                    OutputStream.nullOutputStream()
                );
            }

            return HexFormat.of().formatHex(
                digest.digest()
            );

        } catch (NoSuchAlgorithmException exception) {

            throw new IllegalStateException(
                "SHA-256 unavailable",
                exception
            );
        }
    }

    public record ArchiveResult(
        Path path,
        long size,
        String sha256
    ) {
    }
}