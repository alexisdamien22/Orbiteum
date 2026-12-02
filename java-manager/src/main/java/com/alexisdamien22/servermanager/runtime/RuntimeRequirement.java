package com.alexisdamien22.servermanager.runtime;

public class RuntimeRequirement {

    private final String type;

    private final int minimumVersion;

    public RuntimeRequirement(
            String type,
            int minimumVersion) {

        this.type = type;
        this.minimumVersion = minimumVersion;
    }

    public String getType() {
        return type;
    }

    public int getMinimumVersion() {
        return minimumVersion;
    }
}