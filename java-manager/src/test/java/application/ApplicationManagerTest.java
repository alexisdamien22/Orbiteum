package application;

import static org.junit.jupiter.api.Assertions.assertNotNull;
import static org.junit.jupiter.api.Assertions.assertNull;
import static org.junit.jupiter.api.Assertions.assertTrue;

import java.util.List;

import org.junit.jupiter.api.Test;

import com.alexisdamien22.servermanager.application.ApplicationManager;
import com.alexisdamien22.servermanager.config.ApplicationConfig;
import com.alexisdamien22.servermanager.config.ManagerConfig;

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

        ManagerConfig managerConfig =
            new ManagerConfig();

        managerConfig.setApplications(
            List.of(config)
        );

        ApplicationManager manager =
            new ApplicationManager(
                managerConfig
            );

        manager.startApplication(config);

        assertTrue(
                manager.isRunning("test")
        );

        manager.stopApplication("test");
    }

    @Test
    void shouldRegisterApplication() {

        ManagerConfig managerConfig =
            new ManagerConfig();

        ApplicationManager manager =
            new ApplicationManager(
                managerConfig
            );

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

        ManagerConfig config =
            new ManagerConfig();

        ApplicationManager manager =
            new ApplicationManager(
                config
            );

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
