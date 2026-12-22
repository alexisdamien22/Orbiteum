package com.alexisdamien22.servermanager.application;

public interface ApplicationLifecycleListener {

    void onStateChanged(
        String applicationId,
        String status
    );
}