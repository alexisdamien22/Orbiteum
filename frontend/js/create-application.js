let createState = {
    gameId: null,
    softwareId: null,

    profileId: null,

    configuration: {}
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

            <h3>Installation Profile</h3>

                <div id="profileContainer">
            </div>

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
    createState.configuration = {};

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

    const software =
        await getSoftwareById(
            softwareId
        );

    const schema =
        software.metadata.schema;

    await renderSchema(
        schema
    );

    await loadProfiles(
        softwareSlug
    );

    await selectProfile(
        null
    );

    document.getElementById(
        "installButton"
    ).disabled = false;
}

async function selectProfile(
    profileId
) {

    createState.profileId =
        profileId;

    const software =
        await getSoftwareById(
            createState.softwareId
        );

    const schema =
        software.metadata.schema;

    if (
        profileId === null
    ) {
        createState.configuration =
            {};

        await populateSchema(
            schema
        );

        for (
            const field
            of schema.fields
        ) {
            if (
                field.dependsOn
            ) {
                await updateDependentFields(
                    field.dependsOn
                );
            }
        }

        return;
    }

    const profile =
        await getProfile(
            profileId
        );

    createState.configuration =
    {
        ...(profile.configuration || {})
    };

    await populateSchema(
        schema
    );

    for (
        const field
        of schema.fields
    ) {

        if (
            !field.dependsOn
        ) {

            continue;
        }

        await updateDependentFields(
            field.dependsOn
        );
    }

    for (
        const [key, value]
        of Object.entries(
            createState.configuration
        )
    ) {

        const element =
            document.getElementById(
                key
            );

        if (element) {

            element.value =
                value;
        }
    }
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

    const container =
        document.getElementById(
            "profileContainer"
        );

    container.innerHTML = `
        <button
            onclick="selectProfile(null)">

            Custom

        </button>

        ${matching.map(profile => `
            <button
                onclick="
                    selectProfile(
                        ${profile.id}
                    )
                ">

                ${profile.name}

            </button>
        `).join("")}
    `;
}

async function installApplication() {

    try {

        const installPath =
            createState.configuration.installPath;

        const result =
            await createServer({

                host_id: 1,

                name:
                    createState.configuration.name,

                game_id:
                    createState.gameId,

                profile_id:
                    createState.profileId,

                configuration:
                    createState.configuration,

                install_path:
                    installPath,

                config_path:
                    installPath,

                software_id:
                    createState.softwareId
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
            field.type === "text"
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

        if (
            field.type === "path"
        ) {

            html += `
                <label>

                    ${field.label}

                    <input
                        id="${field.name}"
                        type="text"
                        value="${createState.configuration[
                field.name
                ] || ""
                }"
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

        if (
            createState.configuration[
            field.name
            ] == null
        ) {

            createState.configuration[
                field.name
            ] = first;
        }

        if (
            createState.configuration[
            field.name
            ] != null
        ) {

            select.value =
                createState.configuration[
                field.name
                ];
        }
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

        if (
            createState.configuration[
            field.name
            ] == null
        ) {

            createState.configuration[
                field.name
            ] = first;
        }

        if (
            createState.configuration[
            field.name
            ] != null
        ) {

            select.value =
                createState.configuration[
                field.name
                ];
        }
    }
}