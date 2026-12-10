package com.alexisdamien22.servermanager.installer.minecraft.paper;

import com.alexisdamien22.servermanager.util.JsonUtils;

import java.nio.file.Path;

public final class PaperConfigurationParser {

    private PaperConfigurationParser() {
    }

    public static PaperInstallationConfiguration parse(
        String json) {

        String name =
            JsonUtils.extractString(
                json,
                "name"
            );

        String minecraftVersion =
            JsonUtils.extractString(
                json,
                "minecraftVersion"
            );

        String build =
            JsonUtils.extractString(
                json,
                "build"
            );

        String installPath =
            JsonUtils.extractString(
                json,
                "installPath"
            )
            .replace("\\/", "/");

        return new PaperInstallationConfiguration(
            name,
            minecraftVersion,
            build,
            Path.of(
                installPath
            )
        );
    }
}