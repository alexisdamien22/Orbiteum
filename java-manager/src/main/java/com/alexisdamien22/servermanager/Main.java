package com.alexisdamien22.servermanager;

import com.alexisdamien22.servermanager.agent.AgentInfo;
import com.alexisdamien22.servermanager.agent.AgentJobPollingService;
import com.alexisdamien22.servermanager.agent.AgentJobService;
import com.alexisdamien22.servermanager.agent.AgentRegistrationService;
import com.alexisdamien22.servermanager.agent.AgentRuntimeSyncService;
import com.alexisdamien22.servermanager.agent.JobExecutionService;
import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.application.ApplicationRegistrationService;
import com.alexisdamien22.servermanager.http.ApplicationStatusHandler;
import com.alexisdamien22.servermanager.http.ApplicationsHandler;
import com.alexisdamien22.servermanager.http.CatalogHandler;
import com.alexisdamien22.servermanager.http.HealthHandler;
import com.alexisdamien22.servermanager.http.MigrationArchiveHandler;
import com.alexisdamien22.servermanager.http.StartApplicationHandler;
import com.alexisdamien22.servermanager.http.StopApplicationHandler;
import com.alexisdamien22.servermanager.migration.MigrationDestinationService;
import com.alexisdamien22.servermanager.migration.MigrationDownloadService;
import com.alexisdamien22.servermanager.migration.MigrationService;
import com.alexisdamien22.servermanager.migration.MigrationSourceCleanupService;
import com.alexisdamien22.servermanager.http.ApplicationLogsHandler;
import com.alexisdamien22.servermanager.http.ApplicationProcessHandler;
import com.alexisdamien22.servermanager.http.RestartApplicationHandler;
import com.alexisdamien22.servermanager.agent.AgentHeartbeatService;
import com.alexisdamien22.servermanager.agent.AgentHostConfigurationService;
import com.alexisdamien22.servermanager.application.ApplicationRestorationService;
import com.alexisdamien22.servermanager.application.ApplicationStateService;
import com.sun.net.httpserver.HttpServer;

import java.net.InetSocketAddress;
import java.nio.file.Path;

public class Main {

