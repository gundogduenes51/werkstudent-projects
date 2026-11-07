# changealikw — Supplier Delivery-Code Updater

A small internal web tool for purchasing staff to bulk-update the *KW* code of all articles of a supplier in the ERP system. The code is either a delivery calendar week or a blocking reason such as "discontinued" or "quality hold".

Before, every change was a hand-written `UPDATE` statement executed by IT on the production database. This tool lets the responsible staff do it themselves, safely:

- They see what will change before they change it.
- Inputs are validated.
- Every change is logged and announced in Slack.

## Features

- **Login** against the central user table, restricted to users with the `WebPermLifKw` permission.
- **Supplier lookup** by supplier number (validated range 90000–90998).
- **Overview** of all KW values currently used by the supplier, with the number of articles per value.
- **Bulk update:** select one or more existing values and replace them with a new value, or clear them.
- **Validation:** only 1–2-digit calendar weeks or a fixed set of codes (`AA`, `DL`, `ES`, `GH`, `LB`, `QM`, `XX`) are accepted.
- **Slack notification** summarizing the change, e.g. "34 articles changed from KW 12 to KW 15".
- **Audit log** of every change, including the executed SQL.

## Run the demo

```bash
docker compose up --build
```

Open http://localhost:8081 and log in with **`adm` / `demo`**.

Sample suppliers: `90001`–`90006`, `90010`, `90020`.

Without `SLACK_WEBHOOK_URL`, the Slack message is only written to the log. To try the real integration, add your own Slack incoming webhook in `docker-compose.yml`.

```bash
# show the audit log
docker compose exec app sh -c 'cat /var/www/log/*.log'
```

## Configuration

| Variable | Purpose |
|---|---|
| `APP_ENV` | `demo`, `TEST` or `prod` |
| `DB_HOST` / `DB_NAME` | Database server and schema (default `wws`) |
| `DB_USER` / `DB_PASS` | Database user (or `DB_PASS_FILE`) |
| `SLACK_WEBHOOK_URL` | Optional Slack incoming webhook |

The demo database user only has `SELECT` on the lookup tables and `SELECT, UPDATE` on the article table.

## Project structure

```
index.php                     Front controller
LifKwFinder_Controller.php    Routing and form handling
LifKwFinder_Model.php         Business logic
LifKwFinder_Table.php         SQL (lookup, update) and Slack message
SlackWebhook.php              Slack client (text, attachment, Block Kit)
templates/                    HTML templates
docker/initdb/                Schema and fictitious sample data
```
