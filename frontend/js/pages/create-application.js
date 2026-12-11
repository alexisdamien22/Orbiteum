async function renderCreateApplication() {

    document.getElementById(
        "view"
    ).innerHTML = `
        <h1>
            Create Application
        </h1>

        <div class="card">

            <h3>Game</h3>

            <div id="gameContainer">
            </div>

            <br>

            <h3>Software</h3>

            <div id="softwareContainer">
            </div>

            <br>

            <h3>Installation Profile</h3>

                <div id="profileContainer">
            </div>

            <br>

            <h3>Host</h3>

                <div id="hostContainer">
            </div>

            <br><br>

            <div
                id="softwareOptions"
                style="display:none">
            </div>

            <br>

            <button
                id="installButton"
                onclick="installApplication()"
                disabled>

                Install

            </button>

        </div>
    `;

    await Promise.all([
        loadGames(),
        loadHosts()
    ]);
}