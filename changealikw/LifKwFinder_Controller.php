<?php
#require_once ("methods.php");
require_once("LifKwFinder_Settings.php");

class LifKwFinder_Controller extends LifKwFinder_Base
{

    /**
     * @var LifKwFinder_Settings
     */
    protected $settings;

    /**
     * @var string
     */
    protected $action;

    public $bin; // storage for controller

    /**
     * @var string
     */
    protected $page = "host";

    /**
     * @var bool
     */
    protected $isLoggedIn = false;

    /**
     * @var string
     */
    protected $selectedDb;


    /**
     * @var LifKwFinder_View
     */
    protected $viewClass;

    /**
     * @var string
     */
    protected $viewClassName;

    /** @var LifKwFinder_Model */
    protected $modelClass;

    /**
     * @var mixed|string|null
     */
    protected $debug = true;

    protected $isAjax;

    public function __construct()
    {
        parent::__construct();

        $this->settings = LifKwFinder_Settings::getInstance(); // TODO: delete settings or transform it into default settings

        $this->isLoggedIn = $this->getSessionValue("login") == 1;

        if (defined('LifKwFinder_FAKE_LOGIN') && LifKwFinder_FAKE_LOGIN == 1) {
            $this->isLoggedIn = true;
        }

        $requested_page = $this->getRequestValue("page");

        if ($this->isLoggedIn && empty($requested_page)) {
            $this->page = "";
        } else {
            $this->page = $requested_page ?? "login";
        }

        if ($this->page == "logout") {
            if (session_status() == PHP_SESSION_ACTIVE) {
                $username = $_SESSION['username'] ?? 'unknown';
                LifKwFinder_Logger::log("Logout");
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

        $this->debug = $this->getRequestValue('debug', 0);
        $this->isAjax = $this->getRequestValue('ajax', 0);

        $getvalue = $this->getGetValue('page', 'page');
        $postvalue = $this->getPostValue('page', 'page');

        if ($getvalue !== 'page' && $postvalue !== 'page' && $getvalue !== $postvalue) {

            #http_redirect(); <- $post
        }
//        $this->viewClassName = $this->getViewClassName();
//        $this->viewClass = self::loadClass($this->viewClassName); #new BASE_PROJECTHostView();
//
//        $this->viewClass->isAjax = $this->isAjax;
//        $this->viewClass->debug = $this->debug;
//
//        //Übernehme Model-Objekt aus View BASE_PROJECTHostModel
//        //Hinweis: wir erzeugen keine neue Instanz des Models, sondern übernehmen das Objekt, dass uns die View schon erzeugt hat.
//        $this->modelClass = $this->viewClass->modelClass;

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
        $this->viewClassName = $this->getViewClassName();
        $this->viewClass = self::loadClass($this->viewClassName); #new BASE_PROJECTHostView();

        $this->viewClass->isAjax = $this->isAjax;
        $this->viewClass->debug = $this->debug;

        //Übernehme Model-Objekt aus View BASE_PROJECTHostModel
        //Hinweis: wir erzeugen keine neue Instanz des Models, sondern übernehmen das Objekt, dass uns die View schon erzeugt hat.
        $this->modelClass = $this->viewClass->modelClass;

        if ($this->debug) {
            echo "page:" . $this->page . PHP_EOL;
        }
        $this->viewClass->addValueintoStorage('count', 0);
    }

    /**
     * @return string
     */
    protected function getViewClassName()
    {
        return "LifKwFinder_" . ucfirst($this->page) . "View";
    }

    /**
     * @return void
     */
    public function analyzeRequest()
    {
        if ($this->debug) {
            echo "analyze ... <br />";
        }

        $this->action = $this->getRequestValue('action');
        $this->viewClass->addValueintoStorage('action', $this->action);

        if ($this->action == "findLifKw") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            $lifn_input  = $this->getRequestValue('lifn');

            // --- LIFN VALIDATION ---
            if ($this->isValidLifn($lifn_input)) {
                $this->lifn = $lifn_input;
            } else {
                $this->lifn = null; // Mark as invalid
                $this->viewClass->addValueintoStorage('error', 'LifN muss 5 Ziffern lang sein');
            }

            // Only store valid input to the view's storage/session
            if (!is_null($this->lifn)) {
                $this->viewClass->addValueintoStorage('lifn', $this->lifn);
                $_SESSION['lifn_stored'] = $this->lifn;
            }else {
                $_SESSION['lifn_stored'] = '';
            }
            $_SESSION['kwList_stored'] = [];
            $this->viewClass->addValueintoStorage('kw_data', []);
        }

        if ($this->action == "updateKw") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');

            $this->kwList = $this->getRequestValue('selected_kws', []);
            $kwTextNeu_input = $this->getRequestValue('kw_text_neu');
            $this->updateMode = $this->getRequestValue('update_mode');


            // 1. Retrieve the original search data from the persistent storage (Session)
            $lifn_stored = $this->getSessionValue('lifn_stored');
            $kw_data_stored = $this->getSessionValue('kw_data_stored', []);


            // 2. Restore the data to the current request's view storage for the template to render
            $this->viewClass->addValueintoStorage('lifn', $lifn_stored);
            $this->viewClass->addValueintoStorage('kw_data', $kw_data_stored);

            $this->kwTextNeu = null;
            $isValidUpdate = true;

            if (empty($this->kwList)) {
                $this->viewClass->addValueintoStorage('zeilen_error', 'Bitte wählen Sie die Zeilen aus, die Sie aktualisieren möchten.');
                $isValidUpdate = false;
            }

            if ($this->updateMode == 'leer') {
                $this->kwTextNeu = '';
            } elseif ($this->updateMode == 'input') {
                $kwTextNeu_input = strtoupper($kwTextNeu_input);

                if (empty($kwTextNeu_input)) {
                    $this->viewClass->addValueintoStorage('kw_error', 'Neue KW darf nicht leer sein.');
                    $isValidUpdate = false;
                } elseif ($this->isValidKw($kwTextNeu_input)) {
                    $this->kwTextNeu = $kwTextNeu_input;
                } else {
                    $this->viewClass->addValueintoStorage('kw_error', 'Neue KW invalid.');
                    $isValidUpdate = false;
                }
            } else {
                $this->viewClass->addValueintoStorage('kw_error', 'Bitte Update-Mode auswählen (Leer oder neue KW).');
                $isValidUpdate = false;
            }

            if ($isValidUpdate) {
                $this->viewClass->addValueintoStorage('kwList_to_update', $this->kwList);
                $this->viewClass->addValueintoStorage('kwNeu_to_update', $this->kwTextNeu);
            } else {
                $this->kwList = null;
                $this->kwTextNeu = null;
            }
        }
    }

