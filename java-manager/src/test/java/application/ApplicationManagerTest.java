package application;

import static org.junit.jupiter.api.Assertions.assertNotNull;
import static org.junit.jupiter.api.Assertions.assertNull;
import static org.junit.jupiter.api.Assertions.assertTrue;

import java.util.List;

import org.junit.jupiter.api.Test;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.config.ApplicationConfig;

public class ApplicationManagerTest {
    @Test
        void shouldStartApplication()
                throws Exception {

        ApplicationConfig config =
                new ApplicationConfig();

        config.setId("test");
        config.setName("Test");

        config.setWorkingDirectory("/tmp");

        config.setStartupCommand(
                List.of("sleep", "5")
        );

        ApplicationManager manager =
            new ApplicationManager();

        manager.startApplication(config);

        assertTrue(
                manager.isRunning("test")
        );

        manager.stopApplication("test");
    }

    @Test
    void shouldRegisterApplication() {

        ApplicationManager manager =
            new ApplicationManager();

        ApplicationConfig config =
            new ApplicationConfig();

        config.setId(
            "paper-test"
        );

        manager.registerApplication(
            config
        );

        assertNotNull(
            manager.getConfiguredApplication(
                "paper-test"
            )
        );
    }

    @Test
    void shouldUnregisterApplication() {

        ApplicationManager manager =
            new ApplicationManager();

        ApplicationConfig application =
            new ApplicationConfig();

        application.setId(
            "paper-test"
        );

        manager.registerApplication(
            application
        );

        manager.unregisterApplication(
            "paper-test"
        );

        assertNull(
            manager.getConfiguredApplication(
                "paper-test"
            )
        );
    }
}
