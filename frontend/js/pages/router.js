async function navigate(targetPage) {

    window.page = targetPage;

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
    }

    document.getElementById(
        "title"
    ).textContent =
        targetPage;
}