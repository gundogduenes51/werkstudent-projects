<?php

require_once 'AbrSettingsObj.php';
// Umgebung kommt aus der Umgebungsvariable APP_ENV (z.B. per docker-compose). Standard: demo
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', getenv('APP_ENV') ?: 'demo');
}

class AbrSettings
{
    private static $instance = null;

    /**
     * @var AbrSettingsObj
     */
    private $settings;

    /**
     * @var array
     */
    private $servers = array();

    private $debugLog = false;

    private $logDir = '/var/www/log/';

    private $defaultPage ;


    /**
     * @throws Exception
     */
    private function __construct()
    {
        // private to prevent direct object creation

        // Verbindungsdaten ausschliesslich aus Umgebungsvariablen (keine Hosts/Passwoerter im Repo).
        // linux2   = Zentrale (Schema wws)
        // f2linux2 = Logistik-Server (Schema logistik, wird im Model umgeschaltet)
        // Im Demo-Betrieb zeigen beide auf denselben MariaDB-Container.
        $host = getenv('DB_HOST') ?: 'db';
        $user = getenv('DB_USER') ?: 'app';
        $pass = getenv('DB_PASS') ?: null;
        $passFile = getenv('DB_PASS_FILE') ?: '';
        $this->servers[ENVIRONMENT] = array(
            'linux2' => array(
                'host' => $host, 'user' => $user, 'config' => $passFile, 'pass' => $pass, 'schema' => 'wws'
            ),
            'f2linux2' => array(
                'host' => getenv('DB_HOST_F2') ?: $host, 'user' => $user, 'config' => $passFile, 'pass' => $pass, 'schema' => 'wws'
            ),
            'localhost' => array(
                'host' => $host, 'user' => $user, 'config' => $passFile, 'pass' => $pass, 'schema' => 'akkord'
            ),
        );

        $this->settings = new AbrSettingsObj();
        $this->settings->serverCore = $this->servers[ENVIRONMENT]['f2linux2'];
        $this->settings->debugLog = $this->debugLog;
        $this->settings->logDir = $this->logDir;
        $this->settings->defaultPage = $this->defaultPage;

        // Get password for Core-Connection
        $this->loadServerPassword('f2linux2');
        $this->loadServerPassword('linux2');

    }

    /**
     * Retrieve server configuration based on server type (linux2 or f2linux2)
     * @param string $server
     * @return array
     */
    public function getServerConfig($server)
    {
        if (!array_key_exists($server, $this->servers[ENVIRONMENT])) {
            throw new Exception("Unknown server type: $server");
        }
        return $this->servers[ENVIRONMENT][$server];
    }

    /**
     * Load password for the selected server
     * @param string $server
     * @throws Exception
     */
    public function loadServerPassword($server)
    {
        if (is_null($this->servers[ENVIRONMENT][$server]['pass'])) {


            $serverConfig = $this->getServerConfig($server);
//        var_dump($serverConfig);;
            if (!file_exists($serverConfig['config'])) {
                throw new Exception('Config file not found: ' . $serverConfig['config']);
            }

            $corepass = file_get_contents($serverConfig['config']);
            if ($corepass === false) {
                throw new Exception('Could not read password file: ' . $serverConfig['config']);
            }

            $this->settings->serverCore['pass'] = trim($corepass);
            $this->servers[ENVIRONMENT][$server]['pass'] = trim($corepass);
        }else{

        }
    }

    /**
     * get Singleton Instance of Abr_Settings
     * @return self
     */
    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self;
        }

        return self::$instance;
    }


    /**
     * retrieve ConfigData of F2Linux2 Core DB
     * @return array
     */
    public function getF2Linux2Conf()
    {
        return $this->getSettings("serverCore");
    }

    /**
     * retrieve ConfigData of Linux2 Core DB
     * @return array
     * @throws Exception
     */
    public function getLinux2Conf()
    {
        return $this->getServerConfig("linux2");
    }

    /**
     * @param $key
     * @return mixed
     */
    public function getSettings($key)
    {
        return $this->settings->$key;
    }


}