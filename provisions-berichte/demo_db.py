# -*- coding: utf-8 -*-
"""
SQLite-Demo-Backend für Provisions-Berichte.

Die Anwendung wurde ursprünglich gegen zwei MySQL-Server (Schemas `wws` und
`logistik`) entwickelt. Damit das Projekt ohne Zugriff auf diese Server läuft,
stellt dieses Modul eine kleine Kompatibilitätsschicht bereit:

* `connect()` liefert eine Verbindung, die sich wie `mysql.connector` verhält
  (`conn.cursor(dictionary=True)`, `%s`-Platzhalter).
* Die in den Berichten verwendeten MySQL-Funktionen (DATE_FORMAT, TIME_FORMAT,
  TIMEDIFF, TIME_TO_SEC, MONTH, YEAR, IF, FIND_IN_SET, PASSWORD, NOW, CONCAT)
  werden als SQLite-Funktionen registriert.
* `build_demo_database()` erzeugt eine Datenbank mit frei erfundenen
  Beispieldaten für die letzten drei Monate.

Alle Namen, Kürzel und Beträge sind fiktiv.
"""
import hashlib
import os
import random
import re
import sqlite3
from datetime import date, datetime, timedelta

# --------------------------------------------------------------------------
# MySQL-kompatible Funktionen
# --------------------------------------------------------------------------

_FMT_MAP = {
    '%d': '%d', '%m': '%m', '%Y': '%Y', '%y': '%y',
    '%H': '%H', '%i': '%M', '%s': '%S', '%S': '%S', '%T': '%H:%M:%S',
}


def _parse_dt(value):
    if value is None:
        return None
    if isinstance(value, (datetime, date)):
        return value
    s = str(value)
    for fmt in ('%Y-%m-%d %H:%M:%S', '%Y-%m-%d %H:%M', '%Y-%m-%d', '%H:%M:%S', '%H:%M'):
        try:
            return datetime.strptime(s, fmt)
        except ValueError:
            continue
    return None


def _mysql_format(value, fmt):
    dt = _parse_dt(value)
    if dt is None:
        return None
    out = re.sub(r'%[a-zA-Z]', lambda m: _FMT_MAP.get(m.group(0), m.group(0)), fmt)
    return dt.strftime(out)


def _to_seconds(value):
    if value is None:
        return None
    if isinstance(value, (int, float)):
        return value
    parts = [int(p) for p in str(value).split(':')]
    while len(parts) < 3:
        parts.append(0)
    h, m, s = parts[:3]
    return h * 3600 + m * 60 + s


def _timediff(a, b):
    sa, sb = _to_seconds(a), _to_seconds(b)
    if sa is None or sb is None:
        return None
    diff = sa - sb
    sign = '-' if diff < 0 else ''
    diff = abs(diff)
    return f"{sign}{diff // 3600:02d}:{(diff % 3600) // 60:02d}:{diff % 60:02d}"


def mysql_password(plain):
    """Entspricht MySQL/MariaDB PASSWORD() (mysql_native_password-Hash)."""
    if plain is None:
        return None
    return '*' + hashlib.sha1(hashlib.sha1(plain.encode('utf-8')).digest()).hexdigest().upper()


def _find_in_set(needle, haystack):
    if needle is None or haystack is None:
        return None
    items = str(haystack).split(',')
    return items.index(str(needle)) + 1 if str(needle) in items else 0


def _register_functions(conn):
    conn.create_function('DATE_FORMAT', 2, _mysql_format, deterministic=True)
    conn.create_function('TIME_FORMAT', 2, _mysql_format, deterministic=True)
    conn.create_function('TIMEDIFF', 2, _timediff, deterministic=True)
    conn.create_function('TIME_TO_SEC', 1, _to_seconds, deterministic=True)
    conn.create_function('MONTH', 1, lambda v: _parse_dt(v).month if _parse_dt(v) else None, deterministic=True)
    conn.create_function('YEAR', 1, lambda v: _parse_dt(v).year if _parse_dt(v) else None, deterministic=True)
    conn.create_function('MYSQL_IF', 3, lambda c, a, b: a if c else b, deterministic=True)
    conn.create_function('FIND_IN_SET', 2, _find_in_set, deterministic=True)
    conn.create_function('PASSWORD', 1, mysql_password, deterministic=True)
    conn.create_function('NOW', 0, lambda: datetime.now().strftime('%Y-%m-%d %H:%M:%S'))
    conn.create_function('CONCAT', -1, lambda *a: None if any(x is None for x in a) else ''.join(str(x) for x in a),
                         deterministic=True)


