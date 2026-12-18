async function renderSchema(
    schema
) {

    const container =
        document.getElementById(
            "softwareOptions"
        );

    container.style.display =
        "block";

    let html = "";

    for (
        const field
        of schema.fields
    ) {

        if (
            field.type === "select"
        ) {

            html += `
                <label>

                    ${field.label}

                    <select
                        id="${field.name}"
                        onchange="
                            fieldChanged(
                                '${field.name}',
                                this.value
                            )
                        ">
                    </select>

                </label>

                <br><br>
            `;
        }

        if (
            field.type === "text"
        ) {

            html += `
                <label>

                    ${field.label}

                    <input
                        id="${field.name}"
                        type="text"
                        onchange="
                            fieldChanged(
                                '${field.name}',
                                this.value
                            )
                        ">

                </label>

                <br><br>
            `;
        }

        if (
            field.type === "path"
        ) {

            html += `
                <label>

                    ${field.label}

                    <input
                        id="${field.name}"
                        type="text"
                        value="${createState.configuration[
                field.name
                ] || ""
                }"
                        onchange="
                            fieldChanged(
                                '${field.name}',
                                this.value
                            )
                        ">

                </label>

                <br><br>
            `;
        }
    }

    container.innerHTML =
        html;
}

async function populateSchema(
    schema
) {

    for (
        const field
        of schema.fields
    ) {

        if (
            field.type !== "select"
        ) {

            continue;
        }

        const options =
            await getFieldOptions(
                createState.softwareId,
                field.name,
                createState.configuration
            );

        const select =
            document.getElementById(
                field.name
            );

        if (
            !options ||
            options.length === 0
        ) {

            select.innerHTML = `
                <option value="">
                    No options available
                </option>
            `;

            select.disabled = true;
            updateInstallButton();

            createState.configuration[
                field.name
            ] = null;

            continue;
        }

        select.disabled = false;
        updateInstallButton();

        select.innerHTML =
            options.map(option => {

                const value =
                    String(option);

                return `
                    <option value="${value}">
                        ${value}
                    </option>
                `;

            }).join("");

        const first =
            String(
                options[0]
            );

        if (
            createState.configuration[
            field.name
            ] == null
        ) {

            createState.configuration[
                field.name
            ] = first;
        }

        if (
            createState.configuration[
            field.name
            ] != null
        ) {

            select.value =
                createState.configuration[
                field.name
                ];
        }
    }
}

async function fieldChanged(
    name,
    value
) {

    createState.configuration[
        name
    ] = value;

    await updateDependentFields(
        name
    );
}

async function updateDependentFields(
    changedField
) {

    const software =
        await getSoftwareById(
            createState.softwareId
        );

    const schema =
        software.metadata.schema;

    for (
        const field
        of schema.fields
    ) {

        if (
            field.dependsOn !== changedField
        ) {

            continue;
        }

        const options =
            await getFieldOptions(
                createState.softwareId,
                field.name,
                createState.configuration
            );

        const select =
            document.getElementById(
                field.name
            );

        if (
            !options ||
            options.length === 0
        ) {

            select.innerHTML = `
                <option value="">
                    No ${field.label} available
                </option>
            `;

            select.disabled = true;
            updateInstallButton();

            createState.configuration[
                field.name
            ] = null;

            continue;
        }

        select.disabled = false;
        updateInstallButton();

        select.innerHTML =
            options.map(option => {

                const value =
                    String(option[field.name]);

                return `
                    <option value="${value}">
                        ${value}
                    </option>
                `;

            }).join("");

        const first =
            String(
                options[0]
            );

        if (
            createState.configuration[
            field.name
            ] == null
        ) {

            createState.configuration[
                field.name
            ] = first;
        }

        if (
            createState.configuration[
            field.name
            ] != null
        ) {

            select.value =
                createState.configuration[
                field.name
                ];
        }
    }
}

function updateInstallButton() {

    const installButton =
        document.getElementById(
            "installButton"
        );

    const softwareOptions =
        document
            .querySelectorAll(
                "#softwareOptions select"
            );

    const hasDisabledField =
        Array.from(
            softwareOptions
        ).some(
            select =>
                select.disabled
        );

    installButton.disabled =
        hasDisabledField
        || createState.hostId == null;
}