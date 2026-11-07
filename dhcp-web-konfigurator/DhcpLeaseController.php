<?php
require_once "DhcpController.php";

/**
 * @deprecated
 */
class DhcpLeaseController extends DhcpController
{

    public $action;

    /**
     * @return void
     */
    public function analyzeRequest()
    {
        parent::analyzeRequest();

        if ($this->action == "delete") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            $this->delete_id = $this->getRequestValue('id');
            $this->host_id = $this->getRequestValue('id');
        }
    }

    /**
     * @return void
     */
    public function handleRequest()
    {
        parent::handleRequest();
    }

    /**
     * @return void
     */
    public function finalSteps()
    {
        $this->modelClass->loadTable("DhcpLeaseTable");
        parent::finalSteps();
    }

}