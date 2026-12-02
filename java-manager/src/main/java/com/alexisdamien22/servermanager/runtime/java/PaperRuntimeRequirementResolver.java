package com.alexisdamien22.servermanager.runtime.java;

import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;

public class PaperRuntimeRequirementResolver {

    public RuntimeRequirement resolve(
            String minecraftVersion) {

        if (
                minecraftVersion.startsWith(
                        "26."
                )
        ) {

            return new RuntimeRequirement(
                    "java",
                    25
            );
        }

        if (
                minecraftVersion.startsWith(
                        "1.20"
                ) ||
                minecraftVersion.startsWith(
                        "1.21"
                )
        ) {

            return new RuntimeRequirement(
                    "java",
                    21
            );
        }

        if (
                minecraftVersion.startsWith(
                        "1.18"
                ) ||
                minecraftVersion.startsWith(
                        "1.19"
                )
        ) {

            return new RuntimeRequirement(
                    "java",
                    17
            );
        }

        if (
                minecraftVersion.startsWith(
                        "1.17"
                )
        ) {

            return new RuntimeRequirement(
                    "java",
                    16
            );
        }

        return new RuntimeRequirement(
                "java",
                8
        );
    }
}