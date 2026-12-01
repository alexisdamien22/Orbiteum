package com.alexisdamien22.servermanager.catalog;

import java.util.List;

public interface ReleaseCatalogProvider {

    List<String> getVersions()
        throws Exception;

    List<ReleaseBuild> getBuilds(
        String version)
        throws Exception;
}