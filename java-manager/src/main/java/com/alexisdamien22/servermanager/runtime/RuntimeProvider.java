package com.alexisdamien22.servermanager.runtime;

public interface RuntimeProvider {

    RuntimeInfo install(
        RuntimeRequirement requirement)
        throws Exception;
}