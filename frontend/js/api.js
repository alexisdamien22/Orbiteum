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

async function getProfiles() {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/profiles"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading profiles"
        );
    }

    return await response.json();
}

async function createJob(
    profileId,
    configuration
) {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/jobs",
            {
                method: "POST",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body: JSON.stringify({
                    profile_id: profileId,
                    installation_type:
                        "automatic",
                    configuration
                })
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed creating job"
        );
    }

    return await response.json();
}

async function createJob(
    hostId,
    profileId,
    configuration
) {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/jobs",
            {
                method: "POST",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body: JSON.stringify({
                    host_id: hostId,
                    profile_id: profileId,
                    installation_type:
                        "automatic",
                    configuration
                })
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed creating job"
        );
    }

    return await response.json();
}

async function createServer(server) {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/servers",
            {
                method: "POST",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body: JSON.stringify(server)
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed creating server"
        );
    }

    return await response.json();
}

async function getGames() {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/games"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading games"
        );
    }

    return await response.json();
}

async function getSoftware() {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/software"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading software"
        );
    }

    return await response.json();
}

async function getSoftwareById(
    id
) {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/software/"
            + id
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading software"
        );
    }

    return await response.json();
}

async function getSoftwareById(
    id
) {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/software/" + id
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading software"
        );
    }

    return await response.json();
}

async function getFieldOptions(
    softwareId,
    field,
    configuration = {}
) {

    const query =
        new URLSearchParams(
            configuration
        );

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/software/"
            + softwareId
            + "/options/"
            + field
            + "?"
            + query.toString()
        );

    if (!response.ok) {

        return [];
    }

    const text =
        await response.text();

    return JSON.parse(text);
}

async function getProfile(
    id
) {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/profiles/"
            + id
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading profile"
        );
    }

    return await response.json();
}