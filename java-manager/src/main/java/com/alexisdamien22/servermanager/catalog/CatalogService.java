package com.alexisdamien22.servermanager.catalog;

import java.util.List;

public class CatalogService {

    private final CatalogFactory factory;

    public CatalogService() {

        this.factory =
            new CatalogFactory();
    }

    public List<String> getVersions(
        String softwareSlug)
        throws Exception {

        return factory
            .create(
                softwareSlug
            )
            .getVersions();
    }

    public List<ReleaseBuild> getBuilds(
        String softwareSlug,
        String version)
        throws Exception {

        return factory
            .create(
                softwareSlug
            )
            .getBuilds(
                version
            );
    }
}