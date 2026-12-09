async function renderApplications() {

    const applications =
        await getApplications();

    const rows =
        applications.map(app => {

            return `

                <tr>

                    <td>
                        ${app.name}
                    </td>

                    <td>
                        ${app.type}
                    </td>

                    <td>
                        ${app.running
                    ? "Running"
                    : "Stopped"
                }
                    </td>

                    <td>

                        <button
                            onclick="
                                startApp(
                                    '${app.id}'
                                )
                            ">

                            Start

                        </button>

                        <button
                            onclick="
                                stopApp(
                                    '${app.id}'
                                )
                            ">

                            Stop

                        </button>

                        <button
                            onclick="
                                restartApp(
                                    '${app.id}'
                                )
                            ">

                            Restart

                        </button>

                    </td>

                </tr>

            `;
        }).join("");

    document.getElementById(
        "view"
    ).innerHTML = `

        <h1>
            Applications
        </h1>

        <table>

            <thead>

                <tr>

                    <th>
                        Name
                    </th>

                    <th>
                        Type
                    </th>

                    <th>
                        Status
                    </th>

                    <th>
                        Actions
                    </th>

                </tr>

            </thead>

            <tbody>

                ${rows}

            </tbody>

        </table>

    `;
}

async function startApp(id) {

    await startApplication(id);

    await renderApplications();
}

async function stopApp(id) {

    await stopApplication(id);

    await renderApplications();
}

async function restartApp(id) {

    await restartApplication(id);

    await renderApplications();
}