package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.download.DownloadJobConfiguration;
import com.alexisdamien22.servermanager.download.DownloadService;
import com.alexisdamien22.servermanager.util.JsonUtils;

import java.nio.file.Path;

public class JobExecutionService {

    private final AgentJobService jobService;

    private final DownloadService downloadService;

    public JobExecutionService(
        AgentJobService jobService) {

        this.jobService =
            jobService;

        this.downloadService =
            new DownloadService();
    }

    public void execute(
        JobInfo job)
        throws Exception {

        try {

            jobService.startJob(
                job.getId()
            );

            System.out.println(
                "Configuration JSON: "
                + job.getConfiguration()
            );


            DownloadJobConfiguration
                configuration =
                JsonUtils
                    .parseDownloadJobConfiguration(
                        job.getConfiguration()
                    );
            
            System.out.println(
                "URL = "
                + configuration.getUrl()
            );

            System.out.println(
                "Destination = "
                + configuration.getDestination()
            );

            System.out.println(
                "Downloading "
                + configuration.getUrl()
            );

            downloadService.download(
                configuration.getUrl(),
                Path.of(
                    configuration.getDestination()
                )
            );

            jobService.completeJob(
                job.getId()
            );

            System.out.println(
                "Completed job "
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