package com.alexisdamien22.servermanager.runtime.java;

public class JavaRuntimeCatalog {

    public JavaRuntimeDownloadInfo resolve(
            int version) {

        return switch (version) {

            case 21 ->
                new JavaRuntimeDownloadInfo(
                    21,
                    "TEMURIN_URL_21"
                );

            case 25 ->
                new JavaRuntimeDownloadInfo(
                    25,
                    "TEMURIN_URL_25"
                );

            default ->
                throw new IllegalArgumentException(
                    "Unsupported Java version "
                    + version
                );
        };
    }
}