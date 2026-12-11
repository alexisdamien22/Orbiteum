async function loadGames() {

    const games =
        await getGames();

    const container =
        document.getElementById(
            "gameContainer"
        );

    container.innerHTML =
        games.map(game => `
            <button
                onclick="selectGame(
                    ${game.id}
                )">

                ${game.name}

            </button>
        `).join("");
}

async function selectGame(
    gameId
) {

    createState.gameId =
        gameId;

    createState.softwareId = null;
    createState.profileId = null;
    createState.configuration = {};

    document.getElementById(
        "softwareOptions"
    ).style.display = "none";

    const software =
        await getSoftware();

    const matching =
        software.filter(
            item =>
                item.game_id === gameId
        );

    const container =
        document.getElementById(
            "softwareContainer"
        );

    container.innerHTML =
        matching.map(item => `
            <button
                onclick="
                    selectSoftware(
                        ${item.id},
                        '${item.slug}'
                    )
                ">

                ${item.name}

            </button>
        `).join("");
}