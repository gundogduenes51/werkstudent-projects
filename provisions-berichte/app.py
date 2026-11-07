# -*- coding: utf-8 -*-
from flask import Flask, render_template, request, send_file, redirect, url_for, session, flash
import os
from functools import wraps
from dotenv import load_dotenv

import pdfkit
from jinja2 import Template
import io
import shutil
import secrets
from datetime import datetime, date, timedelta

import demo_db

load_dotenv()

app = Flask(__name__)
app.secret_key = os.environ.get('FLASK_SECRET_KEY') or secrets.token_hex(32)

# --- DATABASE CONFIGURATION ---
# DB_BACKEND=sqlite (Standard): läuft sofort mit erfundenen Beispieldaten (demo_db.py)
# DB_BACKEND=mysql: Verbindung zu echten MySQL/MariaDB-Servern über Umgebungsvariablen
DB_BACKEND = os.environ.get('DB_BACKEND', 'sqlite').lower()
DEMO_MODE = DB_BACKEND == 'sqlite'
DEMO_DB_PATH = os.environ.get('DEMO_DB_PATH', os.path.join(os.path.dirname(os.path.abspath(__file__)), 'demo.sqlite3'))

DB_USER = os.environ.get('DB_USER', '')
DB_PASSWORD = os.environ.get('DB_PASSWORD', '')

DB_CONFIG_MAIN = {'host': os.environ.get('DB_HOST_MAIN', '127.0.0.1'),
                  'port': int(os.environ.get('DB_PORT_MAIN', 3306))}
DB_CONFIG_LOGISTICS = {'host': os.environ.get('DB_HOST_LOGISTICS', '127.0.0.1'),
                       'port': int(os.environ.get('DB_PORT_LOGISTICS', 3306))}

DB_NAME_MAIN = 'wws'

if DEMO_MODE and not os.path.exists(DEMO_DB_PATH):
    demo_db.build_demo_database(DEMO_DB_PATH)


def get_db_connection(config, db):
    if DEMO_MODE:
        return demo_db.connect(DEMO_DB_PATH)

    import mysql.connector  # nur im MySQL-Betrieb benötigt
    return mysql.connector.connect(
        host=config['host'],
        port=config['port'],
        user=DB_USER,
        password=DB_PASSWORD,
        database=db
    )


@app.context_processor
def inject_demo_info():
    last_month = date.today().replace(day=1) - timedelta(days=1)
    return {
        'demo_mode': DEMO_MODE,
        'demo_user': demo_db.DEMO_USER,
        'demo_password': demo_db.DEMO_PASSWORD,
        'default_month': last_month.month,
        'default_year': last_month.year,
    }

# --- LOGIN DECORATOR ---
def login_required(f):
    @wraps(f)
    def decorated_function(*args, **kwargs):
        if 'logged_in' not in session:
            return redirect(url_for('login'))
        return f(*args, **kwargs)
    return decorated_function

# --- LOGIN PRÜFUNG ---
def check_auth(username, password):
    try:
        conn = get_db_connection(DB_CONFIG_MAIN, DB_NAME_MAIN)
        cursor = conn.cursor(dictionary=True)

        sql = """
            SELECT pw_nam, COUNT(*) AS c, IF(COUNT(*)=1,1,0) AS ok
            FROM pw
            JOIN env ON FIND_IN_SET(pw_us, env_value)
            WHERE env_key = 'WebPermBericht'
              AND pw_exdt > NOW()
              AND pw_pw = PASSWORD(%s)
              AND pw_us = %s
        """
        cursor.execute(sql, (password, username))
        result = cursor.fetchone()
        conn.close()
        if result and result['ok']:
            return result['pw_nam']
        return None
    except Exception as e:
        print(f"Auth Error: {e}")
        return False
    

