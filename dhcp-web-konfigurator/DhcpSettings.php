<?php

require_once 'DhcpSettingsObj.php';

// Umgebung aus APP_ENV (z.B. per docker-compose). demo = Kea/SSH-Funktionen deaktiviert
if (!defined('ENVIRONMENT')) {
    define('ENVIRONMENT', getenv('APP_ENV') ?: 'demo');
}


class DhcpSettings
{
    private static $instance = null;

    /**
     * @var DhcpSettingsObj
     */
    private $settings;

    /**
     *
     * @var array[]
     */
    private $dhcpServers = array(
        array('name' => 'dhcp-hq',        'title' => 'Zentrale'),
        array('name' => 'dhcp-branch-1',  'title' => 'Filiale 1'),
        array('name' => 'dhcp-branch-2',  'title' => 'Filiale 2'),
        array('name' => 'dhcp-branch-3',  'title' => 'Filiale 3'),
        array('name' => 'dhcp-wh-north',  'title' => 'Lager Nord'),
        array('name' => 'dhcp-wh-south',  'title' => 'Lager Süd'),
    );

    /**
     * Verzeichnis mit den JSON-Konfigurationen der Kea-Datenbanken (eine Datei pro DHCP-Server).
     * Demo: ./config/demo (im Repo, ohne Zugangsdaten)
     * @var string
     */
    private $configDir;

    /**
     * Zentrale DB fuer den Login (Schema wws). Werte kommen aus Umgebungsvariablen.
     * @var array
     */
    private $serverLinux2 = array();

    private $connTitles = array();

    /**
     * Filename on Kea-Server containing configs for reading subnet-Infos
     * @var string
     */
    private $remoteKeaFileName = '/etc/kea/kea-dhcp4.conf';

    private $debugLog = false;

    private $logDir = '/var/www/log/';

    private $defaultDhcpHost = 'dhcp-hq';

    private $defaultPage = 'login';


    /**
     * @throws Exception
     */
    private function __construct()
    {
        // private to prevent direct object creation

        $this->configDir = rtrim(getenv('DHCP_CONFIG_DIR') ?: __DIR__ . '/config/demo', '/');
        $this->serverLinux2 = array(
            'host' => getenv('DB_HOST') ?: 'db',
            'user' => getenv('DB_USER') ?: 'dhcpweb',
            'config' => getenv('DB_PASS_FILE') ?: '',
            'pass' => null, // wird im Constructor gesetzt
            'schema' => 'wws'
        );
        foreach ($this->dhcpServers as $i => $dhcpServer) {
            $this->dhcpServers[$i]['configpath'] = $this->configDir . '/' . $dhcpServer['name'] . '.conf';
            $this->connTitles[$dhcpServer['title']] = $dhcpServer['name'];
        }

        $this->settings = new DhcpSettingsObj();
        $this->settings->serverCore = $this->serverLinux2;
        $this->settings->debugLog = $this->debugLog;
        $this->settings->logDir = $this->logDir;
        $this->settings->defaultDhcpHost = $this->defaultDhcpHost;
        $this->settings->defaultPage = $this->defaultPage;

        // get pw of Core-Connection: DB_PASS oder Datei aus DB_PASS_FILE
        $corepass = getenv('DB_PASS');
        if ($corepass === false || $corepass === '') {
            if (!file_exists($this->settings->serverCore['config'])) {
                throw new Exception('DB_PASS not set and file ' . $this->settings->serverCore['config'] . ' not found.');
            }
            $corepass = file_get_contents($this->settings->serverCore['config']);
            if ($corepass === false) {
                throw new Exception('could not read from ' . $this->settings->serverCore['config']);
            }
        }

        $this->settings->serverCore['pass'] = trim($corepass);

        // read configuration-files for Dhcp DB Servers
        foreach ($this->dhcpServers as $dhcpServer) {
            $conf = $this->_readDhcpConfigFile($dhcpServer['configpath']);
            $this->settings->connections[$dhcpServer['name']] = $conf;
            $this->settings->connTitles[$dhcpServer['name']] = $dhcpServer['title'];
        }
    }

    /**
     * @param string $filename
     * @return array
     * @throws Exception
     */
    private function _readDhcpConfigFile($filename)
    {
        if (!file_exists($filename)) {
            throw new Exception("file $filename not found.");
        }
        $jsoncontent = file_get_contents($filename);
        if ($jsoncontent === false) {
            throw new Exception("could not read from $filename");
        }
        $content = json_decode($jsoncontent, true);
        if ($content === null) {
            throw new Exception("could not parse content of $filename; no json?");
        }
        // leere Felder aus Umgebungsvariablen ergaenzen -> Zugangsdaten stehen nie in der Datei
        $defaults = array('host' => $this->serverLinux2['host'], 'user' => $this->serverLinux2['user'], 'pass' => getenv('DB_PASS') ?: '');
        foreach ($defaults as $key => $value) {
            if (empty($content[$key])) {
                $content[$key] = $value;
            }
        }
        return $content;
    }

