let API_URL = null;
let MANAGER_URL = null;

async function loadFrontendConfig(
    endpoint
) {

    const response =
        await fetch(
            endpoint,
            {
                cache: "no-store"
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading frontend configuration"
        );
    }

    const configuration =
        await response.json();

    if (
        !configuration.apiUrl ||
        !configuration.managerUrl
    ) {

        throw new Error(
            "Invalid frontend configuration"
        );
    }

    API_URL =
        configuration.apiUrl.replace(/\/+$/, "");

    MANAGER_URL =
        configuration.managerUrl.replace(/\/+$/, "");
}

async function getApplications() {

    const response =
        await fetch(
            MANAGER_URL + "/applications"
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
            MANAGER_URL + "/catalog"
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
            MANAGER_URL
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
            MANAGER_URL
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
            MANAGER_URL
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

async function getProfiles() {

    const response =
        await fetch(
            API_URL + "/api/profiles"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading profiles"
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
            API_URL + "/api/jobs",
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
            API_URL + "/api/servers",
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
            API_URL + "/api/games"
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
            API_URL + "/api/software"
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
            API_URL + "/api/software/"
            + id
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
            API_URL + "/api/software/"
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
            API_URL + "/api/profiles/"
            + id
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading profile"
        );
    }

    return await response.json();
}

async function getHosts() {

    const response =
        await fetch(
            API_URL + "/api/hosts"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading hosts"
        );
    }

    return await response.json();
}

async function createHost(
    payload
) {

    const response =
        await fetch(
            API_URL + "/api/hosts",
            {
                method: "POST",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body:
                    JSON.stringify(
                        payload
                    )
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed creating host"
        );
    }

    return await response.json();
}

async function getHost(
    id
) {

    const response =
        await fetch(
            API_URL +
            "/api/hosts/" +
            id
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading host"
        );
    }

    return await response.json();
}

async function updateHost(
    id,
    host
) {

    const response =
        await fetch(
            API_URL
            + "/api/hosts/"
            + id,
            {
                method: "PUT",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body:
                    JSON.stringify(
                        host
                    )
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed updating host"
        );
    }

    return await response.json();
}

async function deleteHost(
    id
) {

    const response =
        await fetch(
            API_URL
            + "/api/hosts/"
            + id,
            {
                method: "DELETE"
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed deleting host"
        );
    }

    return await response.json();
}

async function checkHost(
    id
) {

    const response =
        await fetch(
            API_URL
            + "/api/hosts/"
            + id
            + "/check",
            {
                method: "GET"
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed checking host"
        );
    }

    return await response.json();
}

async function migrateHostServers(
    sourceHostId,
    targetHostId
) {

    const response =
        await fetch(
            API_URL
            + "/api/hosts/"
            + sourceHostId
            + "/migrate",
            {
                method: "POST",

                headers: {
                    "Content-Type":
                        "application/json"
                },

                body:
                    JSON.stringify({
                        target_host_id:
                            targetHostId
                    })
            }
        );

    if (!response.ok) {

        throw new Error(
            "Failed migrating servers"
        );
    }

    return await response.json();
}
