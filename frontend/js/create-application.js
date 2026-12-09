let createState = {
    gameId: null,
    softwareId: null,
    softwareSlug: null,
    profileId: null,

    configuration: {},

    installPath: "servers/my-server"
};

async function renderCreateApplication() {

    document.getElementById(
        "view"
    ).innerHTML = `
        <h1>
            Create Application
        </h1>

        <div class="card">

            <h3>Game</h3>

            <div id="gameContainer">
            </div>

            <br>

            <h3>Software</h3>

            <div id="softwareContainer">
            </div>

            <br>

            <h3>Profile</h3>

            <select id="profile">
                <option>
                    Select software first
                </option>
            </select>

            <br><br>

            <div
                id="softwareOptions"
                style="display:none">
            </div>

            <br>

            <button
                id="installButton"
                onclick="installApplication()"
                disabled>

                Install

            </button>

        </div>
    `;

    await loadGames();
}

async function loadGames() {

    const games =
        await getGames();

    const container =
        document.getElementById(
            "gameContainer"
        );

    container.innerHTML =
        games.map(game => `
            <button
                onclick="selectGame(
                    ${game.id}
                )">

                ${game.name}

            </button>
        `).join("");
}

async function selectGame(
    gameId
) {

    createState.gameId =
        gameId;

    createState.softwareId = null;
    createState.profileId = null;

    document.getElementById(
        "softwareOptions"
    ).style.display = "none";

    const software =
        await getSoftware();

    const matching =
        software.filter(
            item =>
                item.game_id === gameId
        );

    const container =
        document.getElementById(
            "softwareContainer"
        );

    container.innerHTML =
        matching.map(item => `
            <button
                onclick="
                    selectSoftware(
                        ${item.id},
                        '${item.slug}'
                    )
                ">

                ${item.name}

            </button>
        `).join("");
}

async function selectSoftware(
    softwareId,
    softwareSlug
) {

    createState.softwareId =
        softwareId;

    createState.softwareSlug =
        softwareSlug;

    await loadProfiles(
        softwareSlug
    );

    const software =
        await getSoftwareById(
            softwareId
        );

    const schema =
        software.metadata.schema;

    await renderSchema(
        schema
    );

    await populateSchema(
        schema
    );

    document.getElementById(
        "installButton"
    ).disabled = false;
}

async function loadProfiles(
    softwareSlug
) {

    const profiles =
        await getProfiles();

    const matching =
        profiles.filter(
            profile =>
                profile.installer_slug === softwareSlug
        );

    const select =
        document.getElementById(
            "profile"
        );

    select.innerHTML =
        matching.map(profile => `
            <option
                value="${profile.id}">

                ${profile.name}

            </option>
        `).join("");

    if (
        matching.length > 0
    ) {

        createState.profileId =
            matching[0].id;

        select.onchange = () => {

            createState.profileId =
                Number(
                    select.value
                );
        };
    }
}

async function loadVersions() {

    const versions =
        await getMinecraftVersions();

    const select =
        document.getElementById(
            "minecraftVersion"
        );

    select.innerHTML =
        versions.map(version => `
            <option
                value="${version}">
                ${version}
            </option>
        `).join("");

    if (
        versions.length > 0
    ) {

        createState.version =
            versions[0];

        await loadBuilds();
    }
}

async function loadBuilds() {

    const builds =
        await getBuilds(
            createState.version
        );

    const select =
        document.getElementById(
            "build"
        );

    select.innerHTML =
        builds.map(build => `
            <option
                value="${build.build}">
                ${build.build}
            </option>
        `).join("");

    if (
        builds.length > 0
    ) {

        createState.build =
            builds[0].build;
    }
}

async function versionChanged() {

    createState.version =
        document.getElementById(
            "minecraftVersion"
        ).value;

    await loadBuilds();
}

function buildChanged() {

    createState.build =
        document.getElementById(
            "build"
        ).value;
}

async function installApplication() {

    try {

        const installPath =
            createState.configuration.installPath;

        const result =
            await createServer({

                host_id: 1,

                game_id:
                    createState.gameId,

                profile_id:
                    createState.profileId,

                name:
                    "New Application",

                internal_port: 25565,

                public_port: 25565,

                install_path:
                    installPath,

                config_path:
                    installPath
            });

        alert(
            "Server #"
            + result.server_id
            + "\nJob #"
            + result.job_id
        );

        navigate(
            "jobs"
        );

    } catch (error) {

        console.error(
            error
        );

        alert(
            "Failed creating application"
        );
    }
}

async function renderSchema(
    schema
) {

    const container =
        document.getElementById(
            "softwareOptions"
        );

    container.style.display =
        "block";

    let html = "";

    for (
        const field
        of schema.fields
    ) {

        if (
            field.type === "select"
        ) {

            html += `
                <label>

                    ${field.label}

                    <select
                        id="${field.name}"
                        onchange="
                            fieldChanged(
                                '${field.name}',
                                this.value
                            )
                        ">
                    </select>

                </label>

                <br><br>
            `;
        }

        if (
            field.type === "path"
        ) {

            html += `
                <label>

                    ${field.label}

                    <input
                        id="${field.name}"
                        type="text"
                        onchange="
                            fieldChanged(
                                '${field.name}',
                                this.value
                            )
                        ">

                </label>

                <br><br>
            `;
        }
    }

    container.innerHTML =
        html;
}

async function populateSchema(
    schema
) {

    for (
        const field
        of schema.fields
    ) {

        if (
            field.type !== "select"
        ) {

            continue;
        }

        const options =
            await getFieldOptions(
                createState.softwareId,
                field.name,
                createState.configuration
            );

        const select =
            document.getElementById(
                field.name
            );

        if (
            !options ||
            options.length === 0
        ) {

            select.innerHTML = `
                <option value="">
                    No options available
                </option>
            `;

            select.disabled = true;

            createState.configuration[
                field.name
            ] = null;

            continue;
        }

        select.disabled = false;

        select.innerHTML =
            options.map(option => {

                const value =
                    typeof option === "object"
                        ? option.build
                        : option;

                return `
                    <option value="${value}">
                        ${value}
                    </option>
                `;

            }).join("");

        const first =
            typeof options[0] === "object"
                ? options[0].build
                : options[0];

        createState.configuration[
            field.name
        ] = first;
    }
}

async function fieldChanged(
    name,
    value
) {

    createState.configuration[
        name
    ] = value;

    await updateDependentFields(
        name
    );
}

async function updateDependentFields(
    changedField
) {

    const software =
        await getSoftwareById(
            createState.softwareId
        );

    const schema =
        software.metadata.schema;

    for (
        const field
        of schema.fields
    ) {

        if (
            field.dependsOn !== changedField
        ) {

            continue;
        }

        const options =
            await getFieldOptions(
                createState.softwareId,
                field.name,
                createState.configuration
            );

        const select =
            document.getElementById(
                field.name
            );

        if (
            !options ||
            options.length === 0
        ) {

            select.innerHTML = `
                <option value="">
                    No builds available
                </option>
            `;

            select.disabled = true;

            createState.configuration[
                field.name
            ] = null;

            continue;
        }

        select.disabled = false;

        select.innerHTML =
            options.map(option => {

                const value =
                    typeof option === "object"
                        ? option.build
                        : option;

                return `
                    <option value="${value}">
                        ${value}
                    </option>
                `;

            }).join("");

        const first =
            typeof options[0] === "object"
                ? options[0].build
                : options[0];

        createState.configuration[
            field.name
        ] = first;
    }
}