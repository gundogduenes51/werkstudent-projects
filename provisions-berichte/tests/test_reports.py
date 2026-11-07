"""Smoke-Test: Login + alle vier PDF-Berichte im Demo-Modus erzeugen."""
import os
import sys
import tempfile
from datetime import date, timedelta

sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
os.environ['DB_BACKEND'] = 'sqlite'
os.environ['DEMO_DB_PATH'] = os.path.join(tempfile.mkdtemp(), 'demo.sqlite3')

import app as application  # noqa: E402

client = application.app.test_client()
assert client.post('/login', data={'username': 'adm', 'password': 'falsch'}).status_code == 200
assert client.post('/login', data={'username': 'adm', 'password': 'demo'}).status_code == 302

last_month = date.today().replace(day=1) - timedelta(days=1)
for report in ['leistungslohn', 'stunden', 'stunden_nicht_genehmigt', 'qualitaetsbonusverrechnung']:
    r = client.post('/generate', data={'report_type': report, 'monat': last_month.month, 'jahr': last_month.year})
    assert r.status_code == 200 and r.mimetype == 'application/pdf', (report, r.status_code, r.data[:200])
    print(f'OK {report}: {len(r.data)} Bytes')
