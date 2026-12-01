package com.alexisdamien22.servermanager.installer;

public interface Installer {

    void install(
        InstallationContext context)
        throws Exception;
}