# --- UNIFIED CSS STYLE ---
COMMON_STYLE = """
    body { font-family: 'Verdana', sans-serif; margin: 30px; color: #000; line-height: 1.4; }
    .page-break { page-break-after: always; }
    .header-table { 
        position: relative; 
        width: 100%; 
        height: 45px; 
        border-bottom: 2px solid #000; 
        margin-bottom: 25px;margin-top: 15px;
        font-weight: bold;
        font-size: 18px;
    }
    .header-left { position: absolute; left: 0; width: 25%; text-align: left;}
    .header-center { 
        position: absolute; 
        left: 25%; 
        width: 50%;
	top: 0; 
        text-align: center; 
    }
    .header-right { position: absolute; right: 0; top:0; width: 25%; text-align: right; }
    .info-line, .data-table th { font-size: 16px; color: #000; font-weight: bold; }
    .info-line { margin-bottom: 25px; }
    .data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    .data-table th { border-bottom: 1.5px solid #000; text-align: right; padding: 10px; text-transform: none; }
    .data-table td { padding: 8px 10px; text-align: right; font-size: 15px; border-bottom: 1px solid #eee; color: #000; }
    .text-left { text-align: left !important; }
    .text-center { text-align: center !important; }
    .text-right { text-align: right !important; }
    .sum-row td { border-top: 2px solid #000; font-weight: bold; padding-top: 10px; font-size: 15px; color: #000; }
    .sub-text { font-style: italic; font-size: 13px; color: #000; display: block; }
"""

# --- HTML TEMPLATES ---
QUALITAET_TEMPLATE = """
<html>
<head><meta charset="UTF-8"><style>""" + COMMON_STYLE + """</style></head>
<body>
    {% for (name, pn, ma), group in groups %}
    <div class="page-break">
        <div class="header-table">
            <span class="header-left">{{ month }} / {{ year }}</span>
            <span class="header-center">Qualit\u00e4tsbonusverrechnung</span> 
            <span class="header-right">{{ generation_date }}</span>
        </div>
        <div class="info-line">
            <strong>Name:</strong> {{ name }} &nbsp;&nbsp; 
            <strong>PN:</strong> {{ pn }} &nbsp;&nbsp; 
            <strong>MA:</strong> {{ ma }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-left">Datum</th>
                    <th class="text-left">LsN</th>
                    <th>Summe</th>
                </tr>
            </thead>
            <tbody>
                {% for row in group %}
                <tr>
                    <td class="text-left">{{ row['Datum'] }}</td>
                    <td class="text-left">{{ row['LsN'] }}</td>
                    <td>{{ "{:,.2f}".format(row['Summe']).replace(',', 'X').replace('.', ',').replace('X', '.') }}</td>
                </tr>
                {% endfor %}
                <tr class="sum-row">
                    <td colspan="2" class="text-left">SUMME</td>
                    {% set total = [] %}
                    {% for r in group %}{% if total.append(r.Summe) %}{% endif %}{% endfor %}
                    <td>{{ "{:,.2f}".format(total|sum).replace(',', 'X').replace('.', ',').replace('X', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    {% endfor %}
</body></html>
"""

