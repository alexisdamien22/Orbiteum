package runtime;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.runtime.platform.PlatformDetector;
import com.alexisdamien22.servermanager.runtime.platform.RuntimePlatform;
import com.alexisdamien22.servermanager.runtime.providers.ProviderBinary;
import com.alexisdamien22.servermanager.runtime.providers.java.JavaApiClient;
import com.alexisdamien22.servermanager.runtime.providers.java.JavaProvider;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class JavaProviderTest {

    @Test
    void shouldResolveJava21()
        throws Exception {

        JavaProvider provider =
            new JavaProvider();

        RuntimeInfo runtime =
            provider.resolve(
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
    void shouldReturnNullWhenVersionMissing()
        throws Exception {

        JavaProvider provider =
            new JavaProvider();

        RuntimeInfo runtime =
            provider.resolve(
                new RuntimeRequirement(
                    "java",
                    999
                )
            );

        assertNull(
            runtime
        );
    }

    @Test
    void shouldRetrieveBinary() {

        JavaApiClient client =
            new JavaApiClient();

        RuntimePlatform platform =
            new PlatformDetector()
                .detect();

        ProviderBinary binary =
            client.getLatestBinary(
                25,
                platform
            );

        assertNotNull(
            binary
        );

        assertNotNull(
            binary.getDownloadUrl()
        );
    }
}