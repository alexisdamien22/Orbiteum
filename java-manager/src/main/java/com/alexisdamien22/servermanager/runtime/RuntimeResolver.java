package com.alexisdamien22.servermanager.runtime;

public interface RuntimeResolver {

    RuntimeInfo resolve(
            RuntimeRequirement requirement)
            throws Exception;
}