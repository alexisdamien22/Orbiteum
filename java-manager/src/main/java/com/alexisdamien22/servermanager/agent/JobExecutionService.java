package com.alexisdamien22.servermanager.agent;

public class JobExecutionService {

    private final AgentJobService jobService;

    public JobExecutionService(
            AgentJobService jobService) {

        this.jobService = jobService;
    }

    public void execute(
            JobInfo job)
            throws Exception {

        jobService.startJob(
                job.getId()
        );

        System.out.println(
                "Executing job "
                + job.getId()
        );

        Thread.sleep(
                5000
        );

        jobService.completeJob(
                job.getId()
        );

        System.out.println(
                "Completed job "
                + job.getId()
        );
    }
}