<?php
#require_once ("methods.php");
require_once("DhcpSettings.php");

class DhcpController extends DhcpBase
{

    /**
     * @var DhcpSettings
     */
    protected $settings;

    /**
     * @var string
     */
    protected $action;

    /**
     * @var string
     */
    protected $page;

    /**
     * @var bool
     */
    protected $isLoggedIn = false;

    /**
     * @var string
     */
    protected $selectedDb;


    /**
     * @var DhcpView
     */
    protected $viewClass;

    /**
     * @var string
     */
    protected $viewClassName;

    /** @var DhcpModel */
    protected $modelClass;

    /**
     * @var mixed|string|null
     */
    protected $debug;

    protected $isAjax;

    public function __construct()
    {
        parent::__construct();

        $this->settings = DhcpSettings::getInstance();

        $this->isLoggedIn = $this->getSessionValue("login") == 1;

        if (defined('DHCP_FAKE_LOGIN') && DHCP_FAKE_LOGIN == 1) {
            $this->isLoggedIn = true;
        }

        $this->page = $this->getRequestValue("page", DhcpSettings::getInstance()->getSettings('defaultPage'));

        if ($this->page == "logout") {
            if (session_status() == PHP_SESSION_ACTIVE) {
                $username = $_SESSION['username'] ?? 'unknown';
                DhcpLogger::log("Logout");
                $_SESSION = array();
            }
            header("Location: index.php", true, 302);
            session_write_close();
            exit;
        }

        if (!$this->isLoggedIn) {
            if (session_status() == PHP_SESSION_ACTIVE) {
                $_SESSION = array();
            }
            if ($this->getRequestValue('action') == 'login') {
                $this->page = "login";
            } else {
                if ($this->page != "login") {
                    header("Location: index.php?page=login", true, 302);
                    session_write_close();
                    exit();
                }
            }
        }

        $this->debug = $this->getRequestValue('debug', 0); # DhcpSettings::getInstance()->getSettings('debugLog'));
        $this->isAjax = $this->getRequestValue('ajax', 0);

        $getvalue = $this->getGetValue('page', 'page');
        $postvalue = $this->getPostValue('page', 'page');

        if ($getvalue !== 'page' && $postvalue !== 'page' && $getvalue !== $postvalue) {

            #http_redirect(); <- $post
        }
    }

    /**
     * @return void
     * @throws Exception
     */
    // called by index.php
    /**
     * retrieve a value from $_SESSION
     * @param $name
     * @param $default
     * @return mixed|null
     */
    protected function getSessionValue($name, $default = null)
    {
        return $_SESSION[$name] ?? $default;
    }

    /**
     * retrieve a value from $_SESSION, $_POST or $_GET
     * @param $name
     * @param $default
     * @param $scope
     * @return mixed|string|null
     */
    public function getRequestValue($name, $default = null, $scope = null)
    {
        switch ($scope) {
            case "session":
            {
                return $this->getSessionValue($name, $default);
            }
            case "post":
            {
                return $this->getPostValue($name, $default);
            }
            case "get":
            {
                return $this->getGetValue($name, $default);
            }
            default:
            {
                $request = array_merge($_GET, $_POST);
                return $request[$name] ?? $default;
            }
        }
    }

    /**
     * retrieve a value from $_POST
     * @param $name
     * @param $default
     * @return mixed|string|null
     */
    protected function getPostValue($name, $default = null)
    {
        if (isset($_POST[$name])) {
            return $this->security($_POST[$name]);
        } else {
            return $default;
        }
    }

    /**
     * retrieve a value from $_GET
     * @param $name
     * @param $default
     * @return mixed|null
     */
    protected function getGetValue($name, $default = null)
    {
        return $_GET[$name] ?? $default;
    }


    public function init()
    {
        $this->viewClassName = $this->getViewClassName(); #Dhcp{Host}View
        $this->viewClass = self::loadClass($this->viewClassName); #new DhcpHostView();

        $this->viewClass->isAjax = $this->isAjax;
        $this->viewClass->debug = $this->debug;

        //Übernehme Model-Objekt aus View DhcpHostModel
        //Hinweis: wir erzeugen keine neue Instanz des Models, sondern übernehmen das Objekt, dass uns die View schon erzeugt hat.
        $this->modelClass = $this->viewClass->modelClass;
        $this->modelClass->debug = $this->debug;

        if ($this->debug) {
            echo "page:" . $this->page . PHP_EOL;
        }
    }

    /**
     * @return string
     */
    protected function getViewClassName()
    {
        return "Dhcp" . ucfirst($this->page) . "View";
    }

    /**
     * @return void
     */
    public function analyzeRequest()
    {
        // auswerten aller möglichen kombinationen und variablen die über $_GET oder $_POST kommen
        // damit ist gemeint ->
        // zb bei fehlendem wert einen default wert zu setzen

        // das heisst:
        // wenn zB action = suche kommt, dann hole auch die argumente die für eine suche notwndig sind aus dem request.
        // Suchbegriff, WoWirdGesucht, Page, ItemLimitPerPage,

        if ($this->debug) {
            echo "analyze ... <br />";
        }

        $this->selectedDb = $this->getRequestValue('selectedDb', $this->getSessionValue('selectedDb', DhcpSettings::getInstance()->getSettings('defaultDhcpHost')));
    }

    /**
     * @return void
     */
    public function handleRequest()
    {
        // entscheide welche aktion jetzt auszuführen ist und rufe entsprechende methoden auf oder lade neue dateien (zB DhcpHostController oder DhcpLeaseModel)

        if ($this->debug) {
            echo "handle ... <br />";
        }

        $_SESSION['selectedDb'] = $this->selectedDb;
        $this->viewClass->addValueintoStorage('selectedDb', $this->selectedDb);
    }

    /**
     * @return void
     */
    public function finalSteps()
    {
        #echo $this->viewClassName;
        // hole daten die fürs html für die view wichtig sind
        if ($this->debug) {
            echo "final ... <br />";
        }
        $this->viewClass->showHtml();

    }

    /**
     * @return string
     */
    public function getControllerClassName()
    {
        return "Dhcp" . ucfirst($this->page) . "Controller";
    }

    /**
     * @return mixed|string|null
     * @deprecated unused
     */
    public function getPage()
    {
        return $this->page;
    }

    /**
     * @return string
     */
    public function getSelectedDb()
    {
        return $this->selectedDb;
    }

    /**
     * @return string
     */
    public function getAction()
    {
        return $this->action;
    }

    /**
     * retrieve all $_POST-values
     * @return array
     * @deprecated unused
     */
    protected function getPostValues()
    {
        $data = array(
            'mac' => $this->security($this->getPostValue('dhcp_identifier')),
            'ip' => $this->security($this->getPostValue('ipv4_address')),
            'host' => $this->security($this->getPostValue('hostname'))
        );
        return $data;
    }

}