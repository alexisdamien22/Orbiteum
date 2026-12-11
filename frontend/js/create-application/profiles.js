async function selectProfile(
    profileId
) {

    createState.profileId =
        profileId;

    const software =
        await getSoftwareById(
            createState.softwareId
        );

    const schema =
        software.metadata.schema;

    if (
        profileId === null
    ) {
        createState.configuration =
            {};

        await populateSchema(
            schema
        );

        for (
            const field
            of schema.fields
        ) {
            if (
                field.dependsOn
            ) {
                await updateDependentFields(
                    field.dependsOn
                );
            }
        }

        return;
    }

    const profile =
        await getProfile(
            profileId
        );

    createState.configuration =
    {
        ...(profile.configuration || {})
    };

    await populateSchema(
        schema
    );

    for (
        const field
        of schema.fields
    ) {

        if (
            !field.dependsOn
        ) {

            continue;
        }

        await updateDependentFields(
            field.dependsOn
        );
    }

    for (
        const [key, value]
        of Object.entries(
            createState.configuration
        )
    ) {

        const element =
            document.getElementById(
                key
            );

        if (element) {

            element.value =
                value;
        }
    }
}

async function loadProfiles(
    softwareSlug
) {

    const profiles =
        await getProfiles();

    const matching =
        profiles.filter(
            profile =>
                profile.installer_slug === softwareSlug
        );

    const container =
        document.getElementById(
            "profileContainer"
        );

    container.innerHTML = `
        <button
            onclick="selectProfile(null)">

            Custom

        </button>

        ${matching.map(profile => `
            <button
                onclick="
                    selectProfile(
                        ${profile.id}
                    )
                ">

                ${profile.name}

            </button>
        `).join("")}
    `;
}