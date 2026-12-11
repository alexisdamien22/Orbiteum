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

        ${hosts.length === 0
            ? `
                    <div class="card">

                        No hosts configured.

                        <br><br>

                        Click "Create Host"
                        to add your first host.

                    </div>
                `
            : hosts.map(host => `
                    <div
                        class="card"
                        onclick="
                            navigate(
                                'host',
                                {
                                    id: ${host.id}
                                }
                            )
                        ">

                        <h3>
                            ${host.name}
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

                        ${host.hostname
                || "-"
                }

                        <br>

                        <strong>
                            IP Address:
                        </strong>

                        ${host.ip_address
                || "-"
                }

                        <br><br>

                        <strong>
                            Operating System:
                        </strong>

                        ${host.operating_system
                || "-"
                }

                        <br>

                        <strong>
                            Architecture:
                        </strong>

                        ${host.architecture
                || "-"
                }

                        ${host.connection_type
                    === "ssh"
                    ? `
                                    <br>

                                    <strong>
                                        SSH Port:
                                    </strong>

                                    ${host.ssh_port
                    }
                                `
                    : ""
                }

                        ${host.agent_url
                    ? `
                                    <br>

                                    <strong>
                                        Agent URL:
                                    </strong>

                                    ${host.agent_url}
                                `
                    : ""
                }

                        <br><br>

                        <small>

                            Created:
                            ${host.created_at}

                        </small>

                    </div>
                `).join("")
        }
    `;
}