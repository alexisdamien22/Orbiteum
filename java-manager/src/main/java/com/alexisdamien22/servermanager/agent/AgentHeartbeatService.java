package com.alexisdamien22.servermanager.agent;

import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;

public class AgentHeartbeatService {

    private final AgentClient client;

    private final AgentInfo agentInfo;

    private final long intervalSeconds;

    private final ScheduledExecutorService executor;

    public AgentHeartbeatService(
            AgentClient client,
            AgentInfo agentInfo,
            long intervalSeconds) {

        this.client = client;

        this.agentInfo = agentInfo;

        this.intervalSeconds = intervalSeconds;

        this.executor =
                Executors
                        .newSingleThreadScheduledExecutor();
    }

    public void start() {

        executor.scheduleAtFixedRate(
                () -> {

                    try {

                        client.heartbeat(
                                agentInfo
                        );

                    } catch (Exception exception) {

                        exception.printStackTrace();
                    }

                },
                intervalSeconds,
                intervalSeconds,
                TimeUnit.SECONDS
        );
    }

    public void stop() {

        executor.shutdownNow();
    }
}