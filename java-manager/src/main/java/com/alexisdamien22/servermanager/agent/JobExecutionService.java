package com.alexisdamien22.servermanager.agent;

import java.nio.file.Path;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.installer.InstallationContext;
import com.alexisdamien22.servermanager.installer.Installer;
import com.alexisdamien22.servermanager.installer.InstallerFactory;
import com.alexisdamien22.servermanager.profile.ProfileService;
import com.alexisdamien22.servermanager.util.JsonUtils;

public class JobExecutionService {

    private final AgentJobService jobService;

    private final ProfileService profileService;

    private final InstallerFactory installerFactory;

    private final ApplicationManager applicationManager;

    public JobExecutionService(
            AgentJobService jobService,
            ProfileService profileService,
            ApplicationManager applicationManager) {

        this.jobService = jobService;
        this.profileService = profileService;
        this.applicationManager = applicationManager;

        this.installerFactory =
                new InstallerFactory();
    }

    public void execute(
        JobInfo job)
        throws Exception {

		try {

			jobService.startJob(
				job.getId()
			);

			String configuration =
				job.getConfiguration();

			String installerSlug =
				JsonUtils.extractString(
					configuration,
					"installerSlug"
				);

			Installer installer =
				installerFactory.create(
					installerSlug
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

			installer.install(
				new InstallationContext(
					Path.of(
						installPath
					),
					configuration,
					applicationManager
				)
			);

			jobService.completeJob(
				job.getId()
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