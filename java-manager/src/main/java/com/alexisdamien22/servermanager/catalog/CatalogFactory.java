package com.alexisdamien22.servermanager.catalog;

import com.alexisdamien22.servermanager.catalog.providers.PaperCatalogProvider;

public class CatalogFactory {

    public ReleaseCatalogProvider create(
        String softwareSlug) {

        return switch (softwareSlug) {

            case "paper" ->
                new PaperCatalogProvider();

            default ->
                throw new IllegalArgumentException(
                    "Unknown software: "
                    + softwareSlug
                );
        };
    }
}