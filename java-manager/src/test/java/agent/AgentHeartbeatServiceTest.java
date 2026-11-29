package agent;

import com.alexisdamien22.servermanager.agent.AgentClient;
import com.alexisdamien22.servermanager.agent.AgentHeartbeatService;
import com.alexisdamien22.servermanager.agent.AgentInfo;

import org.junit.jupiter.api.Test;

import java.util.concurrent.atomic.AtomicInteger;

import static org.junit.jupiter.api.Assertions.assertEquals;
import static org.junit.jupiter.api.Assertions.assertTrue;

class AgentHeartbeatServiceTest {

    @Test
    void shouldSendHeartbeats()
            throws Exception {

        AtomicInteger counter =
                new AtomicInteger();

        AgentClient client =
                agentInfo ->
                        counter.incrementAndGet();

        AgentHeartbeatService service =
                new AgentHeartbeatService(
                        client,
                        new AgentInfo(
                                1L,
                                "token"
                        ),
                        1
                );

        service.start();

        Thread.sleep(
                2500
        );

        service.stop();

        assertTrue(
                counter.get() >= 2
        );
    }

    @Test
    void shouldStopHeartbeat()
            throws Exception {

        AtomicInteger counter =
                new AtomicInteger();

        AgentClient client =
                agentInfo ->
                        counter.incrementAndGet();

        AgentHeartbeatService service =
                new AgentHeartbeatService(
                        client,
                        new AgentInfo(
                                1L,
                                "token"
                        ),
                        1
                );

        service.start();

        Thread.sleep(
                2500
        );

        service.stop();

        int valueAfterStop =
                counter.get();

        Thread.sleep(
                2500
        );

        assertEquals(
                valueAfterStop,
                counter.get()
        );
    }

    @Test
    void shouldResumeHeartbeat()
            throws Exception {

        AtomicInteger counter =
                new AtomicInteger();

        AgentClient client =
                agentInfo ->
                        counter.incrementAndGet();

        AgentHeartbeatService firstService =
                new AgentHeartbeatService(
                        client,
                        new AgentInfo(
                                1L,
                                "token"
                        ),
                        1
                );

        firstService.start();

        Thread.sleep(
                2000
        );

        firstService.stop();

        int countAfterStop =
                counter.get();

        AgentHeartbeatService secondService =
                new AgentHeartbeatService(
                        client,
                        new AgentInfo(
                                1L,
                                "token"
                        ),
                        1
                );

        secondService.start();

        Thread.sleep(
                2000
        );

        secondService.stop();

        assertTrue(
                counter.get()
                        > countAfterStop
        );
    }
}