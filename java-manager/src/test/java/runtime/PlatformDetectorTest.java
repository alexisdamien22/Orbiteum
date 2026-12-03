package runtime;

import com.alexisdamien22.servermanager.runtime.platform.PlatformDetector;
import com.alexisdamien22.servermanager.runtime.platform.RuntimePlatform;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class PlatformDetectorTest {

    @Test
    void shouldDetectPlatform() {

        PlatformDetector detector =
            new PlatformDetector();

        RuntimePlatform platform =
            detector.detect();

        assertNotNull(
            platform
        );

        assertNotNull(
            platform.getOperatingSystem()
        );

        assertNotNull(
            platform.getArchitecture()
        );
    }

    @Test
    void shouldDetectSupportedOperatingSystem() {

        PlatformDetector detector =
            new PlatformDetector();

        RuntimePlatform platform =
            detector.detect();

        assertTrue(
            platform.getOperatingSystem()
                .name()
                .matches(
                    "LINUX|WINDOWS|MAC"
                )
        );
    }

    @Test
    void shouldDetectSupportedArchitecture() {

        PlatformDetector detector =
            new PlatformDetector();

        RuntimePlatform platform =
            detector.detect();

        assertTrue(
            platform.getArchitecture()
                .name()
                .matches(
                    "X64|AARCH64"
                )
        );
    }
}