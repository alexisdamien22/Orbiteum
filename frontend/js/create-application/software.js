async function selectSoftware(
    softwareId,
    softwareSlug
) {

    createState.softwareId =
        softwareId;

    createState.softwareSlug =
        softwareSlug;

    const software =
        await getSoftwareById(
            softwareId
        );

    const schema =
        software.metadata.schema;

    await renderSchema(
        schema
    );

    await loadProfiles(
        softwareSlug
    );

    await selectProfile(
        null
    );

    document.getElementById(
        "installButton"
    ).disabled = false;
}