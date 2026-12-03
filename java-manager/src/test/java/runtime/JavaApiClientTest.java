package runtime;

import com.alexisdamien22.servermanager.runtime.platform.PlatformDetector;
import com.alexisdamien22.servermanager.runtime.platform.RuntimePlatform;
import com.alexisdamien22.servermanager.runtime.providers.ProviderBinary;
import com.alexisdamien22.servermanager.runtime.providers.ProviderRelease;
import com.alexisdamien22.servermanager.runtime.providers.java.JavaApiClient;
import org.junit.jupiter.api.Test;

import java.util.List;

import static org.junit.jupiter.api.Assertions.*;

class JavaApiClientTest {

    @Test
    void shouldRetrieveVersions()
        throws Exception {

        JavaApiClient client =
            new JavaApiClient();

        List<ProviderRelease> versions =
            client.getVersions();

        assertFalse(
            versions.isEmpty()
        );
    }

    @Test
    void shouldRetrieveLtsVersions()
        throws Exception {

        JavaApiClient client =
            new JavaApiClient();

        List<ProviderRelease> versions =
            client.getLtsVersions();

        assertFalse(
            versions.isEmpty()
        );
    }

    @Test
    void shouldBuildBinaryDownloadUrl() {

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

        assertTrue(
            binary.getDownloadUrl()
                .contains(
                    "/binary/latest/25/"
                )
        );
    }
}