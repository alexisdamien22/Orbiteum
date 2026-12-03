package runtime;

import com.alexisdamien22.servermanager.runtime.providers.java.JavaApiClient;
import com.alexisdamien22.servermanager.runtime.providers.ProviderRelease;
import org.junit.jupiter.api.Test;

import java.util.List;

import static org.junit.jupiter.api.Assertions.assertFalse;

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
    void shouldDumpJava25Assets()
        throws Exception {

        JavaApiClient client =
            new JavaApiClient();

        client.dumpAssets(
            25
        );
    }
}