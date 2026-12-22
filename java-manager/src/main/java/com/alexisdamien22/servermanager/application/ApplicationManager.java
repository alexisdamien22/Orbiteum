package com.alexisdamien22.servermanager.application;

import com.alexisdamien22.servermanager.config.ApplicationConfig;
import com.alexisdamien22.servermanager.console.ConsoleManager;
import com.alexisdamien22.servermanager.console.ConsoleReader;

import java.io.IOException;

import java.util.Collection;
import java.util.Map;
import java.util.Set;

import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.TimeUnit;

public class ApplicationManager {

    private final Map<String, ApplicationConfig>
        configuredApplications =
        new ConcurrentHashMap<>();

    private final Map<String, ManagedApplication>
        runningApplications =
        new ConcurrentHashMap<>();

    private final Set<String> intentionalStops =
        ConcurrentHashMap.newKeySet();

    private final ApplicationLauncher launcher =
        new ApplicationLauncher();

    private final ConsoleManager consoleManager =
        new ConsoleManager();

    private volatile ApplicationLifecycleListener
        lifecycleListener;

    public ApplicationManager() {
    }

    public ConsoleManager getConsoleManager() {
        return consoleManager;
    }

    public void setLifecycleListener(
            ApplicationLifecycleListener listener) {

        this.lifecycleListener = listener;
    }

    private void notifyState(
            String applicationId,
            String status) {

        ApplicationLifecycleListener listener =
            lifecycleListener;

        if (listener == null) {
            return;
        }

        try {

            listener.onStateChanged(
                applicationId,
                status
            );

        } catch (Exception exception) {

            System.err.println(
                "Failed notifying application state "
                + applicationId
                + ": "
                + exception.getMessage()
            );
        }
    }

    public synchronized ManagedApplication startApplication(
            ApplicationConfig config)
            throws IOException {

        String id = config.getId();

        if (isRunning(id)) {
            return runningApplications.get(id);
        }

        notifyState(id, "starting");

        try {

            Process process =
                launcher.launch(config);

            Thread consoleThread =
                new Thread(
                    new ConsoleReader(
                        id,
                        process.getInputStream(),
                        consoleManager
                    )
                );

            consoleThread.setDaemon(true);
            consoleThread.start();

            ManagedApplication application =
                new ManagedApplication(
                    config,
                    process
                );

            runningApplications.put(
                id,
                application
            );

            process.onExit().thenAccept(
                exitedProcess -> {

                    boolean removed =
                        runningApplications.remove(
                            id,
                            application
                        );

                    if (!removed) {
                        return;
                    }

                    if (intentionalStops.remove(id)) {

                        notifyState(
                            id,
                            "stopped"
                        );

                    } else {

                        notifyState(
                            id,
                            "error"
                        );
                    }
                }
            );

            notifyState(id, "running");

            return application;

        } catch (IOException exception) {

            notifyState(id, "error");

            throw exception;
        }
    }

    public ManagedApplication startApplication(
            String id)
            throws IOException {

        ApplicationConfig config =
            configuredApplications.get(id);

        if (config == null) {

            throw new IllegalArgumentException(
                "Unknown application: " + id
            );
        }

        return startApplication(config);
    }

    public synchronized boolean stopApplication(
            String id) {

        ManagedApplication application =
            runningApplications.get(id);

        if (application == null) {
            return false;
        }

        Process process =
            application.getProcess();

        intentionalStops.add(id);

        notifyState(id, "stopping");

        process.destroy();

        try {

            boolean exited =
                process.waitFor(
                    10,
                    TimeUnit.SECONDS
                );

            if (!exited) {

                process.destroyForcibly();

                exited = process.waitFor(
                    5,
                    TimeUnit.SECONDS
                );
            }

            if (!exited) {

                notifyState(id, "error");

                return false;
            }

            runningApplications.remove(
                id,
                application
            );

            intentionalStops.remove(id);

            notifyState(id, "stopped");

            return true;

        } catch (InterruptedException exception) {

            Thread.currentThread().interrupt();

            notifyState(id, "error");

            return false;
        }
    }

    public synchronized ManagedApplication restartApplication(
            String id)
            throws IOException {

        if (isRunning(id)) {

            boolean stopped =
                stopApplication(id);

            if (!stopped) {

                throw new IOException(
                    "Failed stopping application "
                    + id
                    + " before restart"
                );
            }
        }

        return startApplication(id);
    }

    public boolean isRunning(
            String id) {

        ManagedApplication application =
            runningApplications.get(id);

        if (application == null) {
            return false;
        }

        if (!application.isRunning()) {

            runningApplications.remove(
                id,
                application
            );

            return false;
        }

        return true;
    }

    public ManagedApplication getApplication(
            String id) {

        return runningApplications.get(id);
    }

    public int getRunningCount() {

        return runningApplications.size();
    }

    public Collection<ManagedApplication>
        getRunningApplications() {

        return runningApplications.values();
    }

    public Collection<ApplicationConfig>
        getConfiguredApplications() {

        return configuredApplications.values();
    }

    public ApplicationConfig getConfiguredApplication(
            String id) {

        return configuredApplications.get(id);
    }

    public void registerApplication(
            ApplicationConfig config) {

        configuredApplications.put(
            config.getId(),
            config
        );
    }

    public void unregisterApplication(
            String id) {

        configuredApplications.remove(id);
    }
}