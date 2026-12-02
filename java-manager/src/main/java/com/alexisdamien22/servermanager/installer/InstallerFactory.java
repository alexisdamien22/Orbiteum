package com.alexisdamien22.servermanager.installer;

import com.alexisdamien22.servermanager.installer.minecraft.paper.PaperInstaller;

public class InstallerFactory {

    public Installer create(
        String installerSlug) {

        return switch (installerSlug) {

            case "paper" ->
                new PaperInstaller();

            default ->
                throw new IllegalArgumentException(
                    "Unknown software: "
                    + installerSlug
                );
        };
    }
}