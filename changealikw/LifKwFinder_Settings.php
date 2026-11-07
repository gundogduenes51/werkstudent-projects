<?php

require_once 'LifKwFinder_SettingsObj.php';
// Umgebung kommt aus der Umgebungsvariable APP_ENV (z.B. per docker-compose). Standard: demo
define('ENVIRONMENT', getenv('APP_ENV') ?: 'demo');


class LifKwFinder_Settings
{
    private static $instance = null;

    /**
     * @var LifKwFinder_SettingsObj
     */
    private $settings;

    /**
     * Verbindungsdaten werden ausschliesslich aus Umgebungsvariablen gelesen,
     * damit keine Hosts oder Passwoerter im Repository landen.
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

        $this->servers[ENVIRONMENT]['linux2'] = array(
            'host' => getenv('DB_HOST') ?: 'db',
            'user' => getenv('DB_USER') ?: 'app',
            'config' => getenv('DB_PASS_FILE') ?: '',
            'pass' => getenv('DB_PASS') ?: null,
            'schema' => getenv('DB_NAME') ?: 'wws',
            'webhookUrl' => getenv('SLACK_WEBHOOK_URL') ?: ''
        );

        $this->settings = new LifKwFinder_SettingsObj();
        $this->settings->serverCore = $this->servers[ENVIRONMENT]['linux2'];
        $this->settings->debugLog = $this->debugLog;
        $this->settings->logDir = $this->logDir;
        $this->settings->defaultPage = $this->defaultPage;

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
     * get Singleton Instance of LifKwFinder_Settings
     * @return self
     */
    public static function getInstance()
    {
        if (!isset(self::$instance)) {
            self::$instance = new self;
        }

        return self::$instance;
    }

    public static function getWebHookUrl()
    {
        // Webhook-URL liegt nicht im Code, sondern in der Umgebungsvariable SLACK_WEBHOOK_URL
        $conf = self::getInstance()->getLinux2Conf();
        return isset($conf['webhookUrl']) ? trim((string) $conf['webhookUrl']) : '';
    }


    /**
     * retrieve ConfigData of Linux2 Core DB
     * @return array
     */
    public function getLinux2Conf()
    {
        return $this->getSettings("serverCore");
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