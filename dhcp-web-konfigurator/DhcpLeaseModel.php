<?php
require_once "DhcpModel.php";
require_once "DhcpLeaseTable.php";

class DhcpLeaseModel extends DhcpModel
{

    public $table;

    /**
     *
     */
    public function __construct()
    {
        $this->tableClassName = str_replace("Model", "Table", get_class($this));
        parent::__construct();

    }

    /**
     * @param $ip
     * @return mixed
     */
    public function deleteLeaseRecord($ip)
    {
        return $this->table->deleteLeaseRecordByIp($ip);
    }
}