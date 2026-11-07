<?php
require_once "AbrDatabase.php";



class AbrTable extends AbrBase
{
    public $records; # to store the records retrieved from the database

    private string $schema;  //  'akkord' (TEST) or 'tmp' (PROD)
    private string $prefix;  //  '' (TEST) or 'akkord_' (PROD)

    protected $_tablename = 'step'; #to store the name of the database table

    protected $db; #intended to hold the database connection object

    protected $_mapping = array( #An associative array mapping column names to their data types
        'step_nr' => 'int'
    );

    private $servername;



    public function __construct($servername, $env = 'TEST', $schema = null, $prefix = null)
    {
        parent::__construct();
        $this->servername = $servername;
        $this->db = new AbrDatabase($servername);

        
        if ($schema === null || $prefix === null) {
            if (strtoupper((string)$env) === 'PROD') {
                $this->schema = 'tmp';
                $this->prefix = 'akkord_';
            } else {
                $this->schema = 'akkord';
                $this->prefix = '';
            }
        } else {
            // 2) manuel override
            $this->schema = $schema;
            $this->prefix = $prefix;
        }
    }

    private function t(string $base): string
    {
        $schema = str_replace('`','',$this->schema);
        $prefix = $this->prefix;
        $name   = $prefix . $base;
        return "`{$schema}`.`{$name}`";
    }

    private function col(string $c): string
    {
        return '`' . str_replace('`','',$c) . '`';
    }

    public function getAkkordStatus() 
    {
        $sql = "SELECT status, date FROM {$this->t('log_step')} ORDER BY id DESC LIMIT 1;";
        $result = $this->db->query($sql);

        if ($result === false){
            throw new Exception("Query failed in getAkkordStatus: " . mysqli_error($this->db));
        }

        $row = $result->fetch_assoc();
        if (!$row){
            return null;
        }

        return [
            'status' => $row['status'],
            'date' => $row['date']
        ];
    }
    public function stepUp(){
        $sql = "UPDATE {$this->t('step')} SET step_nr = step_nr + 1 WHERE id = 0;";
        return $this->db->query($sql);
    }

    public function stepDown(){
        $sql = "UPDATE {$this->t('step')} SET step_nr = step_nr - 1 WHERE id = 0;";
        return $this->db->query($sql);
    }

    public function getStepNr(){
        $sql = "SELECT step_nr FROM {$this->t('step')} WHERE id = 0";
        $res = $this->db->query($sql);

        if ($res === false) {
            throw new Exception("Query failed in getStepNr(): " . $this->db->error);
        }

        $row = $res->fetch_assoc();
        if (!$row) {
            return 0;
        }

        return (int)$row['step_nr'];
    }

    public function resetKrankTable()
    {
        $sql = "DELETE FROM {$this->t('krank')};";
        return $this->db->query($sql);
    }

    public function resetExcelTable()
    {
        $sql = "DELETE FROM {$this->t('excel')};";
        return $this->db->query($sql);
    }
    public function saveKrankInputsInMysql($startDate, $endDate, $kuerzel)
    {
        $sql = "INSERT INTO {$this->t('krank')} (datum_anfang, datum_ende, kuerzel) VALUES ('$startDate', '$endDate', '$kuerzel')";
        return $this->db->query($sql);
    }
    public function saveExcelInputsInMysql($kuerzel, $lsn)
    {
        $sql = "INSERT INTO {$this->t('excel')} (kuerzel, lsn) VALUES ('$kuerzel', '$lsn')";
        return $this->db->query($sql);
    }

    public function setStepNr($stepNr){
        $sql = "UPDATE {$this->t('step')} SET step_nr = $stepNr WHERE id = 0;";
        return $this->db->query($sql);
    }

    public function getFilePath()
    {
        $sql = "SELECT file_path FROM {$this->t('step')} WHERE id = 0;";
        $res = $this->db->query($sql);
        $row = $res->fetch_assoc();
        return $row['file_path'];
    }

    public function getFilePathLast()
    {
        $sql = "SELECT file_upload_last FROM {$this->t('step')} WHERE id = 0;";
        $res = $this->db->query($sql);
        $row = $res->fetch_assoc();
        return $row['file_upload_last'];
    }

    public function resetStepNr()
    {
        $sql = "UPDATE {$this->t('step')} SET step_nr = 1 WHERE id = 0;";
        return $this->db->query($sql);
    }

    public function updateColumnValue($column, $value)
    {
        $c = $this->col($column);
        $sql = "UPDATE {$this->t('step')} SET $c = '$value' WHERE id = 0;";
        return $this->db->query($sql);
    }

    public function getColumnValue($column)
    {
        $c = $this->col($column);
        $sql = "SELECT $c as v FROM {$this->t('step')} WHERE id = 0;";
        $result = $this->db->query($sql);

        // Check if the result contains a row
        if ($result && $row = $result->fetch_assoc()) {
            return $row['v']; // Return the value of the specific column
        } else {
            return null; // Or handle the case where no result is found
        }
    }

