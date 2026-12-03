package runtime;

import com.alexisdamien22.servermanager.runtime.RuntimeRequirement;
import com.alexisdamien22.servermanager.installer.minecraft.paper.PaperRuntimeRequirementResolver;
import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.assertEquals;

class PaperRuntimeRequirementResolverTest {

    @Test
    void shouldRequireJava21For12110() {

        PaperRuntimeRequirementResolver resolver =
                new PaperRuntimeRequirementResolver();

        RuntimeRequirement requirement =
                resolver.resolve(
                        "1.21.10"
                );

        assertEquals(
                21,
                requirement.getMinimumVersion()
        );
    }

    @Test
    void shouldRequireJava25For263() {

        PaperRuntimeRequirementResolver resolver =
                new PaperRuntimeRequirementResolver();

        RuntimeRequirement requirement =
                resolver.resolve(
                        "26.3"
                );

        assertEquals(
                25,
                requirement.getMinimumVersion()
        );
    }
}