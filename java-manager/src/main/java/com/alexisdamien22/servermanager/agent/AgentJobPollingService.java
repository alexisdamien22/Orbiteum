package com.alexisdamien22.servermanager.agent;

import java.util.Optional;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;

public class AgentJobPollingService {

    private final AgentJobService jobService;

    private final JobExecutionService executionService;

    private final long intervalSeconds;

    private final ScheduledExecutorService executor;

    public AgentJobPollingService(
        AgentJobService jobService,
        JobExecutionService executionService,
        long intervalSeconds) {

        this.jobService = jobService;
        this.executionService = executionService;
        this.intervalSeconds = intervalSeconds;

        this.executor =
            Executors
                .newSingleThreadScheduledExecutor();
    }

    public void start() {

        executor.scheduleAtFixedRate(
            () -> {

                try {

                    Optional<JobInfo> job =
                        jobService
                            .claimJob();

                    if (job.isEmpty()) {

                        return;
                    }

                    executionService.execute(
                        job.get()
                    );

                } catch (Exception exception) {

                    exception.printStackTrace();
                }

            },
            0,
            intervalSeconds,
            TimeUnit.SECONDS
        );
    }

    public void stop() {

        executor.shutdownNow();
    }
}