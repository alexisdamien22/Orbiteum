package com.alexisdamien22.servermanager.runtime.extractors;

import java.nio.file.Path;

public interface ArchiveExtractor {

    boolean supports(
            Path archive
    );

    void extract(
            Path archive,
            Path destination
    ) throws Exception;
}