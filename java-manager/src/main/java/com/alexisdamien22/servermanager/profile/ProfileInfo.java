package com.alexisdamien22.servermanager.profile;

public class ProfileInfo {

    private final long id;

    private final String name;

    private final String softwareSlug;

    private final String configuration;

    private final String installerSlug;

    private final String metadata;

    private final String configurationSchema;

    public ProfileInfo(
            long id,
            String name,
            String softwareSlug,
            String configuration,
            String installerSlug,
            String metadata,
            String configurationSchema) {

        this.id = id;
        this.name = name;
        this.softwareSlug = softwareSlug;
        this.configuration = configuration;
        this.installerSlug = installerSlug;
        this.metadata = metadata;
        this.configurationSchema = configurationSchema;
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

    public String getInstallerSlug() {
        return installerSlug;
    }

    public String getMetadata() {
        return metadata;
    }

    public String getConfigurationSchema() {
        return configurationSchema;
    }
}