def translate_sql(sql):
    """Übersetzt die in app.py verwendeten MySQL-Statements nach SQLite."""
    sql = re.sub(r'\b(wws|logistik)\.', '', sql)        # Schema-Präfixe entfernen
    sql = re.sub(r'\bIF\s*\(', 'MYSQL_IF(', sql)          # IF(...) -> MYSQL_IF(...)
    sql = re.sub(r'/\s*(\d+)\b(?!\.)', r'/ \1.0', sql)    # MySQL teilt dezimal, SQLite ganzzahlig
    sql = sql.replace('%s', '?').replace('%%', '%')       # Platzhalter
    return sql


# --------------------------------------------------------------------------
# mysql.connector-ähnliche Verbindung
# --------------------------------------------------------------------------

class _Cursor:
    def __init__(self, cur, dictionary):
        self._cur = cur
        self._dictionary = dictionary

    def execute(self, sql, params=()):
        self._cur.execute(translate_sql(sql), params)

    def _convert(self, row):
        if row is None or not self._dictionary:
            return row
        return {k: row[k] for k in row.keys()}

    def fetchone(self):
        return self._convert(self._cur.fetchone())

    def fetchall(self):
        return [self._convert(r) for r in self._cur.fetchall()]


class _Connection:
    def __init__(self, path):
        self._conn = sqlite3.connect(path)
        self._conn.row_factory = sqlite3.Row
        _register_functions(self._conn)

    def cursor(self, dictionary=False):
        return _Cursor(self._conn.cursor(), dictionary)

    def close(self):
        self._conn.close()


def connect(path):
    if not os.path.exists(path):
        build_demo_database(path)
    return _Connection(path)


# --------------------------------------------------------------------------
# Beispieldaten
# --------------------------------------------------------------------------

DEMO_USER = 'adm'
DEMO_PASSWORD = 'demo'

EMPLOYEES = [
    # kürzel, name, personalnummer, leistungslohn (pw_4)
    ('abe', 'Anna Becker', 1001, 1),
    ('mko', 'Max Koch', 1002, 1),
    ('lsc', 'Lena Schulz', 1003, 1),
    ('tmu', 'Tim Müller', 1004, 1),
    ('swe', 'Sophie Weber', 1005, 1),
    ('jha', 'Jonas Hartmann', 1006, 0),   # kein Leistungslohn
]

ACTIVITIES = ['Kommissionierung', 'Verpackung', 'Wareneingang', 'Retouren', 'Inventur']


def _month_starts(n=3, today=None):
    today = today or date.today()
    first = today.replace(day=1)
    starts = []
    for _ in range(n):
        first = (first - timedelta(days=1)).replace(day=1)
        starts.append(first)
    return starts


def _workdays(month_start):
    d = month_start
    while d.month == month_start.month:
        if d.weekday() < 5:
            yield d
        d += timedelta(days=1)


