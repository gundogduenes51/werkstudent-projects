<?php

require_once "DhcpTable.php";
require_once "DhcpSettings.php";

class DhcpModel extends DhcpBase
{

    public $table;
    public $tableClassName;
    public $debug;
    /**
     * @var DhcpSettings
     */
    protected $settings;

    /**
     *
     */
    public function __construct()
    {
        $this->settings = DhcpSettings::getInstance();
        parent::__construct();
    }

    /**
     * @param $dbServer
     * @return void
     */
    public function loadTable($dbServer)
    {
        if ($dbServer == "" || $dbServer == null) {
            $dbServer = DhcpSettings::getInstance()->getSettings('defaultDhcpHost');
        }
        $this->table = new $this->tableClassName($dbServer);
    }

    /**
     * @param $id
     * @return mixed|bool
     */
    public function getRecordById($id)
    {
        $data = $this->table->getRecordById($id);
        if (!empty($data)) {
            return $data[0];
        }
        return false;
    }

    /**
     * @param $ids
     * @return mixed
     */
    public function deleteRecords($ids)
    {
        return $this->table->deleteRecords($ids);
    }


}