async function getJobs() {

    const response =
        await fetch(
            "http://127.0.0.1:8000/api/jobs"
        );

    if (!response.ok) {

        throw new Error(
            "Failed loading jobs"
        );
    }

    return await response.json();
}

function jobStatusClass(status) {

    switch (status) {

        case "completed":
            return "running";

        case "failed":
            return "error";

        case "installing":
            return "starting";

        case "queued":
            return "starting";

        default:
            return "stopped";
    }
}

async function renderJobs() {

    const jobs =
        await getJobs();

    const rows =
        jobs.map(job => `

            <tr>

                <td>
                    #${job.id}
                </td>

                <td>
                    ${job.profile_id ?? "-"}
                </td>

                <td>

                    <span
                        class="status ${jobStatusClass(job.status)}">

                        ${job.status}

                    </span>

                </td>

                <td>
                    ${job.progress ?? 0}%
                </td>

                <td>
                    ${job.installation_type}
                </td>

                <td>
                    ${job.created_at}
                </td>

            </tr>

        `).join("");

    document.getElementById(
        "view"
    ).innerHTML = `

        <div class="page-head">

            <div>

                <div class="kicker">

                    OPERATIONS

                </div>

                <h1 class="h1">

                    Jobs

                </h1>

                <p class="sub">

                    Installation and deployment jobs.

                </p>

            </div>

        </div>

        <div class="card">

            <div class="card-head">

                <div>

                    <h3 class="section-title">

                        Installation Jobs

                    </h3>

                    <div class="section-note">

                        Real-time job queue

                    </div>

                </div>

            </div>

            <div class="table-wrap">

                <table class="table">

                    <thead>

                        <tr>

                            <th>ID</th>

                            <th>Profile</th>

                            <th>Status</th>

                            <th>Progress</th>

                            <th>Type</th>

                            <th>Created</th>

                        </tr>

                    </thead>

                    <tbody>

                        ${rows}

                    </tbody>

                </table>

            </div>

        </div>

    `;
}