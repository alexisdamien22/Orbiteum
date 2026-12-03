package runtime;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeManager;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class RuntimeManagerTest {

    @Test
    void shouldResolveRuntime()
        throws Exception {

        RuntimeManager manager =
            new RuntimeManager();

        RuntimeInfo runtime =
            manager.resolve(
                new RuntimeRequirement(
                    "java",
                    21
                )
            );

        assertNotNull(
            runtime
        );
    }

    @Test
    void shouldInstallRuntimeWhenMissing()
        throws Exception {

        RuntimeManager manager =
            new RuntimeManager();

        RuntimeInfo runtime =
            manager.resolve(
                new RuntimeRequirement(
                    "java",
                    25
                )
            );

        assertNotNull(
            runtime
        );

        assertEquals(
            25,
            runtime.getVersion()
        );
    }
}