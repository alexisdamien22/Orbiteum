package com.alexisdamien22.servermanager.installer.minecraft.paper;

import com.alexisdamien22.servermanager.download.DownloadService;
import com.alexisdamien22.servermanager.installer.InstallationContext;
import com.alexisdamien22.servermanager.installer.Installer;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.nio.file.Files;
import java.nio.file.Path;

public class PaperInstaller
    implements Installer {

    private final PaperApiClient apiClient;

    private final DownloadService downloadService;

    public PaperInstaller() {

        this.apiClient =
            new PaperApiClient();

        this.downloadService =
            new DownloadService();
    }

    @Override
    public void install(
        InstallationContext context)
        throws Exception {

        String configuration =
                context.getConfiguration();

        String minecraftVersion =
            JsonUtils.extractString(
                configuration,
                "minecraftVersion"
            );

        Path installPath =
            context.getInstallPath();

        Files.createDirectories(
            installPath
        );

        String requestedBuild =
            JsonUtils.extractString(
                configuration,
            	"build"
            );
		
		System.out.println(
			"Requested build: "
			+ requestedBuild
		);

        PaperBuild build =
			apiClient.resolveBuild(
				minecraftVersion,
				requestedBuild
			);
		
		System.out.println(
			"Resolved build: "
			+ build.getBuild()
		);

        System.out.println(
            "Downloading "
            + build.getDownloadUrl()
        );

        downloadService.download(
            build.getDownloadUrl(),
            installPath.resolve(
                "paper.jar"
            )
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
            "Paper installation completed at "
            + installPath
        );
    }
}