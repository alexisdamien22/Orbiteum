package com.alexisdamien22.servermanager.download;

public class DownloadJobConfiguration {

    private final String url;

    private final String destination;

    public DownloadJobConfiguration(
        String url,
        String destination) {

        this.url = url;
        this.destination = destination;
    }

    public String getUrl() {

        return url;
    }

    public String getDestination() {

        return destination;
    }
}