    /**
     * get Singleton Instance of DhcpSettings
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
     * @param $server
     * @return string|null
     */
    public function getConnectionTitle($server)
    {
        $titles = $this->getSettings("connTitles");
        if (!array_key_exists($server, $titles)) {
            return null;
        }
        return $titles[$server];
    }

    /**
     * @return array
     */
    public function getConnectionTitles()
    {
        return $this->getSettings("connTitles");
    }

    public function getConfigPath($server)
    {
        return $this->configDir . '/' . $server . '.conf';
    }

    public function getTitleKey($title)
    {
        return $this->connTitles[$title];
    }

    /**
     * retrieve array of Subnets of a server
     * @param $server
     * @return array
     */
    public function getSubnets($server)
    {
        $conns = $this->getSettings("connections");
        if (!array_key_exists($server, $conns)) {
            return array();
        }
        $conf = $conns[$server];
        if (!isset($conf['subnets'])) {
            return array();
        }
        return $conf['subnets'];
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
     * @return void
     * @throws Exception
     */
    public function updateSubnets()
    {
        if (ENVIRONMENT === 'demo') {
            DhcpLogger::error('Subnetz-Abgleich mit den Kea-Servern (per SSH) ist im Demo-Modus deaktiviert.');
            return;
        }
        foreach ($this->dhcpServers as $dhcpServer) {
            $localConfigFile = $dhcpServer['configpath'];

            $localKeaFile = $this->_getKeaConfig($dhcpServer['name']);
            $subnets = $this->_getSubnetFromConfig($localKeaFile);
            $this->_writeSubnetsToLocalConfig($subnets, $localConfigFile);
        }
    }

    /**
     * @param string $hostname
     * @return string
     * @throws Exception
     */
    private function _getKeaConfig($hostname)
    {
        $localKeaFileName = $this->configDir . '/' . $hostname . '.' . basename($this->remoteKeaFileName);

        if (!is_writable($this->configDir)) {
            throw new Exception('Directory ' . $this->configDir . ' is not writable.');
        }

        $conn = $this->getConnectionInfo($hostname);

        try {
            $sshConnection = ssh2_connect($hostname, 22);
            ssh2_auth_password($sshConnection, 'dhcpweb', $conn['dhcpweb']);
            ssh2_scp_recv($sshConnection, $this->remoteKeaFileName, $localKeaFileName);
            ssh2_disconnect($sshConnection);
        } catch (Exception $ex) {
            throw new Exception('error during ssh operations with ' . $hostname);
        } finally {
            if (!is_null($sshConnection) && $sshConnection !== false) {
                ssh2_disconnect($sshConnection);
            }
        }
        return $localKeaFileName;
    }

    /**
     * @param $server
     * @return array|null
     */
    public function getConnectionInfo($server)
    {
        $conns = $this->getSettings("connections");
        if (!array_key_exists($server, $conns)) {
            return null;
        }
        return $conns[$server];
    }

    /**
     * @param $key
     * @return mixed
     */
    public function getSettings($key)
    {
        return $this->settings->$key;
    }

    public function setDebug($value) {
        $this->settings->debugLog = $value;
    }
    /**
     * @param string $localKeaFile
     * @return array
     * @throws Exception
     */
    private function _getSubnetFromConfig($localKeaFile)
    {
        $subnets = array();

        if (!file_exists($localKeaFile)) {
            throw new Exception('local Kea-Config file not found: ' . $localKeaFile);
        }

        $filecontent = file_get_contents($localKeaFile);
        $jsonObj = json_decode($filecontent, true);
        if (json_last_error() != 0) {
            throw new Exception('could not parse Kea-Config json from ' . $localKeaFile . ' Msg: ' . json_last_error_msg());
        }
        if (!isset($jsonObj['Dhcp4']['shared-networks'][0]['subnet4'])) {
            throw new Exception('missing "subnet4"-config-entry in Kea-Config file: ' . $localKeaFile);
        }
        foreach ($jsonObj['Dhcp4']['shared-networks'][0]['subnet4'] as $subnet) {
            $subnets[$subnet['id']] = $subnet['subnet'];
            DhcpLogger::error($subnets[$subnet['id']]);
        }
        return $subnets;
    }

    /**
     * @param array $subnets
     * @param string $localConfigFile
     * @return void
     */
    private function _writeSubnetsToLocalConfig($subnets, $localConfigFile)
    {
        $localConf = json_decode(file_get_contents($localConfigFile));
        $localConf->subnets = $subnets;
        file_put_contents($localConfigFile, json_encode($localConf));
    }

}