    /**
     * @return void
     */
    public function handleRequest()
    {

        if ($this->debug) {
            echo "handle ... <br />";
        }


        if ($this->action == "findLifKw") {
            if (!empty($this->lifn)) {
                $kw_data = $this->modelClass->findLifKw($this->lifn);
                $total_count = array_sum(array_column($kw_data, 'count'));
                $this->viewClass->addValueintoStorage('count', $total_count);
                $this->viewClass->addValueintoStorage('kw_data', $kw_data);
                $_SESSION['kw_data_stored'] = $kw_data;
            } else {
                // If validation failed for findLifKw, set count to -1 to hide the update form.
                $this->viewClass->addValueintoStorage('count', -1);
            }
        }

        if ($this->action == "updateKw") {

            $lifn_stored = $this->getSessionValue('lifn_stored');
            $kwList_to_update = $this->viewClass->getStorageValue('kwList_to_update');
            $kwNeu_to_update = $this->viewClass->getStorageValue('kwNeu_to_update');

            $kw_data_stored = $this->getSessionValue('kw_data_stored', []);
            $total_count = array_sum(array_column($kw_data_stored, 'count'));
            $this->viewClass->addValueintoStorage('count', $total_count);


            if (!empty($lifn_stored) && !empty($kwList_to_update) && isset($kwNeu_to_update)) {
                $updateResult = $this->modelClass->updateKw($lifn_stored, $kwList_to_update, $kwNeu_to_update);

                if ($updateResult >= 0) {
                    $updateMessage = "Erfolgreich aktualisiert! Betroffene Zeilen: " . $updateResult;
                    $this->viewClass->addValueintoStorage('updateResult', $updateMessage);

                    //$new_kw_data = $this->modelClass->findLifKw($lifn_stored);
                    //$new_total_count = array_sum(array_column($new_kw_data, 'count'));

//                    $this->viewClass->addValueintoStorage('count', $new_total_count);
  //                  $this->viewClass->addValueintoStorage('kw_data', $new_kw_data);
    //                $_SESSION['kw_data_stored'] = $new_kw_data;

                } else {
                    $this->viewClass->addValueintoStorage('updateResult', 'DB Update unerfolgreich!');
                }
            }
        }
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
        // Show update status messages
//        if ($updateResult = $this->viewClass->getStorageValue('updateResult')) {
//            $color = strpos($updateResult, 'Erfolgreich') !== false ? 'green' : 'red';
//            echo "<h3 style='color: {$color};'>Update Status: " . $updateResult . "</h3>";
//        }

//        // Show input validation error message if set
//        if ($error = $this->viewClass->getStorageValue('error')) {
//            echo "<h3 style='color: red;'>Input Error: " . $error . "</h3>";
//        }
//
//        // Show update specific error message if set
//        if ($updateError = $this->viewClass->getStorageValue('update_error')) {
//            echo "<h3 style='color: red;'>Update Error: " . $updateError . "</h3>";
//        }


//        print_r($_SESSION);
//        echo "''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''<br>" ;
//        print_r($_POST);
//        echo "''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''<br>";
        $this->viewClass->showHtml();

    }

    /**
     * @return string
     */
    public function getControllerClassName()
    {
        return "LifKwFinder_" . ucfirst($this->page) . "Controller";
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
}