# Akkord-Abrechnung — Piece-Rate Payroll Wizard

An internal web tool that guides warehouse management through the monthly piece-rate payroll run (*Akkordabrechnung*).

Previously, this was a sequence of shell and SQL scripts that IT ran by hand on two database servers, in the right order, with month and year typed in each time. A mistake meant corrupted payroll data. This tool turns the process into a wizard. Every step is validated, logged, protected against being run twice, and can be resumed after an interruption.

## The workflow

| Step | What happens |
|---|---|
| **0 · Upload time file** | The time-tracking export (`.asc`, latin1) is uploaded, transferred to the server and imported into the attendance table on both database servers |
| **1 · Sick days** | Sick and onboarding days are entered per employee; affected packages are excluded from piece-rate pay |
| **2 · Automated checks** | Excludes rework packages (LBR) and packages flagged at the rework station (LUD, copied from the logistics server to the ERP server via `INTO OUTFILE` / `LOAD DATA`). Also reports open bookings, overlaps between non-piece-rate activities and package processing, and time entries outside recorded attendance |
| **3 · Manual corrections** | Optionally remove individual packages from a list provided by the warehouse |
| **4 · Final time file** | Upload the final export |
| **5 · Close month** | Mark all time entries of the month as closed |
| **6 · Done** | Write a log entry and reset the wizard for next month |

## Technical highlights

- **Persistent wizard state:** the wizard state lives in its own table, with one flag per step: `0` = open, `1` = done, `-1` = skipped. A page reload or a lost connection never runs an update twice.
- **Two database connections:** the ERP server and the logistics server are kept in sync. Updates are applied to both, and data is moved between them via a dump file and SCP.
- **Dry-run mode:** `DRY_RUN=1` shows every SQL statement instead of executing it.
- **Cached check results:** results of the check steps are stored as JSON, so they don't have to be recalculated on every page load.
- **Custom MVC structure without a framework:** front controller, controller/model/view classes per page, and PHP templates.

## Run the demo

```bash
docker compose up --build
```

Open http://localhost:8082 and log in with **`adm` / `demo`**.

- **Sample data:** it is always placed in the **previous month**, because that is the month the tool processes.
- **Time file:** a matching `.asc` file for steps 0 and 4 can be downloaded from the link on the upload page (`demo_asc.php`).
- **Deliberate findings:** the sample data contains a few anomalies on purpose, so the checks in step 2 have something to report: rework packages, one overlap and one missing attendance.
- **Restart:** "Datei Löschen" in the top right resets the wizard at any time.

In production the data lives on two separate database servers and files are transferred via SSH/SCP. In the demo (`APP_ENV=demo`), both connections point to the same MariaDB container and SSH calls are simulated and written to the log.

## Configuration

| Variable | Purpose |
|---|---|
| `APP_ENV` | `demo`, `TEST` or `prod` |
| `DB_HOST` / `DB_HOST_F2` | ERP server (`wws`) and logistics server (`logistik`); default: same host |
| `DB_USER` / `DB_PASS` | Database user (or `DB_PASS_FILE`) |
| `DB_SCHEMA_PREFIX` | Optional prefix for test schemas |
| `REMOTE_UPLOAD_DIR` | Target directory of the SCP upload (`prod` only) |
| `DRY_RUN` | `1` = show SQL instead of executing it |

## Project structure

```
index.php                 Front controller
AbrController.php         Routing, session, request handling, wizard transitions
AbrModel.php              Business logic of the individual steps (SQL workflow)
AbrTable.php              Wizard state tables (step, krank, excel, log_step)
AbrView.php, templates/   Rendering
SshHelper.class.php       SSH2/SCP (simulated in demo mode)
demo_asc.php              Generates a sample time file (demo only)
docker/initdb/            Schema and fictitious sample data
```
