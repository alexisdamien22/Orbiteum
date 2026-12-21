package com.alexisdamien22.servermanager.installer;

import com.alexisdamien22.servermanager.config.ApplicationConfig;

public interface Installer {

    ApplicationConfig install(
        InstallationContext context
    ) throws Exception;
}