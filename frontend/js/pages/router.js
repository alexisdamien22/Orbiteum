async function navigate(
    targetPage,
    params = {}
) {

    window.page =
        targetPage;
    window.pageParams =
        params;

    switch (targetPage) {

        case "overview":
            await renderOverview();
            break;

        case "applications":
            await renderApplications();
            break;

        case "create-app":
            await renderCreateApplication();
            break;

        case "jobs":
            await renderJobs();
            break;

        case "hosts":
            await renderHosts();
            break;

        case "create-host":
            await renderCreateHost();
            break;

        case "host":
            await renderHost(
                params.id
            );
            break;

        case "edit-host":
            await renderEditHost(
                params.id
            );
            break;
    }

    document.getElementById(
        "title"
    ).textContent =
        targetPage;
}