package com.alexisdamien22.servermanager.installer.minecraft.paper;

import com.alexisdamien22.servermanager.installer.InstallationContext;
import com.alexisdamien22.servermanager.installer.Installer;

import java.nio.file.Files;
import java.nio.file.Path;

public class PaperInstaller
        implements Installer {

    @Override
    public void install(
        InstallationContext context)
        throws Exception {

        Path installPath =
            context.getInstallPath();

        Files.createDirectories(
            installPath
        );

        Files.writeString(
            installPath.resolve(
                "eula.txt"
            ),
            "eula=true\n"
        );

        Files.writeString(
            installPath.resolve(
                "server.properties"
            ),
            ""
        );

        System.out.println(
            "Paper installation prepared at "
            + installPath
        );
    }
}