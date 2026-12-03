package com.alexisdamien22.servermanager.runtime.platform;

public class RuntimePlatform {

    private final OperatingSystem operatingSystem;

    private final Architecture architecture;

    public RuntimePlatform(
        OperatingSystem operatingSystem,
        Architecture architecture) {

        this.operatingSystem =
            operatingSystem;

        this.architecture =
            architecture;
    }

    public OperatingSystem getOperatingSystem() {

        return operatingSystem;
    }

    public Architecture getArchitecture() {

        return architecture;
    }
}