# Orbiteum

Orbiteum is a local application for managing hosted game servers and applications. From one dashboard you pick a machine, choose what to run on it, and Orbiteum installs it, starts it, and shows you its console.

It is built around three ideas:

- **Hosts**: the machines your servers run on, local or remote.
- **Software**: what can be installed (today a Paper Minecraft server), described by a schema so the install form builds itself.
- **Jobs**: every installation is a job that an agent on the host picks up and carries out.

## Features

- Create, edit, check and remove hosts (local, SSH or agent connection)
- Install servers from a form generated from the software's own schema
- Reusable installation profiles, or fully custom configuration
- Automatic download and setup of the right Java runtime for each server
- Start, stop and restart applications from the dashboard
- Live console output for every running application
- Job list with progress and status for every installation
- Paper catalog: versions and builds are fetched live from the Paper API

## How it works

```
Dashboard (browser)
   |  create host / create application
   v
PHP API  <------------------>  PostgreSQL
   ^
   |  register, heartbeat, claim job, report result
   v
Java agent (one per host)
   |  download runtime and server files, launch process
   v
Application (for example a Paper server)
```

1. In the dashboard you create a host, then a new application: game, software, profile and configuration.
2. The API stores a server record and an installation job with status `pending`.
3. The agent on the host registers with the API, sends a heartbeat every 30 seconds and polls for work every 10 seconds.
4. When it claims a job, the job becomes `queued`, then `installing`. The agent loads the profile, resolves a Java runtime (cached, system or downloaded), downloads the server files and writes the configuration.
5. The agent reports the job as `completed` or `failed`, and registers the application.
6. The dashboard talks to the agent to start, stop and restart the application and to read its console.

### Job lifecycle

`pending` → `queued` → `installing` → `completed` or `failed`

## Components

### Frontend (`frontend/`)

A dependency-free single page app in plain HTML, CSS and JavaScript.

| Page | Purpose |
|---|---|
| Overview | Summary of hosts, applications and jobs |
| Applications | List of installed applications and their controls |
| Create application | Step-by-step flow: host, game, software, profile, configuration |
| Hosts, Host, Create host, Edit host | Host management |
| Jobs | Installation jobs and their status |
| Logs | Console output of an application |

### API (`api-php/`)

A small PHP REST API with a custom router and one controller per resource.

| Resource | Endpoints |
|---|---|
| Hosts | `GET/POST /api/hosts`, `GET/PUT/DELETE /api/hosts/:id`, `GET /api/hosts/:id/check`, `POST /api/hosts/:id/migrate` |
| Servers | `GET/POST /api/servers`, `GET/DELETE /api/servers/:id`, console, metrics and configs under `/api/servers/:id/...` |
| Jobs | `GET/POST /api/jobs`, `GET /api/jobs/:id`, `POST /api/jobs/:id/start`, `complete`, `fail` |
| Agents | `POST /api/agents/register`, `POST /api/agents/heartbeat`, `POST /api/agents/jobs/claim` |
| Profiles | `GET/POST /api/profiles`, `GET /api/profiles/:id` |
| Software and games | `GET /api/software`, `GET /api/software/:id`, `GET /api/software/:id/options/:field`, `GET /api/games` |
| Configs | `GET/PUT/DELETE /api/configs/:config_id` |

### Agent (`java-manager/`)

A Java service that runs on each host and exposes a small HTTP interface for the dashboard.

| Package | Responsibility |
|---|---|
| `agent` | Registration, heartbeat, job polling and job execution |
| `installer` | Installer interface and factory, with the Paper installer |
| `catalog` | Available versions and builds for each software |
| `runtime` | Finds, downloads and validates the Java runtime a server needs |
| `download` | File downloads |
| `application` | Starts and stops processes and keeps track of running applications |
| `console` | Reads process output and keeps a log buffer |
| `profile` | Fetches installation profiles from the API |
| `http` | Health, applications, status, logs, start, stop, restart and catalog handlers |

### Database (`database/database.sql`)

PostgreSQL 16 or newer, 14 tables.

| Group | Tables |
|---|---|
| Infrastructure | `hosts`, `agents` |
| Catalog | `games`, `server_software`, `installation_profiles` |
| Servers | `servers`, `server_configs`, `console_logs`, `metrics`, `installed_packages` |
| Installation | `installation_jobs`, `download_jobs`, `download_cache`, `installation_history` |

Hosts are either `local` or `remote`, and connect through `local`, `ssh` or `agent`. Hosts store a `credential_reference` rather than any secret.

## Supported software

| Game | Software | Status |
|---|---|---|
| Minecraft | Paper | Supported |
| Minecraft | Vanilla | Placeholder |
| Generic website, generic application | Not yet | Entries exist in the games table |

## Adding new software

Each software is a row in `server_software` with an `installer_slug` and a `metadata.schema`. The schema lists the fields the install form needs, including dependent fields such as a build list that depends on the chosen version. On the agent side, a matching installer is registered in `InstallerFactory`.

## Project structure

```
api-php/        PHP API (router, controllers)
database/       PostgreSQL schema
Dotenv/         Small .env loader
frontend/       Dashboard (HTML, CSS, JS)
java-manager/   Java agent
tests/          PHPUnit tests and integration scripts
.github/        CI workflows
```

## Tests and CI

- **PHPUnit** covers the API: database, hosts, servers and installation jobs.
- **Java unit tests** cover the agent heartbeat, application launcher and manager, catalog, console, and runtime resolution.
- **Integration scripts** in `tests/` run real installs, downloads and server launches.

Five GitHub Actions workflows run these checks:

| Workflow | Checks |
|---|---|
| `api.yml` | PHP syntax, schema load, PHPUnit |
| `manager.yml` | Java build, start, restart, logs and stop endpoints |
| `installer-platform.yml` | Full install and Java runtime download and reuse |
| `paper-catalog-integration.yml` | Paper versions and builds, install and job flow |
| `paper-launch.yml` | Agent registration and launching a Paper server |