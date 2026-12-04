async function renderOverview() {

    const applications =
        await getApplications();

    const running =
        applications.filter(
            app => app.running
        ).length;

    const stopped =
        applications.length
        - running;

    document.getElementById(
        "view"
    ).innerHTML = `

        <div class="stats">

            <div class="card">
                <h2>
                    Applications
                </h2>

                <p>
                    ${applications.length}
                </p>
            </div>

            <div class="card">
                <h2>
                    Running
                </h2>

                <p>
                    ${running}
                </p>
            </div>

            <div class="card">
                <h2>
                    Stopped
                </h2>

                <p>
                    ${stopped}
                </p>
            </div>

        </div>

    `;
}