async function renderEditHost(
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

            Edit Host

        </h1>

        <div class="card">

            <label>

                Name

                <input
                    id="hostName"
                    type="text"
                    value="${host.name}">

            </label>

            <br><br>

            <label>

                Hostname

                <input
                    id="hostname"
                    type="text"
                    value="${host.hostname}">

            </label>

            <br><br>

            <label>

                IP Address

                <input
                    id="ipAddress"
                    type="text"
                    value="${host.ip_address || ''}">

            </label>

            <br><br>

            <label>

                Operating System

                <select id="operatingSystem">

                    <option value="windows">
                        Windows
                    </option>

                    <option value="linux">
                        Linux
                    </option>

                    <option value="macos">
                        macOS
                    </option>

                    <option value="other">
                        Other
                    </option>

                </select>

            </label>

            <br><br>

            <label>

                Architecture

                <input
                    id="architecture"
                    type="text"
                    value="${host.architecture || ''}">

            </label>

            <br><br>

            <label>

                Status

                <select id="status">

                    <option value="online">
                        Online
                    </option>

                    <option value="offline">
                        Offline
                    </option>

                    <option value="maintenance">
                        Maintenance
                    </option>

                    <option value="unknown">
                        Unknown
                    </option>

                </select>

            </label>

            <br><br>

            <button
                onclick="
                    saveHost(
                        ${host.id}
                    )
                ">

                Save

            </button>

            <button
                onclick="
                    navigate(
                        'host',
                        {
                            id: ${host.id}
                        }
                    )
                ">

                Cancel

            </button>

        </div>
    `;

    document.getElementById(
        "operatingSystem"
    ).value =
        host.operating_system
        || "other";

    document.getElementById(
        "status"
    ).value =
        host.status;
}

async function saveHost(
    hostId
) {

    await updateHost(
        hostId,
        {
            name:
                document.getElementById(
                    "hostName"
                ).value,

            hostname:
                document.getElementById(
                    "hostname"
                ).value,

            ip_address:
                document.getElementById(
                    "ipAddress"
                ).value,

            operating_system:
                document.getElementById(
                    "operatingSystem"
                ).value,

            architecture:
                document.getElementById(
                    "architecture"
                ).value,

            status:
                document.getElementById(
                    "status"
                ).value
        }
    );

    await navigate(
        "host",
        {
            id: hostId
        }
    );
}