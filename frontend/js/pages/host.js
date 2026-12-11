async function renderHost(
    hostId
) {

    const host =
        await getHost(
            hostId
        );

    document.getElementById(
        "view"
    ).innerHTML = `
        <h1>

            ${host.name}

        </h1>

        <div class="card">

            <h3>
                General
            </h3>

            <strong>
                Status:
            </strong>

            ${host.status}

            <br><br>

            <strong>
                Type:
            </strong>

            ${host.type}

            <br>

            <strong>
                Connection:
            </strong>

            ${host.connection_type}

            <br><br>

            <strong>
                Hostname:
            </strong>

            ${host.hostname}

            <br>

            <strong>
                IP Address:
            </strong>

            ${host.ip_address || "-"}

            <br><br>

            <strong>
                Operating System:
            </strong>

            ${host.operating_system || "-"}

            <br>

            <strong>
                Architecture:
            </strong>

            ${host.architecture || "-"}

            <br><br>

            <strong>
                SSH Port:
            </strong>

            ${host.ssh_port || "-"}

            <br><br>

            <strong>
                Agent URL:
            </strong>

            ${host.agent_url || "-"}

            <br><br>

            <strong>
                Created:
            </strong>

            ${host.created_at}

            <br>

            <strong>
                Updated:
            </strong>

            ${host.updated_at}

        </div>

        <br>

        <button
            onclick="
                navigate(
                    'hosts'
                )
            ">

            Back

        </button>

        <button
            onclick="
                navigate(
                    'edit-host',
                    {
                        id: ${host.id}
                    }
                )
            ">

            Edit

        </button>

        <button
            onclick="
                runHostCheck(
                    ${host.id}
                )
            ">

            Check Connectivity

        </button>

        <button
            onclick="
                renderMigrateHost(
                    ${host.id}
                )
            ">

            Migrate Servers

        </button>

        <button
            onclick="
                destroyHost(
                    ${host.id}
                )
            ">

            Delete

        </button>

    `;
}

async function destroyHost(
    hostId
) {

    const confirmed =
        confirm(
            "Delete this host ?"
        );

    if (
        !confirmed
    ) {

        return;
    }

    try {

        await deleteHost(
            hostId
        );

        await navigate(
            "hosts"
        );

    } catch (error) {

        console.error(
            error
        );

        alert(
            "Failed deleting host"
        );
    }
}

async function runHostCheck(
    hostId
) {

    try {

        const result =
            await checkHost(
                hostId
            );

        alert(
            "Host status: "
            + result.status
        );

        await renderHost(
            hostId
        );

    } catch (error) {

        console.error(
            error
        );

        alert(
            "Failed checking host"
        );
    }
}