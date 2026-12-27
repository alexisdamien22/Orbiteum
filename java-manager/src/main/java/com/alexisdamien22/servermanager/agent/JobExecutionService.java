package com.alexisdamien22.servermanager.agent;

import java.nio.file.Path;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.application.ApplicationRegistrationService;
import com.alexisdamien22.servermanager.config.ApplicationConfig;
import com.alexisdamien22.servermanager.installer.InstallationContext;
import com.alexisdamien22.servermanager.installer.Installer;
import com.alexisdamien22.servermanager.installer.InstallerFactory;
import com.alexisdamien22.servermanager.util.JsonUtils;

public class JobExecutionService {

    private final AgentJobService jobService;
    private final InstallerFactory installerFactory;
    private final ApplicationManager applicationManager;
    private final ApplicationRegistrationService registrationService;
	private final AgentRuntimeSyncService runtimeSyncService;

    public JobExecutionService(
        AgentJobService jobService,
        ApplicationManager applicationManager,
        ApplicationRegistrationService registrationService,
		AgentRuntimeSyncService runtimeSyncService
    ) {

        this.jobService = jobService;
        this.applicationManager = applicationManager;
        this.registrationService = registrationService;
		this.runtimeSyncService = runtimeSyncService;

        this.installerFactory = new InstallerFactory();
    }

    public void execute(
        JobInfo job
    ) throws Exception {

        try {

            jobService.startJob(
                job.getId()
            );

            if (job.getServerId() == null) {
                throw new IllegalStateException(
                    "Installation job has no server ID"
                );
            }

            String configuration =
                job.getConfiguration();

            String installerSlug =
                JsonUtils.extractString(
                    configuration,
                    "installerSlug"
                );

            String installPath =
                JsonUtils.extractString(
                    configuration,
                    "installPath"
                );

            if (
                installPath == null
                || installPath.isBlank()
            ) {
                throw new IllegalStateException(
                    "Missing installPath"
                );
            }

            Installer installer =
                installerFactory.create(
                    installerSlug
                );

            InstallationContext context =
                new InstallationContext(
                    job.getServerId(),
                    Path.of(installPath),
                    configuration,
                    applicationManager
                );

            ApplicationConfig config =
                installer.install(context);

            if (config == null) {
                throw new IllegalStateException(
                    "Installer returned no application configuration"
                );
            }

            registrationService.persist(
                job.getServerId(),
                config
            );

            applicationManager.registerApplication(
                config
            );

            jobService.completeJob(
                job.getId()
            );

			try {

				runtimeSyncService.synchronize();

			} catch (Exception exception) {

				System.err.println(
					"Runtime synchronization failed after installation: "
					+ exception.getMessage()
				);
			}

            System.out.println(
                "Completed installation job "
                + job.getId()
            );

        } catch (Exception exception) {

            jobService.failJob(
                job.getId(),
                exception.getMessage()
            );

            throw exception;
        }
    }
}