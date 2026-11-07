<?php
require_once "LifKwFinder_Controller.php";

class LifKwFinder_LoginController extends LifKwFinder_Controller
{
    public $loginokay = false;
    public $username;
    protected $action ;

    protected $viewClassName ;
    protected $viewClass;
    /**
     * @var LifKwFinder_LoginModel
     */
    protected $modelClass;

    /**
     * @return void
     */
    public function analyzeRequest()
    {
        parent::analyzeRequest();

        $this->action = $this->getRequestValue('action');

        // wenn suche dann brauchste auch werte für paging usw
        // wenn addnewhost, dann brauchen wir auch werte aus dem formular
        if ($this->action == "login") {
            $this->username = $this->getRequestValue('inputLogin');
            $this->password = $this->getRequestValue('inputPassword');
        }


    }

    /**
     * @return void
     */
    public function handleRequest()
    {
        parent::handleRequest();

        $loginErrors = array();
        if ($this->action == "login") {
            $loginResult = $this->modelClass->checkUserPass($this->username, $this->password);
//            $loginResult = true;
            if (is_array($loginResult)) {
                $loginErrors = $loginResult;
            } elseif ($loginResult === false) {
                # du darfst hier nicht rein
                LifKwFinder_Logger::error("Login failed",null,false);
                $loginErrors['global'] = "Login fehlgeschlagen.";
                unset($_SESSION);
            } elseif ($loginResult === true) {
                # herzlüch wüllkommen
                $_SESSION['login'] = 1;
                $_SESSION['username'] = $this->username;
                $this->loginokay = true;
                LifKwFinder_Logger::log("Login");
            }
        }

        $this->viewClass->addValueintoStorage("loginErrors", $loginErrors);
    }


    /**
     * @return void
     */
    public function finalSteps()
    {
        if ($this->loginokay) {
            # redirect to page host + exit here
            header("Location: index.php", true, 302);
            session_write_close();
            exit();
        }
        parent::finalSteps();
    }
}