package runtime;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.runtime.java.JavaRuntimeResolver;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class JavaRuntimeResolverTest {

    @Test
    void shouldAcceptJava21Requirement()
            throws Exception {

        JavaRuntimeResolver resolver =
                new JavaRuntimeResolver();

        RuntimeRequirement requirement =
                new RuntimeRequirement(
                        "java",
                        21
                );

        assertDoesNotThrow(
                () -> resolver.resolve(
                        requirement
                )
        );
    }

    @Test
    void shouldReturnNullWhenVersionIsTooOld()
        throws Exception {

        JavaRuntimeResolver resolver =
            new JavaRuntimeResolver();

        RuntimeRequirement requirement =
            new RuntimeRequirement(
                "java",
                999
            );

        RuntimeInfo runtime =
            resolver.resolve(
                requirement
            );

        assertNull(
            runtime
        );
    }
}