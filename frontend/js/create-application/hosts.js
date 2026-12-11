async function loadHosts() {

    const hosts =
        await getHosts();

    const container =
        document.getElementById(
            "hostContainer"
        );

    if (
        hosts.length === 0
    ) {

        container.innerHTML = `
            <div class="warning">

                No hosts available.

                <br><br>

                Please configure a host
                before creating applications.

                <br><br>

                <button
                    onclick="navigate('hosts')">

                    Configure Host

                </button>

            </div>
        `;

        createState.hostId =
            null;

        document.getElementById(
            "installButton"
        ).disabled = true;

        return;
    }

    container.innerHTML =
        hosts.map(host => `
            <button
                onclick="
                    selectHost(
                        ${host.id}
                    )
                ">

                ${host.name}

            </button>
        `).join("");

    await selectHost(
        hosts[0].id
    );

    document.getElementById(
        "installButton"
    ).disabled = false;
}

async function selectHost(
    hostId
) {

    createState.hostId =
        hostId;
}