#!/usr/bin/env bash
# Startet ein PHP-Projekt per docker compose, meldet sich mit dem Demo-Login an
# und prüft, dass die Startseite ohne PHP-Fehler lädt.
#   Aufruf: scripts/smoke_test.sh <projektordner> <port> [<text auf der Startseite>]
set -euo pipefail
dir="$1"; port="$2"; expect="${3:-}"
cd "$dir"
trap 'echo "--- db log ---"; docker compose logs db | tail -30; echo "--- app log ---"; docker compose logs app | tail -30; docker compose down -v' EXIT
docker compose up -d --build --wait

base="http://localhost:${port}/index.php"
jar="$(mktemp)"
for i in $(seq 1 30); do curl -fs -o /dev/null "$base?page=login" && break; sleep 2; done

curl -s -c "$jar" -b "$jar" -o /dev/null "$base?page=login"
location=$(curl -s -c "$jar" -b "$jar" -o /dev/null -w '%{redirect_url}' \
  --data 'page=login&action=login&inputLogin=adm&inputPassword=demo&send=Anmelden' "$base")
echo "Login-Redirect: ${location:-<keiner>}"
[[ -n "$location" && "$location" != *"page=login"* ]] || { echo "Login fehlgeschlagen"; exit 1; }

page=$(curl -s -L -c "$jar" -b "$jar" "$location")
if grep -qiE 'Fatal error|Uncaught|Warning:|Exception' <<<"$page"; then
  echo "$page" | grep -iE -m5 'Fatal error|Uncaught|Warning:|Exception'
  exit 1
fi
if [[ -n "$expect" ]] && ! grep -q "$expect" <<<"$page"; then
  echo "Erwarteter Text nicht gefunden: $expect"; exit 1
fi
if docker compose logs app 2>&1 | grep -qE 'PHP (Fatal|Parse|Warning)'; then
  docker compose logs app 2>&1 | grep -E -m5 'PHP (Fatal|Parse|Warning)'
  exit 1
fi
echo "OK: $dir"
