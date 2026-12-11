async function installApplication() {

    if (
        createState.hostId == null
    ) {

        alert(
            "No host selected."
        );

        return;
    }

    try {

        const installPath =
            createState.configuration.installPath;

        const result =
            await createServer({

                host_id:
                    createState.hostId,

                name:
                    createState.configuration.name,

                game_id:
                    createState.gameId,

                profile_id:
                    createState.profileId,

                configuration:
                    createState.configuration,

                install_path:
                    installPath,

                config_path:
                    installPath,

                software_id:
                    createState.softwareId
            });

        alert(
            "Server #"
            + result.server_id
            + "\nJob #"
            + result.job_id
        );

        navigate(
            "jobs"
        );

    } catch (error) {

        console.error(
            error
        );

        alert(
            "Failed creating application"
        );
    }
}