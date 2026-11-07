<?php

require_once "DhcpSettings.php";

class DhcpDatabase
{
    private $mysqli; #that will hold the database connection object

    /**
     * @var mysqli_result
     */
    private $result; #store the result set (mysqli_result) from a database query

    private $settings;

    #Retrieves the connection details ($connectinfo) from the DhcpConfig::$connections array using the provided server name
    public function __construct($servername)
    {
        $this->settings = DhcpSettings::getInstance();

        $connectinfo = $this->settings->getConnectionInfo($servername);
        if (is_null($connectinfo)) {
            #DhcpLogger::error("Config-Eintrag fuer DB Server " . $servername . " nicht gefunden.");
            throw new Exception("Config-Eintrag fuer DB Server " . $servername . " nicht gefunden.");
        }

        $this->mysqli = new mysqli($connectinfo['host'], $connectinfo['user'], $connectinfo['pass'], $connectinfo['schema']);
        $this->mysqli->query("SET NAMES 'UTF8';");
        $this->mysqli->set_charset('UTF8');
    }

    /**
     * @param $sql
     * @return bool|mysqli_result
     * @throws Exception
     */
    public function query($sql)
    { #Executes the SQL query on the database
        if ($this->settings->getSettings('debugLog')) {
            DhcpLogger::debug($sql);
        }
        try {
            $this->result = $this->mysqli->query($sql);
        } catch (Exception $ex) {
            throw new Exception($ex->getMessage() . '. SQL:' . $sql);
        }

        return $this->result;
    }

    /**
     * @param $className string
     * @param $constructorArgs array|null
     * @return array
     */
    public function fetchRecords($className, $constructorArgs = array())
    {
        $records = array();

        while ($row = $this->result->fetch_object($className, $constructorArgs)) {

            $records[] = $row;
        }
        return $records;
    }

    public function mysqli(): mysqli
    {
        return $this->mysqli;
    }
}