    public function resetBashSteps(){
        $sql = "UPDATE  {$this->t('step')} SET time = null, status = null, step_nr = 0,
                bash_step_1 = 0, file_upload = 0, file_path = '', file_upload_last = '', 
                bash_step_2 = 0, bash_step_3 = 0, bash_step_4 = 0, bash_step_5 = 0, 
                bash_step_6 = 0, bash_step_7 = 0, bash_step_8 = 0, 
                bash_krank = 0, bash_excel = 0, time = NULL
                WHERE id = 0;";

        return $this->db->query($sql);
    }

    public function checkFileUpload()
    {
        $sql = "SELECT file_upload FROM  {$this->t('step')} WHERE id = 0;";
        $result = $this->db->query($sql);

        // Check if the result contains a row
        if ($result && $row = $result->fetch_assoc()) {
            return $row['file_upload'];  // Return the value of the 'file_upload' column
        } else {
            return null; // Handle case when no result is found
        }
    }

    public function checkStep2()
    {
        $sql = "SELECT bash_step_2 + bash_step_3 + bash_step_4 + bash_step_5 + bash_step_6 + bash_step_7   AS total_steps FROM  {$this->t('step')} WHERE id = 0;";
        $result = $this->db->query($sql);

        // Check if the result contains a row
        if ($result && $row = $result->fetch_assoc()) {
            return $row['total_steps'];  // Return the calculated sum as 'total_steps'
        } else {
            return null; // Handle case when no result is found
        }
    }

    public function checkStep2to5Done(): int {
        $sql = "
        SELECT
            COALESCE(bash_step_2,0) +
            COALESCE(bash_step_3,0) +
            COALESCE(bash_step_4,0) +
            COALESCE(bash_step_5,0) AS total_steps
        FROM  {$this->t('step')}
        WHERE id = 0
        LIMIT 1
    ";
        $res = $this->db->query($sql);
        if (!$res) {
            return 0; // or log error, but don't blow up the flow
        }
        $row = $res->fetch_assoc();
        return (int)($row['total_steps'] ?? 0);
    }

    public function getKrankInputs()
    {
        $sql = "SELECT datum_anfang, datum_ende, kuerzel FROM  {$this->t('krank')}";
        try {
            $result = $this->db->query($sql);

            if ($result->num_rows > 0) {
                $krankArray = [];

                while ($row = $result->fetch_assoc()) {
                    $krankArray[] = [
                        $row['datum_anfang'],
                        $row['datum_ende'],
                        $row['kuerzel']
                    ];
                }
                return $krankArray;
            } else {
                echo "No data found in krank table." . PHP_EOL;
                return [];
            }
        } catch (Exception $e) {
            echo "Error while fetching krank data: " . $e->getMessage() . PHP_EOL;
            return [];
        }
    }

    public function getExcelInputs()
    {
        $sql = "SELECT kuerzel, lsn FROM  {$this->t('excel')}";
        try {
            $result = $this->db->query($sql);

            if ($result && $result->num_rows > 0) {
                $excelArray = [];

                while ($row = $result->fetch_assoc()) {
                    $excelArray[] = [
                        $row['kuerzel'],
                        $row['lsn']
                    ];
                }
                return $excelArray;
            } else {
                echo "No data found in Excel table." . PHP_EOL;
                return [];
            }
        } catch (Exception $e) {
            echo "Error while fetching Excel data: " . $e->getMessage() . PHP_EOL;
            return [];
        }
    }
    public function createStepLog()
    {
        // Get the current step data from the 'step' table
        $status = $this->getColumnValue('status');
        $stepNr = $this->getColumnValue('step_nr');
        $fileUpload = $this->getColumnValue('file_upload');
        $filePath = $this->getColumnValue('file_path');
        $bashStep1 = $this->getColumnValue('bash_step_1');
        $bashKrank = $this->getColumnValue('bash_krank');
        $bashStep2 = $this->getColumnValue('bash_step_2');
        $bashStep3 = $this->getColumnValue('bash_step_3');
        $bashStep4 = $this->getColumnValue('bash_step_4');
        $bashStep5 = $this->getColumnValue('bash_step_5');
        $bashExcel = $this->getColumnValue('bash_excel');
        $bashStep6 = $this->getColumnValue('bash_step_6');
        $bashStep7 = $this->getColumnValue('bash_step_7');
        $bashStep8 = $this->getColumnValue('bash_step_8');
        $fileUploadLast = $this->getColumnValue('file_upload_last');

        // Get the current date and time
        $datetime = date('Y-m-d H:i:s');

        // Insert the data into the 'log_step' table
        $sql = "
        INSERT INTO  {$this->t('log_step')} 
        (status, step_nr, file_upload, file_path, bash_krank, bash_step_1, bash_step_2, bash_step_3, bash_step_4, 
        bash_step_5, bash_excel, bash_step_6, bash_step_7, bash_step_8, file_upload_last, date) 
        VALUES 
        ('$status','$stepNr', '$fileUpload', '$filePath', '$bashKrank', '$bashStep1', '$bashStep2', '$bashStep3', '$bashStep4', 
        '$bashStep5', '$bashExcel', '$bashStep6', '$bashStep7', '$bashStep8', '$fileUploadLast', '$datetime')
    ";

        return $this->db->query($sql); // Execute the query to insert the log into the log_step table
    }

}