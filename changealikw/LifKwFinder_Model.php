<?php

require_once "LifKwFinder_Table.php";
require_once "LifKwFinder_Settings.php";
require_once 'mysqli2.php';

class LifKwFinder_Model extends LifKwFinder_Base
{

    public $table;
    public $tableClassName;
    public $debug;
    /**
     * @var LifKwFinder_Settings
     */
    protected $settings;

    //Linux2
    public $hostLinux2;
    public $userLinux2;
    public $passLinux2;
    private $serverConfigLinux2;


    private $db_z;
    /**
     *
     */
    public function __construct()
    {
        $this->settings = LifKwFinder_Settings::getInstance();

        $resolvePass = function(array $cfg): string {
            if (ENVIRONMENT == 'TEST') {
                // 2) if pass is a file path
                if (!is_null($cfg['pass']) && is_string($cfg['pass']) && file_exists($cfg['pass'])) {
                    $pw = file_get_contents($cfg['pass']);
                    if ($pw === false) {
                        throw new Exception("Password file cannot be read: " . $cfg['pass']);
                    }
                    return trim($pw);
                }
                // 3) if pass is a password text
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
            }else {
                // 0) no pass or empty string: read config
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

                // 1) if pass is a filepath
                if (is_string($cfg['pass']) && file_exists($cfg['pass'])) {
                    $pw = file_get_contents($cfg['pass']);
                    if ($pw === false) {
                        throw new Exception("Password file cannot be read: " . $cfg['pass']);
                    }
                    return trim($pw);
                }

                // 2) if pass is a string
                if (is_string($cfg['pass'])) {
                    return $cfg['pass'];
                }

                throw new Exception("No password resolved for host " . ($cfg['host'] ?? '?'));
            }
        };

        try {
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
            }else{
                $this->db_z  = new mysqli2(
                    $this->hostLinux2, $this->userLinux2, $this->serverConfigLinux2['pass'],
                    $this->serverConfigLinux2['schema'] ?? "wws"
                );
            }
        } catch (Exception $e) {
            LifKwFinder_Logger::error("DB init failed: " . $e->getMessage());
            throw new Exception($e);
        }

        $appDbServerKey = 'linux2';

        $this->table = new LifKwFinder_Table($appDbServerKey, ENVIRONMENT);
        parent::__construct();
    }




    public function findLifKw($lifn)
    {
        return $this->table->findLifKw($lifn);
    }

    public function updateKw($lifn, $kwList, $kwTextNeu)
    {
        return $this->table->updateKw($lifn, $kwList, $kwTextNeu);
    }




}