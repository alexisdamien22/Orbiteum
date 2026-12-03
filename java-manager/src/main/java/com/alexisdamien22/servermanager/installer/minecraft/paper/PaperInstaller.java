package com.alexisdamien22.servermanager.installer.minecraft.paper;

import com.alexisdamien22.servermanager.download.DownloadService;
import com.alexisdamien22.servermanager.installer.InstallationContext;
import com.alexisdamien22.servermanager.installer.Installer;
import com.alexisdamien22.servermanager.profile.ProfileInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.runtime.java.JavaRuntimeResolver;
import com.alexisdamien22.servermanager.runtime.java.PaperRuntimeRequirementResolver;

import java.nio.file.Files;
import java.nio.file.Path;

public class PaperInstaller
    implements Installer {

    private final PaperApiClient apiClient;

    private final DownloadService downloadService;

	private final JavaRuntimeResolver runtimeResolver;

	private final PaperRuntimeRequirementResolver
        runtimeRequirementResolver;

    public PaperInstaller() {

        this.apiClient =
            new PaperApiClient();

        this.downloadService =
            new DownloadService();

		this.runtimeResolver =
        	new JavaRuntimeResolver();

		this.runtimeRequirementResolver =
			new PaperRuntimeRequirementResolver();
    }

    @Override
    public void install(
        InstallationContext context)
        throws Exception {

		ProfileInfo profile =
        	context.getProfile();
		
		System.out.println(
			"PROFILE CONFIG JSON: "
			+ profile.getConfiguration()
		);

        PaperInstallationConfiguration configuration =
			PaperConfigurationParser.parse(
				profile.getConfiguration()
			);

        String minecraftVersion =
        	configuration.getMinecraftVersion();
		
		String requestedBuild =
        	configuration.getBuild();

		System.out.println(
				"Requested build: "
				+ requestedBuild
			);
		
		RuntimeRequirement requirement =
			runtimeRequirementResolver.resolve(
				minecraftVersion
			);

		RuntimeInfo runtime =
			runtimeResolver.resolve(
				requirement
			);

		if (runtime == null) {

			throw new IllegalStateException(
				"Java "
				+ requirement.getMinimumVersion()
				+ " required"
			);
		}

		System.out.println(
			"Using Java "
			+ runtime.getVersion()
		);

        Path installPath =
        configuration.getInstallPath();

        Files.createDirectories(
            installPath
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