package com.alexisdamien22.servermanager.runtime;

public class RuntimeInstaller {

    private final RuntimeRegistry registry;

    private final RuntimeProvider provider;

    public RuntimeInstaller(
        RuntimeRegistry registry,
        RuntimeProvider provider) {

        this.registry = registry;
        this.provider = provider;
    }

    public RuntimeInfo ensureInstalled(
        RuntimeRequirement requirement)
        throws Exception {

        RuntimeInfo runtime =
            registry.findRuntime(
                requirement
            );

        if (runtime != null) {

            System.out.println(
                "Runtime already installed"
            );

            return runtime;
        }

        System.out.println(
            "Installing runtime "
            + requirement.getType()
            + " "
            + requirement.getMinimumVersion()
        );

        return provider.install(
            requirement
        );
    }
}