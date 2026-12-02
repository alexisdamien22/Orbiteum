package runtime;

import com.alexisdamien22.servermanager.runtime.java.JavaRuntimeProvider;
import com.alexisdamien22.servermanager.runtime.RuntimeInstaller;
import com.alexisdamien22.servermanager.runtime.RuntimeRegistry;
import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class RuntimeInstallerTest {

    @Test
    void shouldInstallRuntime()
        throws Exception {

        RuntimeInstaller installer =
            new RuntimeInstaller(
                new RuntimeRegistry(),
                new JavaRuntimeProvider()
            );

        RuntimeInfo runtime =
            installer.ensureInstalled(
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