package runtime;

import com.alexisdamien22.servermanager.runtime.java.JavaRelease;
import com.alexisdamien22.servermanager.runtime.java.JavaApiClient;

import org.junit.jupiter.api.Test;

import java.util.List;

import static org.junit.jupiter.api.Assertions.*;

class JavaApiClientTest {

    @Test
    void shouldRetrieveVersions()
            throws Exception {

        JavaApiClient client =
            new JavaApiClient();

        List<JavaRelease> versions =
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

        List<JavaRelease> versions =
            client.getLtsVersions();

        assertFalse(
                versions.isEmpty()
        );
    }
}