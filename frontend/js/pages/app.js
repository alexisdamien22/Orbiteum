window.page = "overview";

async function initializeApplication() {

    try {

        const apiOrigin =
            document.querySelector(
                'meta[name="api-origin"]'
            ).content;

        await loadFrontendConfig(
            apiOrigin + "/api/frontend-config"
        );

        console.log(
            "Orbiteum configuration loaded"
        );

        await navigate(
            "overview"
        );

    } catch (error) {

        console.error(
            "Orbiteum initialization failed:",
            error
        );

        document.getElementById(
            "view"
        ).textContent =
            "Unable to connect to Orbiteum API.";
    }
}

initializeApplication();

setInterval(
    refreshCurrentPage,
    5000
);

async function refreshCurrentPage() {

    switch (page) {

        case "overview":
            await renderOverview();
            break;

        case "applications":
            await renderApplications();
            break;
    }
}