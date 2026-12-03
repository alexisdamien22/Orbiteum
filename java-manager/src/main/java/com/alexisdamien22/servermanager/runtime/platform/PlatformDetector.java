package com.alexisdamien22.servermanager.runtime.platform;

public class PlatformDetector {

    public RuntimePlatform detect() {

        String os =
            System.getProperty(
                "os.name"
            ).toLowerCase();

        String arch =
            System.getProperty(
                "os.arch"
            ).toLowerCase();

        OperatingSystem operatingSystem;

        if (os.contains("win")) {

            operatingSystem =
                OperatingSystem.WINDOWS;

        } else if (
            os.contains("mac")
        ) {

            operatingSystem =
                OperatingSystem.MAC;

        } else {

            operatingSystem =
                OperatingSystem.LINUX;
        }

        Architecture architecture;

        if (
            arch.contains("aarch64")
            || arch.contains("arm64")
        ) {

            architecture =
                Architecture.AARCH64;

        } else {

            architecture =
                Architecture.X64;
        }

        return new RuntimePlatform(
            operatingSystem,
            architecture
        );
    }
}