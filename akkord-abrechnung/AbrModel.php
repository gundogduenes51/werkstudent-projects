<?php

require_once "AbrTable.php";
require_once "AbrSettings.php";
require_once 'SshHelper.class.php';
require_once 'mysqli2.php';


class AbrModel extends AbrBase
{

    public $table;
    public $tableClassName;
    public $debug;
    /**
     * @var AbrSettings
     */
    protected $settings;

    public $dryRun ;
    //F2
    private $hostF2;
    private $userF2;
    private $passF2;
    private $serverConfigF2;

    //Linux2
    public $hostLinux2;
    public $userLinux2;
    public $passLinux2;
    private $serverConfigLinux2;
    public $startDate;
    public $endDate;

    public $month;
    public $year;

    private $db_z;
    private $db_f2;


    /**
     *
     */
    public function __construct()
    {
        $this->settings = AbrSettings::getInstance();

        $resolvePass = function(array $cfg): string {
            if (ENVIRONMENT == 'TEST') {
                // If pass is a file path
                if (!is_null($cfg['pass']) && is_string($cfg['pass']) && file_exists($cfg['pass'])) {
                    $pw = file_get_contents($cfg['pass']);
                    if ($pw === false) {
                        throw new Exception("Password file cannot be read: " . $cfg['pass']);
                    }
                    return trim($pw);
                }
                // If pass is a password text
                if (isset($cfg['pass']) && is_string($cfg['pass']) && !is_null($cfg['pass'])) {
                    return $cfg['pass'];
                }

                if (is_null($cfg['pass']) && !is_null($cfg['config']) && file_exists($cfg['config'])) {
                    $pw = file_get_contents($cfg['config']);
                    if ($pw === false) {
                        throw new Exception("config file cannot be read: " . $cfg['config']);
                    }
                    return trim($pw);
                }
                throw new Exception("No password resolved for host " . ($cfg['host'] ?? '?'));
            } else {
                // No pass or empty string: read config
                if (!isset($cfg['pass']) || $cfg['pass'] === '' || $cfg['pass'] === null) {
                    if (empty($cfg['config']) || !is_readable($cfg['config'])) {
                        throw new Exception("Password file not readable: " . ($cfg['config'] ?? '(unset)'));
                    }
                    $pw = file_get_contents($cfg['config']);
                    if ($pw === false) {
                        throw new Exception("Password file cannot be read: " . $cfg['config']);
                    }
                    return trim($pw);
                }

                // If pass is a filepath
                if (is_string($cfg['pass']) && file_exists($cfg['pass'])) {
                    $pw = file_get_contents($cfg['pass']);
                    if ($pw === false) {
                        throw new Exception("Password file cannot be read: " . $cfg['pass']);
                    }
                    return trim($pw);
                }

                // If pass is a string
                if (is_string($cfg['pass'])) {
                    return $cfg['pass'];
                }

                throw new Exception("No password resolved for host " . ($cfg['host'] ?? '?'));
            }
        };
        try {
            // --- f2linux2 ---
            $this->serverConfigF2 = $this->settings->getServerConfig('f2linux2');
            $this->hostF2 = $this->serverConfigF2['host'];
            $this->userF2 = $this->serverConfigF2['user'];
            $this->passF2 = $resolvePass($this->serverConfigF2);

            // --- linux2 ---
            $this->serverConfigLinux2 = $this->settings->getServerConfig('linux2');
            $this->hostLinux2 = $this->serverConfigLinux2['host'];
            $this->userLinux2 = $this->serverConfigLinux2['user'];
            $this->passLinux2 = $resolvePass($this->serverConfigLinux2);

            if (ENVIRONMENT == 'TEST') {
                $this->db_z = new mysqli2(
                    $this->hostLinux2, $this->userLinux2, $this->passLinux2,
                    $this->serverConfigLinux2['schema'] ?? "wws"
                );
                $this->db_f2 = new mysqli2(
                    $this->hostF2, $this->userF2, $this->passF2,
                    $this->serverConfigF2['schema'] ?? "wws"
                );
            } else {
                $this->db_z = new mysqli2(
                    $this->hostLinux2, $this->userLinux2, $this->serverConfigLinux2['pass'],
                    $this->serverConfigLinux2['schema'] ?? "wws"
                );
                $this->db_f2 = new mysqli2(
                    $this->hostF2, $this->userF2, $this->serverConfigF2['pass'],
                    $this->serverConfigF2['schema'] ?? "wws"
                );
            }

        } catch (Exception $e) {
            AbrLogger::error("DB init failed: " . $e->getMessage());
            throw new Exception($e);
        }


//        if (ENVIRONMENT == 'test') {
//            $this->db_z->select_db('test_z_wws');
//            $this->db_f2->select_db('test_f2_logistik');
//        }else{
//            $this->db_z->select_db('wws');
//            $this->db_f2->select_db('logistik');
//        }

        $this->switch_dbf2_schema('logistik');

        $this->startDate = date('Y-m-01', strtotime('first day of last month'));
        $this->endDate = date('Y-m-d', strtotime('first day of this month'));

        // Get the month and year from startDate
        $date = new DateTime($this->startDate);
        $this->month = $date->format('m');  // Extracts the month (01 to 12)
        $this->year = $date->format('Y');   // Extracts the year (e.g., 2025)

        $this->dryRun = (int)(getenv('DRY_RUN') ?: 0); // 1 = SQL nur anzeigen, nicht ausfuehren
        $appDbServerKey = (ENVIRONMENT === 'TEST') ? 'localhost' : 'linux2';

        $this->table = new AbrTable($appDbServerKey, ENVIRONMENT);
        parent::__construct();
    }

    public function stepUp(){
        if($this->table->getStepNr() == 6){
            $this->setStepNr(1);
            $this->resetBashSteps();
            $this->resetKrankTable();
            $this->resetExcelTable();
            $this->clearUploads();
        }else {
            return $this->table->stepUp();
        }
    }
    function clearUploads() {
        $dir = '/var/www/uploads';

        if (!is_dir($dir)) {
//            echo "<div class='alert alert-danger'>Uploads diectory not found!</div>";
            return false;
        }

        $files = glob($dir . '/*');
        $deletedCount = 0;

        foreach ($files as $file) {
            if (is_file($file)) {
                if (unlink($file)) {
                    $deletedCount++;
                }
            } elseif (is_dir($file)) {
                array_map('unlink', glob("$file/*"));
                rmdir($file);
            }
        }

//        echo "<div class='alert alert-success'>Uploads cleared. Deleted files: {$deletedCount}</div>";
        return true;
    }

    public function getAkkordStatus()
    {
        return $this->table->getAkkordStatus();
    }

    public function stepDown(){
        return $this->table->stepDown();
    }
    public function getStepNr(){
        return $this->table->getStepNr();
    }

    public function setStepNr($stepNr){
        return $this->table->setStepNr($stepNr);
    }

    public function getFilePath()
    {
        return $this->table->getFilePath();
    }
    public function getFilePathLast()
    {
        return $this->table->getFilePathLast();
    }

