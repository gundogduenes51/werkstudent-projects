<?php

require_once "DhcpView.php";

/**
 * @deprecated
 */
class DhcpLeaseView extends DhcpView
{

    protected $leaseHtmlTable;

    /**
     *
     */
    public function __construct()
    {
        $this->modelClassName = str_replace("View", "Model", get_class($this));
        $this->showHtml();
        parent::__construct();
    }

}