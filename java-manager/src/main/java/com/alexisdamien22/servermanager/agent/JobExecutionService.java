package com.alexisdamien22.servermanager.agent;

public class JobExecutionService {

    public void execute(
            JobInfo job)
            throws Exception {

        System.out.println(
                "Executing job "
                + job.getId()
        );

        System.out.println(
                "Type: "
                + job.getInstallationType()
        );

        Thread.sleep(
                5000
        );

        System.out.println(
                "Completed job "
                + job.getId()
        );
    }
}