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