STUNDEN_NOT_APPROVED_TEMPLATE = """
<html>
<head><meta charset="UTF-8"><style>""" + COMMON_STYLE + """ .data-table th, .data-table td { text-align: left; }</style></head>
<body>
    {% for (name, pn, ma), group in groups %}
    <div class="page-break">
        <div class="header-table">
            <span class="header-left">{{ month }} / {{ year }}</span>
            <span class="header-center">\u00dcbersicht Stunden - nicht genehmigt</span> 
            <span class="header-right">{{ generation_date }}</span>
        </div>
        <div class="info-line">
            <strong>Name:</strong> {{ name }} &nbsp;&nbsp; 
            <strong>PN:</strong> {{ pn }} &nbsp;&nbsp; 
            <strong>MA:</strong> {{ ma }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Datum</th>
                    <th class="text-center">Beginn</th>
                    <th class="text-center">Ende</th>
                    <th>T\u00e4tigkeit</th>
                    <th>Bemerkung</th>
                </tr>
            </thead>
            <tbody>
                {% for row in group %}
                <tr>
                    <td style="vertical-align: top;">{{ row['Datum'] }}</td>
                    <td class="text-center" style="vertical-align: top;">{{ row['Beginn'] }}</td>
                    <td class="text-center" style="vertical-align: top;">{{ row['Ende'] }}</td>
                    <td style="vertical-align: top;">{{ row['Taetigkeit'] }}</td>
                    <td>
                        <span class="sub-text">Bem_GF_LL: {{ row['Status'] }}</span>
                        {{ row['Bem'] if row['Bem'] else '' }}<br>
                        <span class="sub-text">{{ row['Bem_GF_LL'] if row['Bem_GF_LL'] else '' }}</span>
                    </td>
                </tr>
                {% endfor %}
            </tbody>
        </table>
    </div>
    {% endfor %}
</body></html>
"""

LEISTUNGSLOHN_TEMPLATE = """
<html>
<head><meta charset="UTF-8"><style>""" + COMMON_STYLE + """</style></head>
<body>
    {% for (name, pn, ma), group in groups %}
    <div class="page-break">
        <div class="header-table">
            <span class="header-left">{{ month }}.{{ year }}</span>
            <span class="header-center">\u00dcbersicht Leistungslohn</span> 
            <span class="header-right">{{ generation_date }}</span>
        </div>
        <div class="info-line">
            <strong>Name:</strong> {{ name }} &nbsp;&nbsp; 
            <strong>PN:</strong> {{ pn }} &nbsp;&nbsp; 
            <strong>MA:</strong> {{ ma }}
        </div>
        <table class="data-table">
            <thead><tr><th class="text-left">Datum</th><th>Summe</th><th>Qualit\u00e4tsbonus</th></tr></thead>
            <tbody>
                {% for row in group %}
                <tr>
                    <td class="text-left">{{ row['Datum'] }}</td>
                    <td>{{ "{:,.2f}".format(row['Summe']).replace(',', 'X').replace('.', ',').replace('X', '.') }}</td>
                    <td>{{ "{:,.2f}".format(row['QBSumme']).replace(',', 'X').replace('.', ',').replace('X', '.') }}</td>
                </tr>
                {% endfor %}
                <tr class="sum-row">
                    <td class="text-left">SUMME</td>
                    {% set s_total = [] %}{% set q_total = [] %}
                    {% for r in group %}{% if s_total.append(r.Summe) %}{% endif %}{% if q_total.append(r.QBSumme) %}{% endif %}{% endfor %}
                    <td>{{ "{:,.2f}".format(s_total|sum).replace(',', 'X').replace('.', ',').replace('X', '.') }}</td>
                    <td>{{ "{:,.2f}".format(q_total|sum).replace(',', 'X').replace('.', ',').replace('X', '.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    {% endfor %}
</body></html>
"""

