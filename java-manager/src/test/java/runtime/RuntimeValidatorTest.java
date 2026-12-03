package runtime;

import com.alexisdamien22.servermanager.runtime.RuntimeInfo;
import com.alexisdamien22.servermanager.runtime.RuntimeValidator;
import org.junit.jupiter.api.Test;

import java.nio.file.Path;

import static org.junit.jupiter.api.Assertions.*;

class RuntimeValidatorTest {

    @Test
    void shouldValidateSystemJava()
        throws Exception {

        RuntimeInfo runtime =
            new RuntimeInfo(
                "java",
                21,
                Path.of("."),
                Path.of(
                    System.getProperty(
                        "java.home"
                    ),
                    "bin",
                    "java"
                )
            );

        RuntimeValidator validator =
            new RuntimeValidator();

        assertDoesNotThrow(
            () -> validator.validate(
                runtime
            )
        );
    }
}