package catalog;

import com.alexisdamien22.servermanager.catalog.CatalogService;

import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

public class CatalogServiceTest {

    @Test
    void shouldReturnPaperVersions()
            throws Exception {

        CatalogService service =
                new CatalogService();

        assertFalse(
                service.getVersions(
                        "paper"
                ).isEmpty()
        );
    }

    @Test
    void shouldReturnPaperBuilds()
            throws Exception {

        CatalogService service =
                new CatalogService();

        assertFalse(
                service.getBuilds(
                        "paper",
                        "1.21.10"
                ).isEmpty()
        );
    }
}