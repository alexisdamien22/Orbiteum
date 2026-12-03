package com.alexisdamien22.servermanager.runtime.extractors;

import java.nio.file.Path;
import java.util.List;

public class ExtractionManager {

    private final List<ArchiveExtractor>
        extractors;

    public ExtractionManager() {

        this.extractors =
            List.of(
                new TarGzExtractor()
            );
    }

    public void extract(
        Path archive,
        Path destination)
        throws Exception {

        for (
            ArchiveExtractor extractor
            : extractors
        ) {

            if (
                extractor.supports(
                    archive
                )
            ) {

                extractor.extract(
                    archive,
                    destination
                );

                return;
            }
        }

        throw new IllegalArgumentException(
            "Unsupported archive: "
            + archive
        );
    }
}