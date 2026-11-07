<?php
/**
 * Demo-Hilfe: erzeugt eine Time-Organizer-Exportdatei (.asc) mit fiktiven
 * Anwesenheiten fuer den Vormonat, passend zu den Demo-Daten in docker/initdb.
 * Format pro Zeile: PN;Name;Vorname;Nachname;TT.MM.JJJJ;Beginn;Ende
 */
require_once 'AbrSettings.php';

if (ENVIRONMENT !== 'demo') {
    http_response_code(404);
    exit;
}

$employees = [
    [1001, 'Anna', 'Becker'],
    [1002, 'Max', 'Koch'],
    [1003, 'Lena', 'Schulz'],
    [1004, 'Tim', 'Müller'],
    [1005, 'Sophie', 'Weber'],
    [1006, 'Jonas', 'Hartmann'],
];

$start = new DateTime('first day of last month');
$end   = new DateTime('first day of this month');
$lines = [];

// Bewusste Luecke (passt zu docker/initdb): Tim Müller hat am ersten Werktag ab dem 10. keine Anwesenheit,
// obwohl in der Zeiterfassung eine Schulung eingetragen ist -> Prüfschritt meldet genau diesen Eintrag.
$gap = (clone $start)->modify('+9 days');
if ((int)$gap->format('N') === 6) $gap->modify('+2 days');
if ((int)$gap->format('N') === 7) $gap->modify('+1 day');

for ($d = clone $start; $d < $end; $d->modify('+1 day')) {
    if ((int)$d->format('N') >= 6) {
        continue; // Wochenende
    }
    foreach ($employees as [$pn, $vorname, $nachname]) {
        if ($pn === 1004 && $d->format('Y-m-d') === $gap->format('Y-m-d')) {
            continue;
        }
        $lines[] = implode(';', [
            $pn,
            "{$nachname}, {$vorname}",
            $vorname,
            $nachname,
            $d->format('d.m.Y'),
            '06:30',
            '16:30',
        ]);
    }
}

$filename = 'Zeiten_' . $start->format('Y_m') . '.asc';
header('Content-Type: text/plain; charset=ISO-8859-1');
header('Content-Disposition: attachment; filename="' . $filename . '"');
// Original-Exporte sind latin1-kodiert
echo mb_convert_encoding(implode("\r\n", $lines) . "\r\n", 'ISO-8859-1', 'UTF-8');