    public function resetStepNr()
    {
        return $this->table->resetStepNr();
    }

    public function checkFileUpload()
    {
        return $this->table->checkFileUpload();
    }

    public function checkStep2()
    {
        return $this->table->checkStep2();
    }

    public function checkStep2to5Done(): bool
    {
        return $this->table->checkStep2to5Done() === 4;
    }
    public function updateColumnValue($column, $value)
    {
        return $this->table->updateColumnValue($column, $value);
    }

    public function getColumnValue($column)
    {
        return $this->table->getColumnValue($column);
    }

    public function resetBashSteps(){
        return $this->table->resetBashSteps();
    }

    public function resetKrankTable()
    {
        return $this->table->resetKrankTable();
    }
    public function resetExcelTable()
    {
        return $this->table->resetExcelTable();
    }
    public function getKrankInputs()
    {
        return $this->table->getKrankInputs();
    }
    public function getExcelInputs()
    {
        return $this->table->getExcelInputs();
    }
    public function createStepLog(){
        return $this->table->createStepLog();
    }

    public function isCurrentMonthAbgeschlossen()
    {
        $akkord = $this->getAkkordStatus();

        if ($akkord === null || !isset($akkord['date'], $akkord['status'])) {
            return false;
        }

        $date = DateTime::createFromFormat('Y-m-d H:i:s', $akkord['date']);
        if (!$date) {
            try {
                $date = new DateTime($akkord['date']);
            } catch (Exception $e) {
                return false;
            }
        }

        $currentDate = new DateTime();
        $currentMonth = $currentDate->format('m');
        $currentYear  = $currentDate->format('Y');

        $isCurrentMonth = (
            $date->format('Y') === $currentYear &&
            $date->format('m') === $currentMonth
        );

        $isAbgeschlossen = strtolower(trim($akkord['status'])) === 'abgeschlossen';

        // Debug
//        echo "<pre>";
//        echo "Akkord date: " . $date->format('Y-m-d H:i:s') . "\n";
//        echo "Current month: {$currentYear}-{$currentMonth}\n";
//        echo "Status: {$akkord['status']}\n";
//        echo "isCurrentMonth: " . ($isCurrentMonth ? 'true' : 'false') . "\n";
//        echo "isAbgeschlossen: " . ($isAbgeschlossen ? 'true' : 'false') . "\n";
//        echo "</pre>";

        return $isCurrentMonth && $isAbgeschlossen;
    }

    public function saveKrankInputsInMysql($krankArray)
    {
        if (!empty($krankArray)) {
            try {
                $result = $this->table->resetKrankTable();

                if (!$result) {
                    echo "Failed to delete old krank entries." . PHP_EOL;
                    exit(1);
                } else {
//                    echo "Old krank entries deleted successfully." . PHP_EOL;

                }
            } catch (Exception $e) {
                echo "Error while deleting old krank data: " . $e->getMessage() . PHP_EOL;
            }

            foreach ($krankArray as $entry) {
                list($startDate, $endDate, $kuerzel) = $entry;

                try {
                    $sql = $this->table->saveKrankInputsInMysql($startDate, $endDate, $kuerzel);

                    if (!$sql) {
                        echo "Failed to add krank entry for $kuerzel" . PHP_EOL;
                    } else {
//                        echo "Successfully added krank entry: $kuerzel for $startDate to $endDate" . PHP_EOL;
                    }
                } catch (Exception $e) {
                    echo "Error while inserting krank data: " . $e->getMessage() . PHP_EOL;
                }
            }
        } else {
            echo "No Krank inputs found. No SQL to execute." . PHP_EOL;
        }
    }

    public function saveExcelInputsInMysql($excelArray)
    {
        if (empty($excelArray)) {
            return;
        }
        try {
            $result = $this->table->resetExcelTable();

            if (!$result) {
                echo "Failed to delete old Excel entries." . PHP_EOL;
                exit(1);
            } else {
//                echo "Old Excel entries deleted successfully." . PHP_EOL;
            }
        } catch (Exception $e) {
                echo "Error while deleting old Excel data: " . $e->getMessage() . PHP_EOL;
        }

        foreach ($excelArray as $entry) {
            list($kuerzel, $lsn) = $entry;

            try {
                $sql = $this->table->saveExcelInputsInMysql($kuerzel, $lsn);

                if (!$sql) {
                    echo "Failed to add Excel entry for $kuerzel" . PHP_EOL;
                } else {
//                    echo "Successfully added Excel entry: Kürzel $kuerzel with LSN $lsn" . PHP_EOL;
                }
            } catch (Exception $e) {
                echo "Error while inserting Excel data: " . $e->getMessage() . PHP_EOL;
            }
        }
    }
    

























    public function bashWorkflowFileUpload($fileName)
    {
        SshHelper::disconnect();
        if (SshHelper::connect($this->hostLinux2 , $this->userLinux2,$this->passLinux2, 22)) {
//            echo "this works" . $fileName . PHP_EOL;
//            echo $fileName;

            $remoteDir = rtrim(getenv('REMOTE_UPLOAD_DIR') ?: '/tmp', '/') . '/';
            if (SshHelper::ssh_upload_file($fileName, $remoteDir . basename($fileName))) {
                $_SESSION['fileUploaded'] = true;
//                echo "File uploaded successfully!";

                $this->updateColumnValue('file_upload', 1);
                SshHelper::disconnect();
                return true;
            }else{
                echo "this doesnt work either";
            }
//	    echo 'connected';
//	    return true;
        }
        return false;

    }

    public function processKrankInputs($krankArray)
    {
        if (!empty($krankArray)) {

            $queryTemplate = "
            UPDATE provision 
            SET pro_us = CONCAT(pro_us, ' kein Leistungslohn','')
            WHERE pro_us = '%s' 
            AND pro_dt BETWEEN '%s' AND '%s';
        ";

            foreach ($krankArray as $entry) {
                list($startDate, $endDate, $kuerzel) = $entry;

                $sql = sprintf(
                    $queryTemplate,
                    $kuerzel, // pro_us matching Kuerzel
                    $startDate, // krank start date
                    $endDate, // krank end date
                );

                if ($this->getColumnValue('bash_krank') == 0) {
                    try {
                        $result1 = $this->db_z->query($sql);
                        $this->switch_dbf2_schema('logistik');
                        $result2 = $this->db_f2->query($sql);
                        //$result1 = true;
                        //$result2 = true;
                        if ($result1 && $result2) {
//                            $output = SshHelper::executeSSHCommand($this->hostF2, "mysql --defaults-extra-file=~/.my.cnf -e \"$sql\" logistik");
//                            $output2 = SshHelper::executeSSHCommand($this->hostF2, "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$sql\" wws");
//                            echo "Successfully executed query on f2linux2 and linux2." . PHP_EOL;
                            $this->updateColumnValue('bash_krank', 1);
                        } else {
                            echo "Error executing SQL: " . $this->db_f2->error . $this->db_z->error . PHP_EOL;
                            $this->updateColumnValue('bash_krank', 0);
                        }
                    } catch (Exception $e) {
                        echo "Error executing SQL query : " . $e->getMessage() . PHP_EOL;
                        $this->updateColumnValue('bash_krank', 0);
                    }
                }else{
                    echo 'bash_krank already done.' . PHP_EOL;
                }
            }
        } else {
            echo "No Krank inputs found. No SQL to execute." . PHP_EOL;
            $this->updateColumnValue('bash_krank', -1);

        }
    }

