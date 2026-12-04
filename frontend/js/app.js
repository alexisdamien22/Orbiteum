window.page = "overview";

navigate("overview");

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