STUNDEN_TEMPLATE = """
<html>
<head><meta charset="UTF-8"><style>""" + COMMON_STYLE + """ 
    .data-table th, .data-table td { text-align: left; } 
</style></head>
<body>
    {% for (name, pn, ma), group in groups %}
    <div class="page-break">
        <div class="header-table">
            <span class="header-left">{{ month }}.{{ year }}</span>
            <span class="header-center">\u00dcbersicht Stunden</span> 
            <span class="header-right">{{ generation_date }}</span>
        </div>
        <div class="info-line">
            <strong>Name:</strong> {{ name }} &nbsp;&nbsp; 
            <strong>PN:</strong> {{ pn }} &nbsp;&nbsp; 
            <strong>MA:</strong> {{ ma }}
        </div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>T\u00e4tigkeit</th>
                    <th>Bemerkung</th>
                    <th class="text-center">Beginn</th>
                    <th class="text-center">Ende</th>
                    <th class="text-right">Std</th>
                    <th>Hinweis</th>
                </tr>
            </thead>
            <tbody>
                {% for row in group %}
                <tr>
                    <td>{{ row['Datum'] }}</td>
                    <td>{{ row['Taetigkeit'] if row['Taetigkeit'] else '' }}</td>
                    <td>{{ row['Bemerkung'] if row['Bemerkung'] else '' }} {{ row['Status'] if row['Status'] else '' }}</td>
                    <td class="text-center">{{ row['Beginn'] if (row['Beginn'] and row['Beginn'] != 'None') else '--:--' }}</td>
                    <td class="text-center">{{ row['Ende'] if (row['Ende'] and row['Ende'] != 'None') else '--:--' }}</td>
                    <td class="text-right">{{ "{:,.2f}".format(row['Std_Dez']).replace('.', ',') }}</td>
                    <td>{{ row['Hinweis'] if row['Hinweis'] else '' }}</td>
                </tr>
                {% endfor %}
                <tr class="sum-row">
                    <td colspan="5">SUMME</td>
                    {% set total_std = [] %}
                    {% for r in group %}{% if total_std.append(r.Std_Dez) %}{% endif %}{% endfor %}
                    <td class="text-right">{{ "{:,.2f}".format(total_std|sum).replace('.', ',') }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
    {% endfor %}
</body></html>
"""

# --- ROUTES ---

@app.route('/login', methods=['GET', 'POST'])
def login():
    if request.method == 'POST':
        username = request.form.get('username')
        password = request.form.get('password')

        user_full_name = check_auth(username, password)
        
        if user_full_name:
            session['logged_in'] = True
            session['username'] = username
            session['full_name'] = user_full_name  
            return redirect(url_for('index'))
        else:
            flash('Login fehlgeschlagen. Bitte Kürzel und Passwort kontrollieren!')
            
    return render_template('login.html')

@app.route('/logout')
def logout():
    session.clear()
    return redirect(url_for('login'))

@app.route('/')
@login_required
def index():
    return render_template('index.html')

