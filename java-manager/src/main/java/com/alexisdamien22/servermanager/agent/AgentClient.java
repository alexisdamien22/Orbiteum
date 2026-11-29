package com.alexisdamien22.servermanager.agent;

public interface AgentClient {

    void heartbeat(
            AgentInfo agentInfo)
            throws Exception;
}