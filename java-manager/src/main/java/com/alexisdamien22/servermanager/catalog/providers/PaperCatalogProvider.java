package com.alexisdamien22.servermanager.catalog.providers;

import com.alexisdamien22.servermanager.catalog.ReleaseBuild;
import com.alexisdamien22.servermanager.catalog.ReleaseCatalogProvider;
import com.alexisdamien22.servermanager.installer.minecraft.paper.PaperApiClient;
import com.alexisdamien22.servermanager.installer.minecraft.paper.PaperBuild;
import com.alexisdamien22.servermanager.installer.minecraft.paper.PaperVersion;

import java.util.ArrayList;
import java.util.List;

public class PaperCatalogProvider
    implements ReleaseCatalogProvider {

    private final PaperApiClient apiClient;

    public PaperCatalogProvider() {

        this.apiClient =
            new PaperApiClient();
    }

    @Override
    public List<String> getVersions()
            throws Exception {

        List<PaperVersion> versions =
            apiClient.getVersions();

        List<String> result =
            new ArrayList<>();

        for (
            PaperVersion version
            : versions
        ) {

            result.add(
                version.getVersion()
            );
        }

        return result;
    }

    @Override
    public List<ReleaseBuild> getBuilds(
        String version)
        throws Exception {

        List<PaperBuild> builds =
            apiClient.getBuilds(
                version
            );

        List<ReleaseBuild> result =
            new ArrayList<>();

        for (
            PaperBuild build
            : builds
        ) {

            result.add(
                new ReleaseBuild(
                    build.getVersion(),
                    String.valueOf(
                        build.getBuild()
                    ),
                    build.getDownloadUrl()
                )
            );
        }

        return result;
    }
}