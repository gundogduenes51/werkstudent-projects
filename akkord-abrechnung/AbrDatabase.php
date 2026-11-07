<?php

require_once "AbrSettings.php";
require_once "mysqli2.php";

class AbrDatabase
{
    private $mysqli; #that will hold the database connection object

    /**
     * @var mysqli_result
     */
    private $result; #store the result set (mysqli_result) from a database query

    private $settings;

    #Retrieves the connection details ($connectinfo) from the BASE_PROJECTConfig::$connections array using the provided server name
    public function __construct($servername)
    {
        $this->settings = AbrSettings::getInstance();

        $connectinfo = $this->settings->getServerConfig($servername);
        if (is_null($connectinfo)) {
            #DhcpLogger::error("Config-Eintrag fuer DB Server " . $servername . " nicht gefunden.");
            throw new Exception("Config-Eintrag fuer DB Server " . $servername . " nicht gefunden.");
        }

//        $this->mysqli = new mysqli2($connectinfo['host'], $connectinfo['user'], file_get_contents($connectinfo['config']), $connectinfo['schema']);
//        $this->mysqli->query("SET NAMES 'UTF8';");
//        $this->mysqli->set_charset('UTF8');

        // Password strategy:
        // 1) if there is a config path get the contents from it
        // 2) if not and there is a apss path then read from there
        // 3) if not and pass is a text then use it
        $password = '';

        // 1)
//        if (!empty($connectinfo['config']) && is_string($connectinfo['config']) && file_exists($connectinfo['config'])) {
//            $password = file_get_contents($connectinfo['config']);
//            if ($password === false) {
//                throw new Exception("Password file could not be read: " . $connectinfo['config']);
//            }
//            $password = trim($password);
//        }
        // 2)
        if (!is_null($connectinfo['pass']) && is_string($connectinfo['pass']) && file_exists($connectinfo['pass'])) {
            $password = file_get_contents($connectinfo['pass']);
            if ($password === false) {
                throw new Exception("Password file could not be read: " . $connectinfo['pass']);
            }
            $password = trim($password);
        }
        // 3)
        elseif (isset($connectinfo['pass']) && is_string($connectinfo['pass']) && !is_null($connectinfo['pass'])) {
            $password = $connectinfo['pass'];
        }
        if ($password === null) {
            throw new Exception("No database password could be resolved for server '{$servername}'. Check config/pass.");
        }

        // connection
        $this->mysqli = new mysqli2(
            $connectinfo['host'],
            $connectinfo['user'],
            $password,
            $connectinfo['schema']
        );

        if ($this->mysqli->connect_errno) {
            throw new Exception("MySQL connect error ({$this->mysqli->connect_errno}): {$this->mysqli->connect_error}");
        }

        $this->mysqli->query("SET NAMES 'utf8'");
        $this->mysqli->set_charset('utf8');
    }

    /**
     * @param $sql
     * @return bool|mysqli_result
     * @throws Exception
     */
    public function query($sql)
    { #Executes the SQL query on the database

        try {
            $this->result = $this->mysqli->query($sql);
        } catch (Exception $ex) {
            throw new Exception($ex->getMessage() . '. SQL:' . $sql);
        }

        return $this->result;
    }



    public function mysqli(): mysqli
    {
        return $this->mysqli;
    }
}