    public function previewKrankInputs($krankArray)
    {
        if (!empty($krankArray)) {
            $queryTemplate = "
            UPDATE provision 
            SET pro_us = CONCAT(pro_us, ' kein Leistungslohn','')
            WHERE pro_us = '%s' 
            AND pro_dt BETWEEN '%s' AND '%s';
        ";

            foreach ($krankArray as $entry) {
                list($startDate, $endDate, $kuerzel) = $entry;

                $sql = sprintf(
                    $queryTemplate,
                    $kuerzel,
                    $startDate,
                    $endDate,
                );
                if ($this->dryRun == 1){
                    echo "<div class='alert alert-primary' role='alert'> <pre class='sql-output'>$sql</pre> </div>";
                }
            }
        } else {
            echo "No Krank inputs found. No SQL to execute." . PHP_EOL;
        }
    }

    public function previewExcelInputs($excelArray)
    {
        if (empty($excelArray)) {
            echo "No Excel inputs found. No SQL to execute." . PHP_EOL;
            $this->updateColumnValue('bash_excel', -1);
            return;
        }
            foreach ($excelArray as $entry) {
                list($kuerzel, $lsn) = $entry;

                $kuerzel = trim($kuerzel);
                $lsn = trim($lsn);

                $sql = "
                UPDATE provision 
                SET pro_us = CONCAT(pro_us, ' kein Leistungslohn', '')
                WHERE pro_us = '$kuerzel' 
                AND pro_lsn = '$lsn';
            ";

                $sql2= "
                UPDATE provabzug 
                SET pra_us = CONCAT(pra_us, ' kein Leistungslohn', '')
                WHERE pra_us = '$kuerzel' 
                AND pra_lsn = '$lsn';
            ";
                if ($this->dryRun == 1){

                echo "<div class='alert alert-primary' role='alert'> ";
                echo "mysql --defaults-extra-file=~/.my.cnf -e \"$sql\" " . PHP_EOL;
                echo "</div>";
                echo "<div class='alert alert-primary' role='alert'> ";
                echo "mysql --defaults-extra-file=~/.my.cnf -e \"$sql2\" logistik\n" . PHP_EOL;
                echo "</div>";
                echo "<div class='alert alert-primary' role='alert'> ";
                echo "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$sql\" \n" . PHP_EOL;
                echo "</div>";
                echo "<div class='alert alert-primary' role='alert'> ";
                echo "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$sql2\" wws\n" . PHP_EOL;
                echo "</div>";
                }
            }
    }

    public function processExcelInputs($excelArray)
    {
        if (empty($excelArray)) {
            echo "No Excel inputs found. No SQL to execute." . PHP_EOL;
            $this->updateColumnValue('bash_excel', -1);
            return;
        }
            foreach ($excelArray as $entry) {
                list($kuerzel, $lsn) = $entry;

                $kuerzel = trim($kuerzel);
                $lsn = trim($lsn);
                $sql = "
                UPDATE provision 
                SET pro_us = CONCAT(pro_us, ' kein Leistungslohn', '')
                WHERE pro_us = '$kuerzel' 
                AND pro_lsn = '$lsn';
            ";

                $sql2= "
                UPDATE provabzug 
                SET pra_us = CONCAT(pra_us, ' kein Leistungslohn', '')
                WHERE pra_us = '$kuerzel' 
                AND pra_lsn = '$lsn';
            ";

                if ($this->dryRun == 1) {
                    echo "<div class='alert alert-primary' role='alert'> ";

                    echo "mysql --defaults-extra-file=~/.my.cnf -e \"$sql\" \n";
                    echo "mysql --defaults-extra-file=~/.my.cnf -e \"$sql2\" logistik\n";
                    echo "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$sql\" \n";
                    echo "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$sql2\" wws\n";

                    echo "</div>";
                    $this->updateColumnValue('bash_excel', 1);
                } else {
                    if ($this->getColumnValue('bash_excel') == 0){
                        try {

                                $this->switch_dbf2_schema('logistik');
                                $output1 = $this->db_f2->query($sql);
                                $output2 = $this->db_f2->query($sql2);
                                $output3 = $this->db_z->query($sql);
                                $output4 = $this->db_z->query($sql2);

                            if (!$output1) {
                                    echo "Error executing SQL: " . $this->db_f2->error . PHP_EOL;
                                    $this->updateColumnValue('bash_excel', 0);
                                }elseif (!$output2){
                                    echo "Error executing SQL: " . $this->db_f2->error . PHP_EOL;
                                    $this->updateColumnValue('bash_excel', 0);
                                }elseif (!$output3){
                                    echo "Error executing SQL: " . $this->db_z->error . PHP_EOL;
                                    $this->updateColumnValue('bash_excel', 0);
                                }elseif (!$output4){
                                    echo "Error executing SQL: " . $this->db_z->error . PHP_EOL;
                                    $this->updateColumnValue('bash_excel', 0);
                                }else {
//                                    echo "Successfully executed query on f2linux2." . PHP_EOL;
                                    $this->updateColumnValue('bash_excel', 1);
                                }
                        } catch (Exception $e) {
                            echo "Error executing SQL query: " . $e->getMessage() . PHP_EOL;
                            $this->updateColumnValue('bash_excel', 0);
                        }
                    }else{
                        echo "bash_excel already done." . PHP_EOL;
                    }
                }
            }

    }

    public function bashWorkflowStep1(string $filename)
    {
        // $filename should be just the basename you stored (e.g. "64f..-to-zeiten.asc")
        $localPath = "/var/www/uploads/" . $filename;

        try {
            if ($this->dryRun == 1) {
                echo "<div class='alert alert-primary' role='alert'><pre class='sql-output'>Import: {$localPath}</pre></div>";
                // simulate the two-phase flag
                $this->updateColumnValue("bash_step_1", 1);
                return;
            }

            $current = (int)$this->getColumnValue('bash_step_1'); // expect 0,1,2

            if ($current === 2) {
                echo "bash_step_1 already done\n";
                return;
            }

            $ok = $this->importTimeOrganizerFile($localPath);

            if (!$ok) {
                // keep 0 or revert to 0 on error
                if ($current === 0) $this->updateColumnValue("bash_step_1", 0);
                // if it was 1 already, leave it or set to 1 again
                return;
            }

            // Success path: advance state like your old logic
            if ($current === 0) {
                $this->updateColumnValue("bash_step_1", 1);
            } elseif ($current === 1) {
                $this->updateColumnValue("bash_step_1", 2);
            } else {
                // if somehow was neither 0 nor 1, set to 2 as “fully done”
                $this->updateColumnValue("bash_step_1", 2);
            }

            // Optional: archive the file (local archive instead of remote)
            // $archiveDir = "/var/www/to_archive/";
            // if (!is_dir($archiveDir)) mkdir($archiveDir, 0775, true);
            // @rename($localPath, $archiveDir . basename($localPath) . "." . date('YmdHis'));

        } catch (Exception $e) {
            echo "Error while importing TO file: " . htmlspecialchars($e->getMessage()) . PHP_EOL;
        }
    }