    public static void main(String[] args)
            throws Exception {

        String apiUrl =
            System.getenv()
                .getOrDefault(
                    "API_URL",
                    "http://127.0.0.1:8000"
                );

        String agentName =
            System.getenv()
                .getOrDefault(
                    "AGENT_NAME",
                    "local-manager"
                );

        ApplicationManager applicationManager =
            new ApplicationManager();

        AgentInfo agentInfo;

        Thread migrationThread;
        Thread downloadThread;
        Thread destinationThread;
        Thread sourceCleanupThread;
        
        try {

            long hostId =
            Long.parseLong(
                System.getenv()
                    .getOrDefault(
                    "HOST_ID",
                    "1"
                )
            );

            AgentRegistrationService
                registrationService =
                new AgentRegistrationService(
                    apiUrl,
                    agentName,
                    hostId
                );

            agentInfo =
                    registrationService
                        .loadOrRegister();

            AgentHostConfigurationService hostConfigurationService =
                new AgentHostConfigurationService(
                    apiUrl,
                    agentInfo
                );

            hostConfigurationService.reportManagerRoot();

            AgentRuntimeSyncService runtimeSyncService =
                new AgentRuntimeSyncService(
                    apiUrl,
                    agentInfo,
                    hostConfigurationService.getManagerRoot()
                );

            runtimeSyncService.synchronize();
            
            ApplicationRestorationService restorationService =
                new ApplicationRestorationService(
                    apiUrl,
                    agentInfo,
                    applicationManager
                );

            int restored = restorationService.restore();

            System.out.println(
                "Restored " + restored + " applications"
            );

            System.out.println(
                "Registered agent "
                + agentInfo.getAgentId()
            );

            MigrationService migrationService =
                new MigrationService(
                    apiUrl,
                    agentInfo,
                    applicationManager
                );

            migrationThread = new Thread(() -> {

                while (!Thread.currentThread().isInterrupted()) {

                    try {

                        migrationService.processNext();

                        Thread.sleep(5000);

                    } catch (InterruptedException exception) {

                        Thread.currentThread().interrupt();
                        break;

                    } catch (Exception exception) {

                        System.err.println(
                            "Migration polling failed: "
                            + exception.getMessage()
                        );

                        try {
                            Thread.sleep(5000);
                        } catch (InterruptedException interrupted) {
                            Thread.currentThread().interrupt();
                            break;
                        }
                    }
                }
            });

            migrationThread.setDaemon(true);

            MigrationDownloadService downloadService =
                new MigrationDownloadService(
                    apiUrl,
                    agentInfo,
                    Path.of(
                        System.getenv().getOrDefault(
                            "MIGRATION_DOWNLOAD_ROOT",
                            "data/migration-downloads"
                        )
                    )
                );

            downloadThread = new Thread(() -> {

                while (!Thread.currentThread().isInterrupted()) {

                    try {

                        downloadService.processNext();

                        Thread.sleep(5000);

                    } catch (InterruptedException exception) {

                        Thread.currentThread().interrupt();
                        break;

                    } catch (Exception exception) {

                        System.err.println(
                            "Migration download polling failed: "
                            + exception.getMessage()
                        );

                        try {
                            Thread.sleep(5000);
                        } catch (InterruptedException interrupted) {
                            Thread.currentThread().interrupt();
                            break;
                        }
                    }
                }
            });

            downloadThread.setDaemon(true);
            
            MigrationDestinationService destinationService =
                new MigrationDestinationService(
                    apiUrl,
                    agentInfo,
                    applicationManager
                );

            destinationThread = new Thread(() -> {

                while (!Thread.currentThread().isInterrupted()) {

                    try {

                        destinationService.processPending();

                        Thread.sleep(5000);

                    } catch (InterruptedException exception) {

                        Thread.currentThread().interrupt();
                        break;

                    } catch (Exception exception) {

                        System.err.println(
                            "Destination registration polling failed: "
                            + exception.getMessage()
                        );

                        try {

                            Thread.sleep(5000);

                        } catch (InterruptedException interrupted) {

                            Thread.currentThread().interrupt();
                            break;
                        }
                    }
                }
            });

            destinationThread.setDaemon(true);

            MigrationSourceCleanupService sourceCleanupService =
                new MigrationSourceCleanupService(
                    apiUrl,
                    agentInfo,
                    applicationManager
                );

            sourceCleanupThread = new Thread(() -> {

                while (!Thread.currentThread().isInterrupted()) {

                    try {

                        sourceCleanupService.processPending();

                        Thread.sleep(5000);

                    } catch (InterruptedException exception) {

                        Thread.currentThread().interrupt();
                        break;

                    } catch (Exception exception) {

                        System.err.println(
                            "Source cleanup polling failed: "
                            + exception.getMessage()
                        );

                        try {
                            Thread.sleep(5000);
                        } catch (InterruptedException interrupted) {
                            Thread.currentThread().interrupt();
                            break;
                        }
                    }
                }
            });

            sourceCleanupThread.setDaemon(true);

            ApplicationStateService stateService =
                new ApplicationStateService(
                    apiUrl,
                    agentInfo
                );

            applicationManager.setLifecycleListener(
                (applicationId, status) -> {

                    if (!applicationId.startsWith("server-")) {
                        return;
                    }

                    try {

                        long serverId = Long.parseLong(
                            applicationId.substring(7)
                        );

                        stateService.updateStatus(
                            serverId,
                            status
                        );

                    } catch (Exception exception) {

                        System.err.println(
                            "Failed synchronizing application "
                            + applicationId
                            + ": "
                            + exception.getMessage()
                        );
                    }
                }
            );

            AgentHeartbeatService
                heartbeatService =
                new AgentHeartbeatService(
                    registrationService,
                    agentInfo,
                    30
                );

            heartbeatService.start();

            AgentJobService jobService =
            new AgentJobService(
                apiUrl,
                agentInfo
            );

            try {

                ApplicationRegistrationService applicationregistrationService =
                    new ApplicationRegistrationService(
                        apiUrl,
                        agentInfo
                    );

                JobExecutionService executionService =
                    new JobExecutionService(
                        jobService,
                        applicationManager,
                        applicationregistrationService,
                        runtimeSyncService
                    );

                AgentJobPollingService
                    pollingService =
                    new AgentJobPollingService(
                        jobService,
                        executionService,
                        10
                    );

            pollingService.start();

            } catch (Exception exception) {

                throw new IllegalStateException(
                    "Failed initializing job execution",
                    exception
                );
            }

        } catch (Exception exception) {

            System.err.println(
                "Agent initialization failed"
            );

            exception.printStackTrace();

            throw new IllegalStateException(
                "Unable to initialize manager agent",
                exception
            );
        }

        int port = Integer.parseInt(
            System.getenv().getOrDefault(
                "MANAGER_PORT",
                "9000"
            )
        );

        HttpServer server =
            HttpServer.create(
                new InetSocketAddress(port),
                0
            );

        server.createContext(
            "/health",
            new HealthHandler()
        );

        server.createContext(
            "/applications",
            new ApplicationsHandler(
                applicationManager
            )
        );

        server.createContext(
            "/applications/start",
            new StartApplicationHandler(
                applicationManager
            )
        );

        server.createContext(
            "/applications/status",
            new ApplicationStatusHandler(
                applicationManager
            )
        );

        server.createContext(
            "/applications/stop",
            new StopApplicationHandler(
                applicationManager
            )
        );

        server.createContext(
            "/applications/restart",
            new RestartApplicationHandler(
                applicationManager
            )
        );

        server.createContext(
            "/applications/logs",
            new ApplicationLogsHandler(
                applicationManager
            )
        );

        server.createContext(
            "/catalog",
            new CatalogHandler()
        );

        server.createContext(
            "/migrations/",
            new MigrationArchiveHandler(
                apiUrl,
                agentInfo,
                Path.of(
                    System.getenv().getOrDefault(
                        "MIGRATION_ARCHIVE_ROOT",
                        "data/migration-archives"
                    )
                )
            )
        );

        if (
            "true".equalsIgnoreCase(
                System.getenv("ENABLE_TEST_ENDPOINTS")
            )
        ) {
            server.createContext(
                "/applications/process",
                new ApplicationProcessHandler(
                    applicationManager
                )
            );
        }

        server.start();

        System.out.println(
            "Manager HTTP server started on port " + port
        );

        migrationThread.start();

        if (Boolean.parseBoolean(
            System.getenv().getOrDefault(
                "ENABLE_MIGRATION_DOWNLOAD_POLLING",
                "false"
            )
        )) {
            downloadThread.start();
        }

        if (Boolean.parseBoolean(
            System.getenv().getOrDefault(
                "ENABLE_MIGRATION_DESTINATION_POLLING",
                "false"
            )
        )) {
            destinationThread.start();
        }

        if (Boolean.parseBoolean(
            System.getenv().getOrDefault(
                "ENABLE_MIGRATION_SOURCE_CLEANUP",
                "false"
            )
        )) {

            sourceCleanupThread.start();

            System.out.println(
                "Migration source cleanup enabled"
            );
        }
    }
}