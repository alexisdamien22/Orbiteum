package com.alexisdamien22.servermanager.runtime.extractors;

import java.nio.file.Files;
import java.nio.file.Path;

public class TarGzExtractor
        implements ArchiveExtractor {

    @Override
    public boolean supports(
        Path archive) {

        String fileName =
            archive
                .getFileName()
                .toString();

        return fileName.endsWith(
            ".tar.gz"
        );
    }

    @Override
    public void extract(
        Path archive,
        Path destination)
        throws Exception {

        Files.createDirectories(
            destination
        );

        Process process =
            new ProcessBuilder(
                "tar",
                "-xzf",
                archive.toAbsolutePath()
                    .toString(),
                "-C",
                destination
                    .toAbsolutePath()
                    .toString(),
                "--strip-components=1"
            )
            .inheritIO()
            .start();

        int exitCode =
            process.waitFor();

        if (exitCode != 0) {

            throw new IllegalStateException(
                "Extraction failed for "
                + archive
            );
        }
    }
}