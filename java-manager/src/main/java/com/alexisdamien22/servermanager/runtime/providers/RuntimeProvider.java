package com.alexisdamien22.servermanager.runtime.providers;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;

import java.util.List;

public interface RuntimeProvider {

    String getType();

    RuntimeInfo resolve(
        RuntimeRequirement requirement)
        throws Exception;

    RuntimeInfo install(
        RuntimeRequirement requirement)
        throws Exception;

    List<ProviderRelease> getVersions()
        throws Exception;
}