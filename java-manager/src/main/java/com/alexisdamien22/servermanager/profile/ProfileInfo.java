package com.alexisdamien22.servermanager.profile;

public class ProfileInfo {

    private final long id;

    private final String softwareSlug;

    public ProfileInfo(
            long id,
            String softwareSlug) {

        this.id = id;
        this.softwareSlug = softwareSlug;
    }

    public long getId() {
        return id;
    }

    public String getSoftwareSlug() {
        return softwareSlug;
    }
}