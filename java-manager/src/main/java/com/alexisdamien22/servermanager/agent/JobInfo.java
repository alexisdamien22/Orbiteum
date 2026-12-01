package com.alexisdamien22.servermanager.agent;

import com.alexisdamien22.servermanager.download.DownloadJobConfiguration;

public class JobInfo {

    private final long id;

    private final Long hostId;

    private final Long serverId;

    private final Long profileId;

    private final String installationType;

    private final String status;

    private final DownloadJobConfiguration configuration;

    public JobInfo(
        long id,
        Long hostId,
        Long serverId,
        Long profileId,
        String installationType,
        String status,
        DownloadJobConfiguration configuration) {

        this.id = id;
        this.hostId = hostId;
        this.serverId = serverId;
        this.profileId = profileId;
        this.installationType = installationType;
        this.status = status;
        this.configuration = configuration;
    }

    public long getId() {
        return id;
    }

    public Long getHostId() {
        return hostId;
    }

    public Long getServerId() {
        return serverId;
    }

    public Long getProfileId() {

        return profileId;
    }

    public String getInstallationType() {
        return installationType;
    }

    public String getStatus() {
        return status;
    }

    public DownloadJobConfiguration getConfiguration() {
        return configuration;
    }
}