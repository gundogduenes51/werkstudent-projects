<?php
require_once "AbrController.php";

class AbrLoginController extends AbrController
{
    public $loginokay = false;
    public $username;
    protected $action ;

    protected $viewClassName ;
    protected $viewClass;
    /**
     * @var AbrLoginModel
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

            if (is_array($loginResult)) {
                $loginErrors = $loginResult;
            } elseif ($loginResult === false) {
                # du darfst hier nicht rein
                AbrLogger::error("Login failed",null,false);
                $loginErrors['global'] = "Login fehlgeschlagen.";
                unset($_SESSION);
            } elseif ($loginResult === true) {
                # herzlüch wüllkommen
                $_SESSION['login'] = 1;
                $_SESSION['username'] = $this->username;
                $this->loginokay = true;
                AbrLogger::log("Login");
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
            header("Location: index.php?page=", true, 302);
            session_write_close();
            exit();
        }
        parent::finalSteps();
    }
}