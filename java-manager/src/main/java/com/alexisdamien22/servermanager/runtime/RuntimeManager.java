package com.alexisdamien22.servermanager.runtime;

import com.alexisdamien22.servermanager.runtime.providers.java.JavaProvider;
import com.alexisdamien22.servermanager.runtime.providers.RuntimeProvider;

import java.util.HashMap;
import java.util.Map;

public class RuntimeManager {

    private final RuntimeRegistry registry;

    private final Map<String, RuntimeProvider>
        providers;

    public RuntimeManager() {

        this.registry =
            new RuntimeRegistry();

        this.providers =
            new HashMap<>();

        registerProvider(
            new JavaProvider()
        );
    }

    private void registerProvider(
        RuntimeProvider provider) {

        providers.put(
            provider.getType(),
            provider
        );
    }

    public RuntimeInfo resolve(
        RuntimeRequirement requirement)
        throws Exception {

        RuntimeInfo runtime =
            registry.findRuntime(
                requirement
            );

        if (runtime != null) {

            System.out.println(
                "Using installed runtime "
                + runtime.getVersion()
            );

            return runtime;
        }

        RuntimeProvider provider =
            providers.get(
                requirement.getType()
            );

        if (provider == null) {

            throw new IllegalArgumentException(
                "Unknown runtime type: "
                + requirement.getType()
            );
        }

        runtime =
            provider.resolve(
                requirement
            );

        if (runtime != null) {

            System.out.println(
                "Using system runtime "
                + runtime.getVersion()
            );

            return runtime;
        }

        System.out.println(
            "Runtime not found, installing..."
        );

        return provider.install(
            requirement
        );
    }
}