# Werkstudent Projects

Internal web tools I designed and built during my time as a working student (*Werkstudent*) in the IT department of a German online retailer for car parts. Each tool replaced a manual, error-prone process — hand-written SQL, shell scripts run over SSH, spreadsheets — with a small web application used daily by HR, logistics and IT staff.

The code is published with the company's permission. All credentials, server addresses and internal paths have been removed; configuration now comes from environment variables. Because the originals run against internal MySQL servers, **every project ships with a self-contained demo mode and entirely fictitious sample data**, so it can be started locally with a single command.

## Projects

| Project | What it does | Stack |
|---|---|---|
| [**Provisions-Berichte**](provisions-berichte/) | Generates monthly payroll PDF reports (piece-rate pay, working hours, quality bonus) for HR directly from the ERP and logistics databases | Python · Flask · Jinja2 · wkhtmltopdf |
| [**Akkord-Abrechnung**](akkord-abrechnung/) | Step-by-step wizard for the monthly piece-rate payroll run of the warehouse, replacing a chain of manually executed shell/SQL scripts across two database servers | PHP (custom MVC) · MySQL · Bootstrap |
| [**changealikw**](changealikw/) | Bulk-updates delivery-time/blocking codes for all articles of a supplier, with validation, audit log and Slack notifications | PHP (custom MVC) · MySQL · Slack Webhooks |
| [**DHCP Web Configurator**](dhcp-web-konfigurator/) | Web UI for managing static DHCP reservations on six Kea DHCP servers (HQ, branches, warehouses) | PHP (custom MVC) · MySQL (Kea schema) · DataTables |

## Quick start

Requirements: Docker with Docker Compose.

```bash
git clone https://github.com/<your-user>/werkstudent-projects.git
cd werkstudent-projects/<project>
docker compose up --build
```

| Project | URL |
|---|---|
| Provisions-Berichte | http://localhost:5000 |
| changealikw | http://localhost:8081 |
| Akkord-Abrechnung | http://localhost:8082 |
| DHCP Web Configurator | http://localhost:8083 |

Demo login for all projects: **`adm` / `demo`**

The user interfaces are in German, as they were built for German-speaking staff.

To reset a demo database (e.g. so the sample data moves to the current month again):

```bash
docker compose down -v && docker compose up --build
```

## What I worked on

- **Replacing manual processes with tooling:** collected requirements from HR, logistics and IT, and turned shell scripts and ad-hoc SQL into guided, validated workflows.
- **Working with legacy systems:** integrated with an existing ERP schema, two replicated MySQL servers, Kea DHCP's database backend and SSH-based file transfers.
- **Safety in production:** idempotent steps with persisted state, dry-run modes, input validation, audit logging, least-privilege database users, and secrets kept out of the code.
- **Preparing the code for publication:** environment-based configuration, Docker setups, reproducible demo data, CI smoke tests and secret scanning.

## Quality checks

- [`smoke-test`](.github/workflows/smoke-test.yml) — starts every PHP project with Docker Compose, logs in with the demo user and checks the page and container log for PHP errors; generates all four PDF reports of the Flask app.
- [`secret-scan`](.github/workflows/secret-scan.yml) — runs gitleaks on every push.
- [`scripts/smoke_test.sh`](scripts/smoke_test.sh) — the same smoke test, runnable locally.
