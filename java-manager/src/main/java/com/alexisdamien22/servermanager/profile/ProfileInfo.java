package com.alexisdamien22.servermanager.profile;

public class ProfileInfo {

    private final long id;

    private final String name;

    private final String softwareSlug;

    private final String configuration;

    public ProfileInfo(
            long id,
            String name,
            String softwareSlug,
            String configuration) {

        this.id = id;
        this.name = name;
        this.softwareSlug = softwareSlug;
        this.configuration = configuration;
    }

    public long getId() {
        return id;
    }

    public String getName() {
        return name;
    }

    public String getSoftwareSlug() {
        return softwareSlug;
    }

    public String getConfiguration() {
        return configuration;
    }
}