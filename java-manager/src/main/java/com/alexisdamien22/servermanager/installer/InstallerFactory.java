package com.alexisdamien22.servermanager.installer;

import com.alexisdamien22.servermanager.installer.minecraft.PaperInstaller;

public class InstallerFactory {

    public Installer create(
        String installer) {

        return switch (installer) {

            case "paper" ->
                new PaperInstaller();

            default ->
                throw new IllegalArgumentException(
                    "Unknown installer: "
                    + installer
                );
        };
    }
}