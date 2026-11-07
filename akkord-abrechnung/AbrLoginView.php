<?php
require_once "AbrView.php";

class AbrLoginView extends AbrView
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