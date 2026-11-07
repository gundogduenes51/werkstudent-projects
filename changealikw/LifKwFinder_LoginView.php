<?php
require_once "LifKwFinder_View.php";

class LifKwFinder_LoginView extends LifKwFinder_View
{
    /**
     *
     */
    public function __construct()
    {
        $this->modelClassName = str_replace("View", "Model", get_class($this));
        parent::__construct();
    }


    /**
     * @return void
     */
    public function showHtml()
    {
        if (!$this->isAjax) {

            include "templates/pageHeadLogin.tpl";

            $this->showLoginForm();

            include "templates/pageFooterLogin.tpl";
        }
    }

    /**
     * @return void
     */
    public function showLoginForm()
    {

        include "templates/loginPage.tpl";
    }
}