def build_demo_database(path, seed=42):
    rnd = random.Random(seed)
    tmp_path = f"{path}.{os.getpid()}.tmp"
    if os.path.exists(tmp_path):
        os.remove(tmp_path)
    conn = sqlite3.connect(tmp_path)
    c = conn.cursor()
    c.executescript("""
        CREATE TABLE pw (pw_us TEXT PRIMARY KEY, pw_nam TEXT, pw_pn INTEGER, pw_pw TEXT,
                         pw_exdt TEXT, pw_4 INTEGER);
        CREATE TABLE env (env_key TEXT PRIMARY KEY, env_value TEXT);
        CREATE TABLE provision (pro_id INTEGER PRIMARY KEY AUTOINCREMENT, pro_us TEXT, pro_dt TEXT,
                                pro_ti TEXT, pro_lsn TEXT, pro_su_art REAL);
        CREATE TABLE provabzug (pra_id INTEGER PRIMARY KEY AUTOINCREMENT, pra_us TEXT, pra_dt TEXT,
                                pra_lsn TEXT, pra_su REAL);
        CREATE TABLE zeiterf (zte_id INTEGER PRIMARY KEY AUTOINCREMENT, zte_ma TEXT, zte_dt TEXT,
                              zte_beginn TEXT, zte_ende TEXT, zte_ttkbez TEXT, zte_bem TEXT,
                              zte_bem_tl TEXT, zte_stat INTEGER, zte_us TEXT, zte_ac TEXT);
    """)

    # Benutzer: Demo-Login + Mitarbeitende (ohne gültiges Passwort)
    c.execute("INSERT INTO pw VALUES (?,?,?,?,?,?)",
              (DEMO_USER, 'Demo Admin', 9000, mysql_password(DEMO_PASSWORD), '2099-12-31 00:00:00', 0))
    for us, nam, pn, pw4 in EMPLOYEES:
        c.execute("INSERT INTO pw VALUES (?,?,?,?,?,?)", (us, nam, pn, None, '2099-12-31 00:00:00', pw4))
    c.execute("INSERT INTO env VALUES ('WebPermBericht', ?)", (DEMO_USER,))

    lsn_counter = 600000001
    for month_start in _month_starts(3):
        for day in _workdays(month_start):
            for us, _nam, _pn, _pw4 in EMPLOYEES:
                if rnd.random() < 0.1:          # gelegentlich frei
                    continue
                # Provisionen (mehrere Pakete pro Tag)
                for _ in range(rnd.randint(3, 8)):
                    t = datetime.combine(day, datetime.min.time()) + timedelta(
                        hours=rnd.randint(7, 15), minutes=rnd.randint(0, 59))
                    c.execute("INSERT INTO provision (pro_us, pro_dt, pro_ti, pro_lsn, pro_su_art) VALUES (?,?,?,?,?)",
                              (us, day.isoformat(), t.strftime('%Y-%m-%d %H:%M:%S'), str(lsn_counter),
                               round(rnd.uniform(0.8, 6.5), 2)))
                    lsn_counter += 1
                # Qualitätsabzüge (selten)
                if rnd.random() < 0.08:
                    c.execute("INSERT INTO provabzug (pra_us, pra_dt, pra_lsn, pra_su) VALUES (?,?,?,?)",
                              (us, day.isoformat(), str(lsn_counter - 1), rnd.choice([1, 1, 1, -1])))
                # Zeiterfassung: Vormittag + Nachmittag
                stat = 1
                r = rnd.random()
                if r < 0.04:
                    stat = -2      # nicht genehmigt (Lagerleitung)
                elif r < 0.07:
                    stat = -5      # nicht genehmigt (Geschäftsführung)
                for beg, end in (('07:00', '11:30'), ('12:00', '15:30')):
                    c.execute("""INSERT INTO zeiterf (zte_ma, zte_dt, zte_beginn, zte_ende, zte_ttkbez, zte_bem,
                                 zte_bem_tl, zte_stat, zte_us) VALUES (?,?,?,?,?,?,?,?,?)""",
                              (us, day.isoformat(), beg + ':00', end + ':00', rnd.choice(ACTIVITIES),
                               'Überstunden' if stat < 0 else '', 'bitte prüfen' if stat < 0 else '', stat, 'adm'))
    conn.commit()
    conn.close()
    os.replace(tmp_path, path)   # atomar, falls mehrere Worker gleichzeitig starten


if __name__ == '__main__':
    target = os.environ.get('DEMO_DB_PATH', 'demo.sqlite3')
    build_demo_database(target)
    print(f'Demo-Datenbank erstellt: {target}')