@app.route('/generate', methods=['POST'])
@login_required
def generate():
    report_type = request.form.get('report_type')
    m = request.form.get('monat')
    y = request.form.get('jahr')
    gen_time = datetime.now().strftime("%d.%m.%Y %H:%M")

    if report_type == 'leistungslohn':
        sql = """
        SELECT 
            IFNULL(pw.pw_nam, provision.pro_us) AS Name, 
            pw.pw_pn AS PN, 
            provision.pro_us AS MA, 
            DATE_FORMAT(provision.pro_dt, '%d.%m.%Y') AS Datum, 
            CAST(SUM(ROUND(provision.pro_su_art, 2)) AS DECIMAL(20,2)) AS Summe, 
            CAST(ROUND(SUM(provision.pro_su_art) * IF(provision.pro_dt >= '2026-04-15', 0.48, 0.43), 2) AS DECIMAL(20,2)) AS QBSumme 
        FROM provision 
        LEFT JOIN pw ON provision.pro_us = pw.pw_us 
        WHERE MONTH(provision.pro_dt) = %s AND YEAR(provision.pro_dt) = %s AND IFNULL(pw.pw_4, 0) = 1
        GROUP BY Name, PN, MA, Datum
        ORDER BY PN ASC, Datum ASC;
        """
        config, db, tmpl, file_prefix, params = DB_CONFIG_MAIN, 'wws', LEISTUNGSLOHN_TEMPLATE, "UebersichtLeistungslohn", (int(m), int(y))
    
    elif report_type == 'stunden':
        sql = """
        SELECT * FROM (
            SELECT 
                IFNULL(p.pw_nam, z.zte_ma) AS Name, p.pw_pn AS PN, z.zte_ma AS MA, 
                DATE_FORMAT(z.zte_dt, '%d.%m.%Y') AS Datum, 
                TIME_FORMAT(z.zte_beginn, '%H:%i') AS Beginn, 
                TIME_FORMAT(z.zte_ende, '%H:%i') AS Ende, 
                ROUND(SUM(TIME_TO_SEC(TIMEDIFF(z.zte_ende, z.zte_beginn))) / 3600, 2) AS Std_Dez, 
                z.zte_ttkbez AS Taetigkeit, z.zte_bem AS Bemerkung, '' AS Status, z.zte_bem_tl AS Hinweis 
            FROM zeiterf z 
            LEFT JOIN wws.pw p ON z.zte_ma = p.pw_us 
            WHERE MONTH(z.zte_dt) = %s AND YEAR(z.zte_dt) = %s AND z.zte_stat > 0 
            GROUP BY Name, p.pw_pn, z.zte_ma, z.zte_dt, z.zte_beginn, z.zte_ende, z.zte_ttkbez, z.zte_bem, z.zte_bem_tl
            UNION ALL 
            SELECT 
                IFNULL(p.pw_nam, z.zte_ma) AS Name, p.pw_pn AS PN, z.zte_ma AS MA, 
                DATE_FORMAT(z.zte_dt, '%d.%m.%Y') AS Datum, 
                TIME_FORMAT(z.zte_beginn, '%H:%i') AS Beginn, 
                TIME_FORMAT(z.zte_ende, '%H:%i') AS Ende, 
                0 AS Std_Dez, z.zte_ttkbez AS Taetigkeit, 
                z.zte_bem AS Bemerkung, 
                CONCAT('nicht gen.', CASE WHEN z.zte_stat = -5 THEN ' GF' WHEN z.zte_stat = -2 THEN ' LL' ELSE '' END) AS Status, 
                z.zte_bem_tl AS Hinweis 
            FROM zeiterf z 
            LEFT JOIN wws.pw p ON z.zte_ma = p.pw_us 
            WHERE MONTH(z.zte_dt) = %s AND YEAR(z.zte_dt) = %s AND z.zte_stat < 0 
            GROUP BY Name, p.pw_pn, z.zte_ma, z.zte_dt, z.zte_beginn, z.zte_ende, z.zte_ttkbez, z.zte_bem, z.zte_bem_tl, z.zte_stat 
            HAVING Ende <> '24:00'
        ) AS combined ORDER BY PN ASC, Datum ASC, Beginn ASC
        """
        config, db, tmpl, file_prefix, params = DB_CONFIG_LOGISTICS, 'logistik', STUNDEN_TEMPLATE, "UebersichtStunden", (int(m), int(y), int(m), int(y))
    
    elif report_type == 'stunden_nicht_genehmigt':
        sql = """
        SELECT
          DATE_FORMAT(z.zte_dt, '%d.%m.%Y') AS Datum,
          IF(p.pw_nam IS NULL, z.zte_ma, p.pw_nam) AS Name,
          p.pw_pn AS PN,
          z.zte_ma AS MA,
          TIME_FORMAT(z.zte_beginn, '%H:%i') AS Beginn,
          TIME_FORMAT(z.zte_ende, '%H:%i') AS Ende,
          z.zte_ttkbez AS Taetigkeit,
          z.zte_bem AS Bem,
          CONCAT('nicht gen.', CASE WHEN z.zte_stat = -5 THEN ' GF' WHEN z.zte_stat = -2 THEN ' LL' ELSE '' END) AS Status,
          z.zte_bem_tl AS Bem_GF_LL
        FROM zeiterf z
        LEFT JOIN wws.pw p ON z.zte_ma = p.pw_us
        WHERE MONTH(z.zte_dt) = %s AND YEAR(z.zte_dt) = %s AND z.zte_stat < 0
        GROUP BY Name, p.pw_pn, z.zte_ma, z.zte_dt, z.zte_beginn, z.zte_ende, z.zte_ttkbez, z.zte_bem, z.zte_bem_tl, z.zte_stat
        HAVING Ende <> '24:00' AND Ende <> '24:00:00'
        ORDER BY PN ASC, Datum ASC, Beginn ASC;
        """
        config, db, tmpl, file_prefix, params = DB_CONFIG_LOGISTICS, 'logistik', STUNDEN_NOT_APPROVED_TEMPLATE, "UebersichtStundenNichtGenehmigt", (int(m), int(y))

    elif report_type == 'qualitaetsbonusverrechnung':
        sql = """
        SELECT
          IF(pw.pw_nam IS NULL, provabzug.pra_us, pw.pw_nam) AS Name,
          pw.pw_pn AS PN,
          provabzug.pra_us AS MA,
          DATE_FORMAT(provabzug.pra_dt, '%d.%m.%Y') AS Datum,
          provabzug.pra_lsn AS LsN,
          (
            (SUM(IF(provabzug.pra_su >= 0, 1, 0)) - SUM(IF(provabzug.pra_su < 0, 1, 0)))
            * IF(
                provabzug.pra_dt >= '2011-08-02'
                AND NOT (
                  provabzug.pra_dt = '2011-08-31'
                  AND provabzug.pra_lsn LIKE '6%Korr%'
                ),
                -15,
                -20
            )
          ) AS Summe
        FROM provabzug
        LEFT JOIN pw ON provabzug.pra_us = pw.pw_us
        WHERE MONTH(provabzug.pra_dt) = %s AND YEAR(provabzug.pra_dt) = %s
        GROUP BY Name, PN, MA, Datum, LsN
        HAVING MA NOT LIKE '%% %%'
        ORDER BY MA, provabzug.pra_dt;
        """
        config, db, tmpl, file_prefix, params = DB_CONFIG_MAIN, 'wws', QUALITAET_TEMPLATE, "Qualitaetsbonusverrechnung", (int(m), int(y))

    # Daten abrufen
    conn = get_db_connection(config, db)
    cursor = conn.cursor(dictionary=True)
    cursor.execute(sql, params)
    rows = cursor.fetchall()
    conn.close()

    if not rows: return "Daten nicht gefunden!", 404

    grouped = {}
    for row in rows:
        for k in ['Summe', 'QBSumme', 'Std_Dez']:
            if k in row:
                row[k] = float(row[k]) if row[k] is not None else 0.0
        
        # PN NULL-Prüfung
        pn_val = int(row.get('PN')) if row.get('PN') is not None else 0
        
        key = (row['Name'], pn_val, row['MA'])
        if key not in grouped: grouped[key] = []
        grouped[key].append(row)

    # PDF erstellen
    html = Template(tmpl).render(
        groups=grouped.items(), 
        month=f"{int(m):02d}", 
        year=y, 
        generation_date=gen_time
    )
    
    path_wkhtmltopdf = os.environ.get('WKHTMLTOPDF_PATH') or shutil.which('wkhtmltopdf') or '/usr/bin/wkhtmltopdf'
    config_pdf = pdfkit.configuration(wkhtmltopdf=path_wkhtmltopdf)
    pdf = pdfkit.from_string(html, False, configuration=config_pdf, options={'encoding': "UTF-8", 'quiet': ''})
    
    return send_file(
        io.BytesIO(pdf), 
        download_name=f"{file_prefix}_{y}_{int(m):02d}.pdf", 
        as_attachment=True, 
        mimetype='application/pdf'
    )

if __name__ == '__main__':
    # Debug nur lokal über FLASK_DEBUG=true aktivieren, nie auf Servern
    app.run(host=os.environ.get('FLASK_HOST', '127.0.0.1'), port=int(os.environ.get('PORT', 5000)), debug=os.environ.get('FLASK_DEBUG', 'false').lower() == 'true')