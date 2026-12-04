const API_URL = "http://localhost:9000";

async function getApplications() {

    const response =
        await fetch(
            API_URL + "/applications"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading applications"
        );
    }

    return await response.json();
}

async function getCatalog() {

    const response =
        await fetch(
            API_URL + "/catalog"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading catalog"
        );
    }

    return await response.json();
}

async function startApplication(id) {

    const response =
        await fetch(
            API_URL
            + "/applications/start?id="
            + encodeURIComponent(id),
            {
                method: "POST"
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed starting application"
        );
    }
}

async function stopApplication(id) {

    const response =
        await fetch(
            API_URL
            + "/applications/stop?id="
            + encodeURIComponent(id),
            {
                method: "POST"
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed stopping application"
        );
    }
}

async function restartApplication(id) {

    const response =
        await fetch(
            API_URL
            + "/applications/restart?id="
            + encodeURIComponent(id),
            {
                method: "POST"
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed restarting application"
        );
    }
}

async function getMinecraftVersions() {

    const response =
        await fetch(
            API_URL +
            "/catalog/paper/versions"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading versions"
        );
    }

    return await response.json();
}

async function getBuilds(
    minecraftVersion
) {

    const response =
        await fetch(
            API_URL
            + "/catalog/paper/"
            + minecraftVersion
            + "/builds"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading builds"
        );
    }

    return await response.json();
}