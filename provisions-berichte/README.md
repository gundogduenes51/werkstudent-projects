# Provisions-Berichte — Payroll PDF Reports

A Flask web application that lets the HR department generate monthly payroll reports as PDF files, directly from the ERP (`wws`) and logistics (`logistik`) databases.

Before this tool, the numbers were exported by IT with SQL queries and formatted by hand. Now HR picks a month, clicks a button and gets a print-ready PDF with one page per employee.

## Reports

| Report | Contents |
|---|---|
| **Übersicht Leistungslohn** (piece-rate pay) | Daily piece-rate total and resulting quality bonus per employee, with monthly sums |
| **Qualitätsbonusverrechnung** (quality bonus deductions) | Deductions from quality checks, per delivery note |
| **Übersicht Stunden** (working hours) | Recorded working times with decimal hours, approval status and sums |
| **Übersicht Stunden – nicht genehmigt** (unapproved hours) | Only time entries that are still awaiting approval |

## How it works

- **Login** against the company's central user table, restricted to users with a specific permission flag.
- **SQL per report** aggregates the raw data, e.g. calculating decimal hours from start/end times or applying a bonus rate that changed on a specific date.
- **Jinja2 templates** render the grouped data to HTML: one page per employee, German number formatting, totals row.
- **wkhtmltopdf** (via `pdfkit`) converts the HTML to PDF, which is streamed back as a download.

## Run the demo

**With Docker:**

```bash
docker compose up --build
```

Open http://localhost:5000 and log in with **`adm` / `demo`**.

**Without Docker** (requires `wkhtmltopdf`):

```bash
python3 -m venv venv && source venv/bin/activate
pip install -r requirements.txt
python app.py
```

In demo mode (`DB_BACKEND=sqlite`, the default), `demo_db.py` creates a SQLite database with fictitious employees and three months of data on startup. The report SQL itself is unchanged: a small compatibility layer translates the MySQL-specific functions it uses (`DATE_FORMAT`, `TIMEDIFF`, `IF`, `FIND_IN_SET`, `PASSWORD`, …) to SQLite and mimics the `mysql.connector` cursor API.

## Configuration

To run against real MySQL/MariaDB databases, copy `.env.example` to `.env` and set `DB_BACKEND=mysql`.

| Variable | Purpose |
|---|---|
| `DB_BACKEND` | `sqlite` (demo) or `mysql` |
| `DB_USER` / `DB_PASSWORD` | Read-only database user |
| `DB_HOST_MAIN` / `DB_PORT_MAIN` | Server hosting the `wws` schema |
| `DB_HOST_LOGISTICS` / `DB_PORT_LOGISTICS` | Server hosting the `logistik` schema |
| `FLASK_SECRET_KEY` | Session key (empty = random on every start) |
| `WKHTMLTOPDF_PATH` | Optional; otherwise `wkhtmltopdf` is looked up in `PATH` |

## Tests

```bash
python tests/test_reports.py   # logs in and generates all four PDFs in demo mode
```

## Project structure

```
app.py              Flask app: routes, report SQL, PDF templates
demo_db.py          SQLite demo backend, MySQL compatibility layer, sample data
templates/          Login and report selection pages
tests/              Smoke test
Dockerfile          Python + wkhtmltopdf + gunicorn
```
