let createState = {
    software: "paper",
    version: "",
    build: "",
    installPath: "servers/my-paper-server"
};

async function renderCreateApplication() {

    document.getElementById(
        "view"
    ).innerHTML = `

        <h1>
            Create Application
        </h1>

        <div class="card">

            <label>

                <label>

                    Profile

                    <select
                        id="profile">

                    </select>

                </label>

                <br><br>

                Minecraft Version

                <select
                    id="minecraftVersion"
                    onchange="versionChanged()">

                </select>

            </label>

            <br><br>

            <label>

                Build

                <select
                    id="build"
                    onchange="buildChanged()">

                </select>

            </label>

            <br><br>

            <label>

                Install Path

                <input
                    id="installPath"
                    value="${createState.installPath}">

            </label>

            <br><br>

            <button
                id="installButton"
                onclick="installPaper()">

                Install

            </button>

        </div>

    `;

    await loadVersions();
}

async function loadVersions() {

    try {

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

        if (versions.length === 0) {

            select.innerHTML = `
                <option>
                    No versions available
                </option>
            `;

            select.disabled = true;

            return;
        }

        createState.version =
            versions[0];

        await loadBuilds();

    } catch (error) {

        console.error(error);

        document.getElementById(
            "minecraftVersion"
        ).innerHTML = `
            <option>
                Failed to load versions
            </option>
        `;
    }
}

async function loadBuilds() {

    const buildSelect =
        document.getElementById(
            "build"
        );

    const installButton =
        document.getElementById(
            "installButton"
        );

    try {

        const builds =
            await getBuilds(
                createState.version
            );

        if (
            !builds ||
            builds.length === 0
        ) {

            buildSelect.innerHTML = `
                <option value="">
                    No builds available
                </option>
            `;

            buildSelect.disabled =
                true;

            installButton.disabled =
                true;

            createState.build = "";

            return;
        }

        buildSelect.disabled =
            false;

        installButton.disabled =
            false;

        buildSelect.innerHTML =
            builds.map(build => `

                <option
                    value="${build.build}">

                    ${build.build}

                </option>

            `).join("");

        createState.build =
            builds[0].build;

    } catch (error) {

        console.error(error);

        buildSelect.innerHTML = `
            <option value="">
                Failed to load builds
            </option>
        `;

        buildSelect.disabled = true;

        installButton.disabled = true;

        createState.build = "";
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

async function installPaper() {

    try {

        createState.installPath =
            document.getElementById(
                "installPath"
            ).value;

        const result =
            await createJob(
                1, // local host for now
                createState.profileId,
                {
                    minecraftVersion:
                        createState.version,

                    build:
                        createState.build,

                    installPath:
                        createState.installPath
                }
            );

        alert(
            "Installation job created (#"
            + result.id
            + ")"
        );

        navigate(
            "jobs"
        );

    } catch (error) {

        console.error(
            error
        );

        alert(
            "Failed creating installation job"
        );
    }
}

async function loadProfiles() {

    const profiles =
        await getProfiles();

    const paperProfiles =
        profiles.filter(
            profile =>
                profile.installer_slug === "paper"
        );

    const select =
        document.getElementById(
            "profile"
        );

    select.innerHTML =
        paperProfiles.map(profile => `

            <option
                value="${profile.id}">

                ${profile.name}

            </option>

        `).join("");

    if (paperProfiles.length > 0) {

        createState.profileId =
            paperProfiles[0].id;
    }
}