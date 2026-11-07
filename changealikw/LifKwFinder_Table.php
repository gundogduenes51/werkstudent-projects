<?php

require_once "LifKwFinder_Database.php";
require_once "LifKwFinder_Settings.php";
require_once "LifKwFinder_Logger.php";
require_once 'SlackWebhook.php';

class LifKwFinder_Table extends LifKwFinder_Base
{
    protected $db; #intended to hold the database connection object
    private $servername;

    public function __construct($servername, $env = 'TEST', $schema = null, $prefix = null)
    {
        parent::__construct();
        $this->servername = $servername;
        $this->db = new LifKwFinder_Database($servername);
    }

    public function sendSlackmessage(string $lifn, string $lifname, string $kwnew, array $kwOldCounts) {

        $webhookUrl = LifKwFinder_Settings::getWebHookUrl();

        if (empty($webhookUrl)) {
            // Demo-Betrieb: keine Slack-Anbindung konfiguriert -> Nachricht nur ins Log schreiben
            LifKwFinder_Logger::log("Slack deaktiviert (SLACK_WEBHOOK_URL leer). Lieferant {$lifn}: KW -> " . ($kwnew === '' ? '(leer)' : $kwnew));
            return;
        }

        $slack = new SlackWebhook($webhookUrl);



        if (empty($kwnew)) {
            $kwnew = '(leer)';
        }

        $title_tpl = 'Änderung der KW-Werte für Lieferant %s (%s)';
        $text_tpl = 'es wurden %s Artikel von KW-Eintrag %s auf %s geändert';
        $full_text = '';

        foreach ($kwOldCounts as $kwold => $menge) {
            $kwold = str_replace("'", "", $kwold);
            if (empty($kwold)) {
                $kwold = '(leer)';
            }
            $full_text .= sprintf($text_tpl, $menge, $kwold, $kwnew) . PHP_EOL;
        }

        $slack->sendAttachment(
            sprintf($title_tpl, $lifn, $lifname),
            trim($full_text)
        );    }

    public function getLifName($lifn)
    {
        $mysqli = $this->db->mysqli();

        $lif_n_esc = $mysqli->real_escape_string($lifn);

        $sql = "SELECT lif_nam FROM liefer WHERE lif_n = '{$lifn}'";
        $result = $mysqli->query($sql);
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            return $row['lif_nam'];
        }else{
            return null;
        }
    }
    public function findLifKw($lifn){

        $mysqli = $this->db->mysqli();

        $lif_n_esc = $mysqli->real_escape_string($lifn);

        $sql = "
        SELECT IFNULL(ali_kw, '') AS ali_kw, COUNT(*) AS count
        FROM ali
        WHERE ali_lif BETWEEN 90000 AND 90999
          AND ali_lif NOT IN (90999)
          AND ali_lif = '{$lif_n_esc}'
        GROUP BY ali_kw
        ORDER BY ali_kw
    ";

        $res = $this->db->query($sql);
        if ($res === false) {
            throw new Exception("Query failed in findLifKw(): " . $this->db->error);
        }
        $kw_data = [];
        while ($row = $res->fetch_assoc()) {
            $kw_data[] = $row;
        }

        return $kw_data;
    }


    public function updateKw($lifn, $kwList, $kwNeu){
        if (empty($kwList) || empty($lifn) || !isset($kwNeu)) {
            return 0;
        }
        $mysqli = $this->db->mysqli();

        $kwNeu_esc = $mysqli->real_escape_string($kwNeu);

        // --- ADD THE NECESSARY ARRAY-TO-STRING CONVERSION ---
        $kwList_esc = array_map(function ($kw) use ($mysqli) {
            // Escape each keyword for security
            return $mysqli->real_escape_string($kw);
        }, $kwList);

        // Create the quoted, comma-separated string: "'KW1','KW2','KW3'"
        $inList = "'" . implode("','", $kwList_esc) . "'";

        $sqlSelect = "
            SELECT IFNULL(ali_kw, '') AS kw, COUNT(*) AS cnt
            FROM ali
            WHERE ali_lif = '{$lifn}'
              AND ali_lif BETWEEN 90000 AND 90999
              AND ali_lif NOT IN (90999)
              AND IFNULL(ali_kw, '') IN ({$inList})
            GROUP BY ali_kw
        ";

        $resSelect = $this->db->query($sqlSelect);
        $kwOldCounts = [];
        if ($resSelect) {
            while ($row = $resSelect->fetch_assoc()) {
                $kwOldCounts[$row['kw']] = $row['cnt'];
            }
        }

        $sql = "
        UPDATE ali 
        SET ali_kw = '{$kwNeu_esc}'
        WHERE ali_lif BETWEEN 90000 AND 90999
          AND ali_lif NOT IN (90999)
          AND ali_lif = '{$lifn}'
          AND IFNULL(ali_kw, '') IN ({$inList})  
    ";

        $logMessage = "KW Aktualisierung durchgeführt. Befehl: " . $sql;
        LifKwFinder_Logger::log($logMessage);
//        return $sql; // Return the SQL for testing
        $this->db->query($sql);

        $affectedRows = $this->db->mysqli()->affected_rows;
        if ($affectedRows > 0) {
            $lifName = $this->getLifName($lifn);
            $this->sendSlackmessage($lifn, $lifName, $kwNeu, $kwOldCounts);
        }
        return $affectedRows; // Return the number of affected rows
    }
}