    private function parseTODate(string $ddmmyyyy): string
    {
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $ddmmyyyy, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }
        $dt = DateTime::createFromFormat('!d.m.Y', $ddmmyyyy);
        return $dt ? $dt->format('Y-m-d') : $ddmmyyyy;
    }

    public function importTimeOrganizerFile(string $localPath): bool
    {
        if (!is_readable($localPath)) {
            echo "<div class='alert alert-danger'>Datei nicht lesbar: ".htmlspecialchars($localPath)."</div>";
            return false;
        }

        $fh = fopen($localPath, 'r');
        if ($fh === false) {
            echo "<div class='alert alert-danger'>Konnte Datei nicht öffnen.</div>";
            return false;
        }

        // Schemas
        $this->switch_dbf2_schema('logistik');   // logistik
        // $this->db_z is already connected to wws

        // Set connection charset for proper umlauts etc. (table is latin1)
        @$this->db_f2->set_charset('latin1');
        @$this->db_z->set_charset('latin1');

        $sql = "INSERT IGNORE INTO zeiterf_to
            (zteto_pn, zteto_nam, zteto_vnam, zteto_nnam, zteto_dt, zteto_beginn, zteto_ende)
            VALUES (?,?,?,?,?,?,?)";

        // MyISAM ignores transactions, but calling begin/commit won’t hurt.
        $this->db_f2->begin_transaction();
        $this->db_z->begin_transaction();

        try {
            $stmtF2 = $this->db_f2->prepare($sql);
            $stmtZ  = $this->db_z->prepare($sql);
            if (!$stmtF2 || !$stmtZ) {
                throw new Exception("Prepare failed: F2=".($this->db_f2->error ?: 'ok')." / Z=".($this->db_z->error ?: 'ok'));
            }

            // Types: i(sssss s) → pn=int, others strings
            $pn = 0; $nam = $vnam = $nnam = $dt = $beg = $end = '';
            $stmtF2->bind_param('issssss', $pn, $nam, $vnam, $nnam, $dt, $beg, $end);
            $stmtZ->bind_param('issssss',  $pn, $nam, $vnam, $nnam, $dt, $beg, $end);

            $lineNo = 0;
            while (($data = fgetcsv($fh, 10000, ';')) !== false) {
                $lineNo++;
                if (count($data) < 7) {
                    // skip malformed line
                    continue;
                }

                $pn   = (int)trim($data[0]);
                $nam  = (string)$data[1];
                $vnam = (string)$data[2];
                $nnam = (string)$data[3];
                $dt   = $this->parseTODate($data[4]); // YYYY-MM-DD
                $beg  = (string)$data[5];             // HH:MM
                $end  = (string)$data[6];             // HH:MM

                if (!$stmtF2->execute()) {
                    throw new Exception("F2 exec error in line {$lineNo}: ".$stmtF2->error);
                }
                if (!$stmtZ->execute()) {
                    throw new Exception("Z exec error in line {$lineNo}: ".$stmtZ->error);
                }
            }

            fclose($fh);
            $stmtF2->close();
            $stmtZ->close();

            // Has no effect on MyISAM, but fine to call:
            $this->db_f2->commit();
            $this->db_z->commit();

            return true;

        } catch (Throwable $e) {
            fclose($fh);
            // No real rollback with MyISAM; rows already inserted stay inserted.
            // We still call rollback for symmetry.
            $this->db_f2->rollback();
            $this->db_z->rollback();

            echo "<div class='alert alert-danger'>Import-Fehler: ".htmlspecialchars($e->getMessage())."</div>";
            return false;
        }
    }

    public function bashWorkflowStep2()
    {
        if ($this->db_z->connect_errno > 0 || $this->db_f2->connect_errno > 0) {
            die("MySQL connection failed: " . $this->db_z->connect_error . " / " . $this->db_f2->connect_error);
        }

        #$mysqlCommand = "mysql --defaults-extra-file=~/.my.cnf -h f2linux2 -BNe " (does not work on the test server)
        $mysqlCommand = "
        SELECT GROUP_CONCAT(DISTINCT pro_lsn) AS lsn
        FROM provision
        LEFT JOIN pl ON pro_lsn = pl_lsn
        WHERE pl_bem1 LIKE 'LBR%'
        AND pro_us <> 'ltb'
        AND pro_dt >= '".$this->startDate."'
        AND pro_dt < '".$this->endDate."';
        ";

//        echo "MySQL command: \n";
//        echo $mysqlCommand;
//        echo "\n";

        try {
            $this->switch_dbf2_schema('logistik');
            $this->db_f2->query("SET SESSION group_concat_max_len=1048576;");
            $result = $this->db_f2->query($mysqlCommand);

            if ($result) {
                $row = $result->fetch_row();
                $plsn_list = $row[0];
            } else {
                echo "Error executing SQL: " . $this->db_f2->error . PHP_EOL;
                exit(1);
            }
        } catch (Exception $e) {
            echo "Error executing MySQL command: " . $e->getMessage() . PHP_EOL;
            return;
        }

        if (empty($plsn_list)) {
            echo "No records found for the given date range. Exiting..." . PHP_EOL;
            exit(1);
        }


        $tempSql = "UPDATE provision SET pro_us = CONCAT(pro_us, ' kein Leistungslohn (LBR)') WHERE pro_lsn IN ($plsn_list);";

        if ($this->dryRun == 1) {
            echo "<div class='alert alert-primary' role='alert'> <pre class='sql-output'>$tempSql</pre> </div>";
            $this->updateColumnValue('bash_step_2',1);

        } else {
            if ($this->getColumnValue('bash_step_2') == 0){
                try {
//                  SshHelper::executeSSHCommand($hostF2, "mysql --defaults-extra-file=~/.my.cnf -e \"$tempSql\" logistik");
//                  SshHelper::executeSSHCommand($hostF2, "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$tempSql\" wws");

                    $result1 = $this->db_z->query($tempSql);
                    $result2 = $this->db_f2->query($tempSql);
                    //$result1 = true;
                    //$result2 = true;

                    if ($result1 && $result2) {
//                        echo "SQL executed successfully." . PHP_EOL;
                        $this->updateColumnValue('bash_step_2', 1);
                    } else {
                        echo "Error executing SQL: " . $this->db_z->error . " / " . $this->db_f2->error . PHP_EOL;
                        $this->updateColumnValue('bash_step_2', 0);
                    }
                }catch(Exception $e){
                    $this->updateColumnValue('bash_step_2',0);
                    echo $e->getMessage() . PHP_EOL;
                }
            }else{
                echo 'bash_step_2 already done.' . PHP_EOL;
            }
        }
    }

    public function bashWorkflowStep3()
    {
        // MySQL query to create temporary table and update the records
        $mysqlCommand = "
            CREATE TEMPORARY TABLE tt AS 
            SELECT DISTINCT CAST(lsl_ls AS CHAR) AS lsn 
            FROM lsstatlog 
            WHERE lsl_cr >= '".$this->startDate."' 
            AND lsl_cr < '".$this->endDate."' 
            AND lsl_s = 2 
            AND lsl_ls BETWEEN 600000000 AND 699999999 
            AND lsl_pc LIKE 'PACK23%';
            ";

        $mysqlCommand2 = "CREATE INDEX i ON tt(lsn);";
        $mysqlCommand3 ="
            UPDATE provision 
            JOIN tt ON tt.lsn = provision.pro_lsn 
            SET pro_us = CONCAT(pro_us, ' kein Leistungslohn (LUD)');
            ";
        $mysqlCommand4 = "
            UPDATE provabzug 
            JOIN tt ON tt.lsn = provabzug.pra_lsn 
            SET pra_us = CONCAT(pra_us, ' kein Leistungslohn (LUD)');
            ";

        // If dry run, just print the command
        if ($this->dryRun == 1) {
            echo "<div class='alert alert-primary' role='alert'> <pre class='sql-output'>$mysqlCommand . $mysqlCommand2 . $mysqlCommand3 . $mysqlCommand4</pre> </div>";
            $this->updateColumnValue('bash_step_3',1);
        } else {
            if ($this->getColumnValue('bash_step_3') == 0){
                try {
                    $this->switch_dbf2_schema('logistik');
                    $result = $this->db_f2->query($mysqlCommand);
                    $result2 = $this->db_f2->query($mysqlCommand2);
                    $result3 = $this->db_f2->query($mysqlCommand3);
                    $result4 = $this->db_f2->query($mysqlCommand4);
                    //$result= true;
                    //$result2= true;
                   // $result3= true;
                  //  $result4= true;

                    if ($result && $result2 && $result3 && $result4) {
//                        echo "Running pro_pra_upd_2_lud_akkord_raus_f2.sql" . PHP_EOL;
//                        echo "SQL executed successfully on both logistik and wws." . PHP_EOL;
                        $this->updateColumnValue('bash_step_3', 1);
                    } else {
                        echo "Error executing SQL: " . $this->db_f2->error . PHP_EOL;
                        $this->updateColumnValue('bash_step_3', 0);
                    }
                } catch (Exception $e) {
                    echo "Error executing MySQL command: " . $e->getMessage() . PHP_EOL;
                    $this->updateColumnValue('bash_step_3',0);
                }
            }else{
                echo 'bash_step_3 already done.' . PHP_EOL;
            }
        }
    }
    public function bashWorkflowStep4()
    {
        $timestamp = date('YmdHis');
        $tmpoutfile="/tmp/lsstatlog_dump_{$timestamp}.txt";

        // step1: ssh connect zu Quelle (f2linux2 /test: dwh) - datei $tmpoutfile phys im dateisystem löschen.
        // step2: dump der lsstatlog wie folgt:
        $x = "
            SELECT * FROM lsstatlog 
            WHERE lsl_cr>='".$this->startDate."' 
            AND lsl_cr<'".$this->endDate."' 
            AND lsl_s=2 
            AND lsl_ls BETWEEN 600000000 AND 699999999 
            AND lsl_pc LIKE 'PACK23%' 
            INTO OUTFILE '" . $tmpoutfile . "'";

        // step3a: wenn ENV = TEST - dann überspringe scp
        // step 3: scp $tmpoutfile $target:/$tempoutfile
        // scp /tmp/x.txt <linux2>:/tmp/x.txt

        // step 4: dump importieren in $target
        // vorher: truncate ltb.lsstatlog;
        $z = "TRUNCATE ltb.lsstatlog;";
        $y = "LOAD DATA INFILE '" . $tmpoutfile . "' INTO TABLE ltb.lsstatlog"; //Todo: ltb kann weg?

        if ($this->dryRun == 1) {
            $command = "$x| $y";
            echo "<div class='alert alert-primary' role='alert'> <pre class='sql-output'>$command</pre> </div>";
            $this->updateColumnValue('bash_step_4',1);
        } else {
            if ($this->getColumnValue('bash_step_4') == 0){
                try {
                    AbrLogger::info("Step 4: Starting process. Attempting SSH connect to F2: " . $this->hostF2);
                    if (SshHelper::connect($this->hostF2, $this->userF2, $this->passF2, 22)) {
                        AbrLogger::info("Step 4: SSH connection to F2 successful. Checking for old dump file.");
//                        echo "Connected to f2 server...\n";
                        $checkFileCommand = "if [ -f $tmpoutfile ]; then rm $tmpoutfile; fi";
                        SshHelper::executeSSHCommand($this->hostF2, $checkFileCommand);
//                        echo "Checked and removed existing file $tmpoutfile (if it existed).\n";
                        AbrLogger::info("Step 4: Existing dump file removed or check skipped.");
                        $this->switch_dbf2_schema('logistik');
                        $result = $this->db_f2->query($x);
                        if (!$result) {
                            $errorMsg = "Step 4: ERROR - Step 2 (INTO OUTFILE) SQL failed on F2 server. MySQL Error: " . $this->db_f2->error;
                            AbrLogger::error($errorMsg, $x, false);
                            $this->updateColumnValue('bash_step_4',0);
                            return;
                        }
//                        echo "Step 2: SQL query executed on f2 server and dump file created.\n";
                        AbrLogger::info("Step 4: Step 2 (INTO OUTFILE) successful. Dump file created on F2: " . $tmpoutfile);

                        if (!defined('ENVIRONMENT') || ENVIRONMENT !== 'prod') {
                            // TEST/Demo: beide "Server" liegen auf derselben DB-Instanz -> kein Dateitransfer noetig
                            AbrLogger::info("Step 4: Step 3 (SCP) skipped because ENVIRONMENT is " . ENVIRONMENT . ".");
                        } else {
                            // Step 3: SCP transfer of the file to linux2 server
                            $scpCommand = "scp $tmpoutfile " . $this->hostLinux2 . ":/" . $tmpoutfile;
                            $scpSuccess = SshHelper::executeSSHCommand($this->hostF2, $scpCommand);
                            if ($scpSuccess === false) { // SshHelper'ın dönüş değerine bağlı olarak
                                $errorMsg = "Step 4: ERROR - Step 3 (SCP) transfer failed from F2 to Linux2. Command: " . $scpCommand;
                                AbrLogger::error($errorMsg, null, false);
                                $this->updateColumnValue('bash_step_4',0);
                                return;
                            }
                            AbrLogger::info("Step 4: Step 3 (SCP) successful. File transferred to Linux2 server.");
                        }

                        $result3 = $this->db_z->query($z);
                        $result2 = $this->db_z->query($y);
                        if ($result3 && $result2) {
//                            echo "Step 4: SQL query executed successfully on linux2 server.\n";
                            AbrLogger::info("Step 4: Step 4 (TRUNCATE and LOAD) successful on Linux2 server.");
                            $this->updateColumnValue('bash_step_4',1);
                        } else {
                            $errorMsg = "Step 4: ERROR - Step 4 (TRUNCATE or LOAD) failed on Linux2 server. Truncate OK: " . ($result3 ? 'Yes' : 'No') . ". Load OK: " . ($result2 ? 'Yes' : 'No') . ". MySQL Error Z: " . $this->db_z->error;
                            AbrLogger::error($errorMsg, "TRUNCATE: " . $z . " | LOAD: " . $y, false);
                            $this->updateColumnValue('bash_step_4',0);
                        }
                    } else {
                        AbrLogger::error("Step 4: CRITICAL - SSH connection failed to " . $this->hostF2 . "!", null, true);
                        $this->updateColumnValue('bash_step_4',0);
                    }
                } catch (Exception $e) {
                    $errorMsg = "Step 4: FATAL EXCEPTION - " . $e->getMessage();
                    AbrLogger::error($errorMsg, $e->getTraceAsString(), true);
                    $this->updateColumnValue('bash_step_4',0);
                }
                SshHelper::disconnect();
            }else{
                AbrLogger::info('bash_step_4 already done. Skipping execution.');            }
        }
    }

    public function bashWorkflowStep5()
    {
        $tmpQuery = "CREATE TEMPORARY TABLE tt SELECT DISTINCT CAST(lsl_ls AS CHAR) AS lsn FROM ltb.lsstatlog;";

        $tmpQuery2 = "CREATE INDEX i ON tt(lsn);";

        $tmpQuery3 = "UPDATE tt, provision SET pro_us=CONCAT(pro_us, ' kein Leistungslohn (LUD)') WHERE lsn = pro_lsn;";

        $tmpQuery4 = "UPDATE tt, provabzug SET pra_us=CONCAT(pra_us, ' kein Leistungslohn (LUD)') WHERE lsn = pra_lsn;";

        if ($this->dryRun == 1) {
            echo "<div class='alert alert-primary' role='alert'> <pre class='sql-output'>$tmpQuery</pre> </div>";
            $this->updateColumnValue('bash_step_5',1);
        } else {
            if ($this->getColumnValue('bash_step_5') == 0){
                try {
                    $result = $this->db_z->query($tmpQuery);
                    $result2 = $this->db_z->query($tmpQuery2);
                    $result3 = $this->db_z->query($tmpQuery3);
                    $result4 = $this->db_z->query($tmpQuery4);
                    //$result = true;
                    //$result2 = true;
                //    $result3 = true;
                  //  $result4 = true;
                    if ($result && $result2 && $result3 && $result4) {
//                        echo "Running pro_pra_upd_4_lud_akkord_raus_z.sql on linux2 wws\n";

                        //$output = SshHelper::executeSSHCommand($this->hostF2, "mysql --defaults-extra-file=~/.my.cnf -h linux2 -e \"$tmpQuery\" wws");
                        $this->updateColumnValue('bash_step_5',1);

                    } else {
                        echo "Error executing SQL: " . $this->db_z->error . PHP_EOL;
                        $this->updateColumnValue('bash_step_5',0);
                    }
                } catch (Exception $e) {
                    $this->updateColumnValue('bash_step_5',0);
                    echo "Error executing MySQL query via SSH: " . $e->getMessage() . PHP_EOL;
                }
            }else{
                echo 'bash_step_5 already done.' . PHP_EOL;
            }
        }
    }

    public function bashWorkflowStep6(bool $force = false, bool $render = true)
    {

//        if ($this->checkStep2to5Done() !== 4) {
//            if ($render) {
//                echo "<div class='alert alert-info'>Schritt 2–5 sind noch nicht vollständig – diese Prüfung (Schritt 6) läuft erst danach.</div>";
//            }
//            return;
//        }
        $this->switch_dbf2_schema('logistik');

        // If not forced, try to render from cache
        if (!$force) {
            if ($cached = $this->loadStepPayload(6)) {
                if ($render) {
                    $this->renderStep6($cached); // print only when asked to
                }
                return;
            }
        }

        $month = (int)$this->month;
        $year  = (int)$this->year;

        // --- 1) OFFENE BUCHUNGEN ---
        $sqlOffenCount = "
        SELECT IFNULL(COUNT(*),0) AS c
        FROM zeiterf
        WHERE MONTH(zte_dt) = {$month}
          AND YEAR(zte_dt)  = {$year}
          AND zte_stat = 0
    ";

        $sqlOffenRows = "
        SELECT zte_ma, DATE_FORMAT(zte_dt, '%Y-%m-%d') AS zte_dt,
               zte_beginn, zte_ende, zte_ttkbez, zte_bem
        FROM zeiterf
        WHERE MONTH(zte_dt) = {$month}
          AND YEAR(zte_dt)  = {$year}
          AND zte_stat = 0
        ORDER BY zte_dt, zte_ma, zte_beginn, zte_ende
    ";

        $sqlOverlap = "
        SELECT
            DATE_FORMAT(z.zte_dt, '%d.%m.%Y')          AS datum,
            z.zte_ma                                   AS ma,
            CONCAT(z.zte_beginn,'-',z.zte_ende)        AS zeitraum,
            TRIM(CONCAT(IFNULL(z.zte_ttkbez,''),' ',IFNULL(z.zte_bem,''))) AS taetigkeit,
            TIME(p.pro_ti)                              AS pro_time,
            p.pro_lsn                                   AS pro_lsn
        FROM zeiterf z
        JOIN provision p
              ON p.pro_dt = z.zte_dt
             AND p.pro_us = z.zte_ma
             AND p.pro_ti BETWEEN CONCAT(z.zte_dt,' ',z.zte_beginn,':00')
                              AND CONCAT(z.zte_dt,' ',z.zte_ende,':00')
        WHERE MONTH(z.zte_dt) = {$month}
          AND YEAR(z.zte_dt)  = {$year}
          AND z.zte_stat > 0
          AND z.zte_stat <> 5
        ORDER BY z.zte_dt, z.zte_ma, z.zte_beginn, z.zte_ende, p.pro_ti, p.pro_lsn
    ";

        $offenCount = 0;
        $offenRows  = [];
        $overlap = [];

        try {
            if (($res = $this->db_f2->query($sqlOffenCount))) {
                $offenCount = (int)$res->fetch_assoc()['c'];
            } else {
                if ($render) {
                    echo "<div class='alert alert-danger'>Fehler (Offen-Count): "
                        . htmlspecialchars($this->db_f2->error) . "</div>";
                }
            }
            if ($offenCount > 0 && ($res2 = $this->db_f2->query($sqlOffenRows))) {
                while ($r = $res2->fetch_assoc()) $offenRows[] = $r;
            }
        } catch (Exception $e) {
            if ($render) {
                echo "<div class='alert alert-danger'>Fehler (Offen-Query): "
                    . htmlspecialchars($e->getMessage()) . "</div>";
            }
        }

        // --- 2) ÜBERLAPPENDE PAKETABFERTIGUNGEN ---
        try {
            if (($res = $this->db_f2->query($sqlOverlap))) {
                while ($r = $res->fetch_assoc()) $overlap[] = $r;
            } else {
                if ($render) {
                    echo "<div class='alert alert-danger'>Fehler (Überlappungen): "
                        . htmlspecialchars($this->db_f2->error) . "</div>";
                }
            }
        } catch (Exception $e) {
            if ($render) {
                echo "<div class='alert alert-danger'>Fehler (Überlappungen): "
                    . htmlspecialchars($e->getMessage()) . "</div>";
            }
        }

        // Save + render
        $payload = [
            'month'      => $month,
            'year'       => $year,
            'offenCount' => $offenCount,
            'offenRows'  => $offenRows,
            'overlap'    => $overlap,
            'ts'         => date('Y-m-d H:i:s'),
            'ok'         => ($offenCount === 0 && empty($overlap)),
        ];
        $this->saveStepPayload(6, $payload);
        $this->updateColumnValue('bash_step_6', $payload['ok'] ? 1 : 0);

        if ($render) {
            $this->renderStep6($payload);
        }
    }

    private function renderStep6(array $data): void
    {
        // Offene Buchungen
        if ($data['offenCount'] > 0) {
            echo "<div class='alert alert-danger' role='alert'>
                <h5 class='mb-3'>ABBRUCH!!! — Es gibt noch {$data['offenCount']} Buchung(en) im Status 'offen'!</h5>
                <div class='table-responsive'>
                  <table class='table table-sm table-bordered'>
                    <thead>
                      <tr>
                        <th>MA</th><th>Datum</th><th>Beginn</th><th>Ende</th><th>TTK-Bez.</th><th>Bem.</th>
                      </tr>
                    </thead><tbody>";
            foreach ($data['offenRows'] as $r) {
                echo "<tr>
                <td>".htmlspecialchars($r['zte_ma'])."</td>
                <td>".htmlspecialchars($r['zte_dt'])."</td>
                <td>".htmlspecialchars($r['zte_beginn'])."</td>
                <td>".htmlspecialchars($r['zte_ende'])."</td>
                <td>".htmlspecialchars($r['zte_ttkbez'])."</td>
                <td>".htmlspecialchars($r['zte_bem'])."</td>
            </tr>";
            }
            echo "    </tbody></table></div>
                <div class='text-center mt-3'>
                  <form method='post'>
                    <input type='hidden' name='action' value='rerunStep6/7'>
                    <button type='submit' class='btn btn-warning'>Erneut prüfen</button>
                  </form>
                </div>
              </div>";
        } else {
            echo "<div class='alert alert-success' role='alert'>Keine offenen Buchungen.</div>";
	    $this->updateColumnValue('bash_step_6', 1);
        }

        // Überlappungen
        if (!empty($data['overlap'])) {
            echo "<div class='alert alert-warning' role='alert'>
                <h5 class='mb-3'>Zeiterfassung ".sprintf('%02d',$data['month'])."/{$data['year']} mit überlappender Paketabfertigung:</h5>
                <div class='table-responsive'>
                  <table class='table table-sm table-bordered'>
                    <thead>
                      <tr>
                        <th>Datum</th><th>MA</th><th>Zeitraum</th><th>Tätigkeit</th><th>Pro-Time</th><th>LSN</th>
                      </tr>
                    </thead><tbody>";
            foreach ($data['overlap'] as $r) {
                echo "<tr>
                <td>".htmlspecialchars($r['datum'])."</td>
                <td>".htmlspecialchars($r['ma'])."</td>
                <td>".htmlspecialchars($r['zeitraum'])."</td>
                <td>".htmlspecialchars($r['taetigkeit'])."</td>
                <td>".htmlspecialchars($r['pro_time'])."</td>
                <td>".htmlspecialchars($r['pro_lsn'])."</td>
            </tr>";
            }
            echo "    </tbody></table></div>
                <div class='text-center mt-3'>
                  <form method='post'>
                    <input type='hidden' name='action' value='rerunStep6/7'>
                    <button type='submit' class='btn btn-warning'>Erneut prüfen</button>
                  </form>
                </div>
              </div>";
        } else {
            echo "<div class='alert alert-success' role='alert'>Keine überlappende Paketabfertigung.</div>";
        }

        if ($data['ok']) {
            echo "<div class='alert alert-success' role='alert'><strong>Keine Offene Buchung und Überlappung! Weitermachen!</strong></div>";
//            $this->updateColumnValue("bash_step_6", 1);

        }

//        // Optional: show last-checked timestamp
//        echo "<p class='text-muted small mb-0'>Zuletzt geprüft: "
//            . htmlspecialchars($data['ts']) . "</p>";
    }

    public function bashWorkflowStep7(bool $force = false, bool $render = true)
    {

        // If not forced, try to render cached result
        if (!$force) {
            if ($cached = $this->loadStepPayload(7)) {
                if ($render) {
                    $this->renderStep7($cached);
                }
                return;
            }
        }

        $month = (int)$this->month;
        $year  = (int)$this->year;

        $p = $this->schemaPrefix();
        $sql = "
    SELECT
        DATE_FORMAT(z.zte_dt, '%d.%m.%Y') AS datum,
        z.zte_ma AS kuerzel,
        pw.pw_pn  AS personalnummer,
        CONCAT(z.zte_beginn, '-', z.zte_ende) AS zeitraum,
        RPAD(CONCAT(z.zte_ttkbez, ' ', z.zte_bem), 45, ' ') AS taetigkeit,
        z.zte_us AS user_eingegeben
    FROM {$p}logistik.zeiterf z
    LEFT JOIN {$p}wws.pw pw
           ON z.zte_ma = pw.pw_us
    LEFT JOIN {$p}logistik.zeiterf_to toz
           ON pw.pw_pn = toz.zteto_pn
          AND z.zte_dt = toz.zteto_dt
          AND z.zte_beginn >= toz.zteto_beginn
          AND z.zte_ende   <= toz.zteto_ende
    WHERE MONTH(z.zte_dt) = {$month}
      AND YEAR(z.zte_dt)  = {$year}
      AND z.zte_stat > 0
      AND z.zte_stat <> 5
      AND toz.zteto_id IS NULL
    ORDER BY z.zte_dt, z.zte_ma, z.zte_beginn, z.zte_ende
";

        $rows = [];
        try {
            $this->switch_dbf2_schema('logistik'); // matches the script's default DB
            $res = $this->db_f2->query($sql);

            if ($res === false) {
                if ($render) {
                    echo "<div class='alert alert-danger' role='alert'>SQL-Fehler: "
                        . htmlspecialchars($this->db_f2->error) . "</div>";
                }
                $this->updateColumnValue('bash_step_7', 0);
                $payload = [
                    'month'=>$month,'year'=>$year,'rows'=>[],
                    'ts'=>date('Y-m-d H:i:s'),'ok'=>false,'error'=>$this->db_f2->error
                ];
                $this->saveStepPayload(7, $payload);
                if ($render) $this->renderStep7($payload);
                return;
            }

            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
        } catch (Exception $e) {
            if ($render) {
                echo "<div class='alert alert-danger' role='alert'>
                Fehler bei der Prüfung: " . htmlspecialchars($e->getMessage()) . "
              </div>";
            }
            $this->updateColumnValue('bash_step_7', 0);
            $payload = [
                'month'=>$month,'year'=>$year,'rows'=>[],
                'ts'=>date('Y-m-d H:i:s'),'ok'=>false,'error'=>$e->getMessage()
            ];
            $this->saveStepPayload(7, $payload);
            if ($render) $this->renderStep7($payload);
            return;
        }

        $ok = empty($rows);
        $payload = [
            'month' => $month,
            'year'  => $year,
            'rows'  => $rows,
            'ts'    => date('Y-m-d H:i:s'),
            'ok'    => $ok
        ];

        // persist + flag + render
        $this->saveStepPayload(7, $payload);
        $this->updateColumnValue('bash_step_7', $ok ? 1 : 0);
        if ($render) {
            $this->renderStep7($payload);
        }
    }

    private function renderStep7(array $data): void
    {
        if (!empty($data['error'])) {
            echo "<div class='alert alert-danger' role='alert'>
                Fehler: " . htmlspecialchars($data['error']) . "
              </div>";
        }

        if ($data['ok']) {
            echo "<div class='alert alert-success' role='alert'>
            Keine Einträge außerhalb der Time-Organizer-Anwesenheit für "
                . sprintf('%02d', $data['month']) . "/" . $data['year'] . ".
          </div>";
//            $this->updateColumnValue("bash_step_7", 1);
        } else {
            echo "<div class='alert alert-warning' role='alert'>
                <h4>Zeiterfassung ".sprintf('%02d',$data['month'])."/{$data['year']} außerhalb der Time-Organizer-Anwesenheit:</h4>
              </div>";

            echo "<div class='table-responsive'>
                <table class='table table-bordered table-sm'>
                  <thead>
                    <tr>
                      <th>Datum</th>
                      <th>Kürzel</th>
                      <th>Personalnr.</th>
                      <th>Zeitraum</th>
                      <th>Tätigkeit</th>
                      <th>Benutzer</th>
                    </tr>
                  </thead>
                  <tbody>";

            foreach ($data['rows'] as $r) {
                echo "<tr>"
                    . "<td>" . htmlspecialchars($r['datum']) . "</td>"
                    . "<td>" . htmlspecialchars($r['kuerzel']) . "</td>"
                    . "<td>" . htmlspecialchars($r['personalnummer']) . "</td>"
                    . "<td>" . htmlspecialchars($r['zeitraum']) . "</td>"
                    . "<td>" . htmlspecialchars(trim($r['taetigkeit'])) . "</td>"
                    . "<td>" . htmlspecialchars($r['user_eingegeben']) . "</td>"
                    . "</tr>";
            }

            echo "  </tbody>
                </table>
              </div>";

            // Same UX as step 6: POST to re-run
            echo "<div class='text-center mt-3'>
                <form method='post'>
                  <input type='hidden' name='action' value='rerunStep6/7'>
                  <button type='submit' class='btn btn-warning'>Erneut prüfen</button>
                </form>
              </div>";
        }

        echo "<p class='text-muted small mb-0'>Zuletzt geprüft: "
            . htmlspecialchars($data['ts']) . "</p>";
    }

    public function bashWorkflowStep8()
    {
        $sqlQuery = "
        UPDATE zeiterf 
        SET zte_ac = NOW() 
        WHERE MONTH(zte_dt) = '".$this->month."'  
        AND YEAR(zte_dt) = '".$this->year."'  
        AND zte_ac IS NULL;
    ";

        if ($this->dryRun == 1) {
            echo "<div class='alert alert-primary' role='alert'>             
<pre class='sql-output'>" . htmlspecialchars($sqlQuery) . "</pre>
                </div>";
            $this->updateColumnValue('bash_step_8',1);
        } else {
            if ($this->getColumnValue('bash_step_8') == 0 ) {
                try {
                    $this->switch_dbf2_schema('logistik');
                    $result = $this->db_f2->query($sqlQuery);


                    if ($result) {

//                        echo "<div class='alert alert-success' role='alert'>
//                    Monat {$this->month}/{$this->year} erfolgreich abgeschlossen.
//                </div>";
                        $this->updateColumnValue('bash_step_8', 1);
                    } else {
                        echo "<div class='alert alert-danger' role='alert'>
                    Fehler beim Ausführen des SQL-Befehls: " . htmlspecialchars($this->db_f2->error) . "
                </div>";
                        $this->updateColumnValue('bash_step_8', 0);
                    }
                } catch (Exception $e) {
                    $this->updateColumnValue('bash_step_8',0);
                    echo "<div class='alert alert-danger' role='alert'>
                        Fehler bei der Ausführung: " . htmlspecialchars($e->getMessage()) . "
                    </div>";
                }
            }else{
//                echo "<div class='alert alert-info' role='alert'>
//                    Monat {$this->month}/{$this->year} wurde bereits abgeschlossen.
//                    </div>";
            }
        }
    }


    private function switch_dbf2_schema($schema) {
        $prefix = $this->schemaPrefix();
        switch($schema) {
            case "logistik": {
                $this->db_f2->select_db($prefix . 'logistik'); // line 1289
                break;
            }
            case "wws": {
                $this->db_f2->select_db($prefix . 'wws'); // line 1293
                break;
            }
            default: {
                // todo errorhandling. schema not known
            }
        }
    }

    /**
     * Optionales Praefix fuer Schemanamen (z.B. fuer eine Testumgebung), per DB_SCHEMA_PREFIX.
     */
    private function schemaPrefix(): string {
        return (string)(getenv('DB_SCHEMA_PREFIX') ?: '');
    }

    private function saveStepPayload(int $stepNr, array $data): void {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            echo "<div class='alert alert-danger'>JSON encode failed: ".json_last_error_msg()."</div>";
            return;
        }
        $colResult = $stepNr === 6 ? 'step6_result' : 'step7_result';
        $colTime   = $stepNr === 6 ? 'step6_time'   : 'step7_time';
        $this->updateColumnValue($colResult, $json);
        $this->updateColumnValue($colTime,   date('Y-m-d H:i:s'));
    }

    private function loadStepPayload(int $stepNr): ?array {
        $colResult = $stepNr === 6 ? 'step6_result' : 'step7_result';
        $json = $this->getColumnValue($colResult);
        if (!$json) return null;
        $data = json_decode($json, true);
        if ($data === null) {
            echo "<div class='alert alert-warning'>Cached payload for step {$stepNr} could not be decoded.</div>";
            return null;
        }
        return $data;
    }


}