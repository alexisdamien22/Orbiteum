async function renderHosts() {

    const hosts =
        await getHosts();

    document.getElementById(
        "view"
    ).innerHTML = `
        <h1>
            Hosts
        </h1>

        <button
            onclick="
                navigate(
                    'create-host'
                )
            ">

            Create Host

        </button>

        <br><br>

        ${hosts.map(host => `
                <div class="card">

                    <strong>
                        ${host.name}
                    </strong>

                    <br>

                    ${host.type}

                    <br>

                    ${host.status}

                </div>
            `).join("")
        }
    `;
}

async function renderCreateHost() {

    document.getElementById(
        "view"
    ).innerHTML = `
        <h1>
            Create Host
        </h1>

        <div class="card">

            <label>

                Name

                <input
                    id="hostName"
                    type="text">

            </label>

            <br><br>

            <label>

                Type

                <select id="hostType">

                    <option value="local">
                        Local
                    </option>

                    <option value="remote">
                        Remote
                    </option>

                </select>

            </label>

            <br><br>

            <button
                onclick="createLocalHost()">

                Create

            </button>

        </div>
    `;
}

async function createLocalHost() {

    const name =
        document.getElementById(
            "hostName"
        ).value;

    const type =
        document.getElementById(
            "hostType"
        ).value;

    await createHost({

        name: name,

        type: type,

        hostname:
            "localhost",

        ip_address:
            "127.0.0.1",

        operating_system:
            "windows",

        architecture:
            "arm64",

        connection_type:
            "local"
    });

    await renderHosts();
}