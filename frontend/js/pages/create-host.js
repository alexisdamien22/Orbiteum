let hostState = {

    type: null,

    connectionType: null,

    name: "",

    hostname: ""
};

async function renderCreateHost() {

    document.getElementById(
        "view"
    ).innerHTML = `

        <h1>
            Create Host
        </h1>

        <h3>
            Host Type
        </h3>

        <button
            onclick="
                selectHostType(
                    'local'
                )
            ">

            Local

        </button>

        <button
            onclick="
                selectHostType(
                    'remote'
                )
            ">

            Remote

        </button>

        <div
            id="hostWizard">
        </div>

    `;
}

function selectHostType(
    type
) {

    hostState.type =
        type;

    if (
        type === "local"
    ) {

        hostState.connectionType =
            "local";

        renderLocalHostForm();
    }

    else {

        renderRemoteHostForm();
    }
}

function renderLocalHostForm() {

    document.getElementById(
        "hostWizard"
    ).innerHTML = `

        <label>

            Host Name

            <input
                id="hostName">

        </label>

        <br><br>

        <button
            onclick="
                createLocalHost()
            ">

            Create Host

        </button>

    `;
}