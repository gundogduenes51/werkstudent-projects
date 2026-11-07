<?php
require_once "DhcpView.php";
require_once "DhcpController.php";
require_once "DhcpTable.php";
require_once "DhcpLeaseModel.php";

class DhcpHostController extends DhcpController
{


    public $edit_row;

    /**
     * @var DhcpHostModel
     */
    protected $modelClass;

    /**
     * @var DhcpHostView
     */
    protected $viewClass;

    /**
     * @return void
     */
    public function analyzeRequest()
    {
        // wenn suche dann brauchste auch werte für paging usw
        // wenn addnewhost, dann brauchen wir auch werte aus dem formular

        parent::analyzeRequest();

        $this->action = $this->getRequestValue('action');
#        $this->page = $this->getRequestValue('page' );
        $this->modelClass->loadTable($this->selectedDb);

        // @todo enes: variablen-namen abgleichen/korrigieren -> template
        if ($this->action == "searchInServers") {
            $this->searchValue = $this->getRequestValue('searchValue');
        }

//        if ($this->action == "filterServers") {
//            $this->searchValue = $this->getRequestValue('searchValue');
//            $this->selectedDb = $this->getRequestValue("selectedDb");
//        }

        if ($this->action == "delete") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            $this->delete_id = $this->getRequestValue('id');
            #var_dump($this->delete_id);
            $this->host_id = $this->getRequestValue('id');
        }

        if ($this->action == "deleteLease") {
            $this->ip = $this->getRequestValue('ip');
        }

        if ($this->action == "edit") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            $this->host_id = $this->getRequestValue('id');
            $this->mac = $this->getRequestValue('dhcp_identifier');
            $this->ip = $this->getRequestValue('ipv4_address');
            $this->hostname = $this->getRequestValue('hostname');
        }

        if ($this->action == "addNewHost") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            $this->mac = $this->getRequestValue('dhcp_identifier');
            $this->ip = $this->getRequestValue('ipv4_address');
            $this->hostname = $this->getRequestValue('hostname');
        }

        if ($this->action == "readConfig") {
            $this->selectedDb = $this->getRequestValue("selectedDb");
            $this->submitButton = $this->getRequestValue("submitButton");
            $this->formName = $this->getRequestValue('formName');
        }
        if (!empty($this->getRequestValue('searchValue'))) {
            $this->searchValue = $this->getRequestValue('searchValue');
        }
    }

    /**
     * @return void
     * @throws Exception
     */
    public function handleRequest()
    {
//        echo 'DJDSAJKDBKSADJK';
        parent::handleRequest();

        if ($this->action == "readConfig") {
            $this->handleReadConfigRequest();
        }

        if ($this->action == 'delete') {
            $this->handleDeleteRequest();
        }

        if ($this->action == 'deleteLease') {
            $this->handleDeleteLeaseRequest();
        }

        if ($this->action == "addNewHost") {
            $this->handleAddHostRequest();
        }

        if ($this->action == "edit") {
            $this->handleEditRequest();
        }

        if ($this->action == "getHostData") {
            $this->handleDataTableRequest();
        }
        if ($this->action == "searchInServers"){
            $this->handleSearchRequest();
        }
//        if ($this->action == "filterServers"){
//            $this->handleFilterServersRequest();
//        }

// unterer Bereich HandleRequest für Storage Bereitstellung. Idea: eventuell in eigene Funktion auslagern um HandleRequest übersichtlich zu halten

        $datafrmSearchHosts = new stdClass();
        $datafrmSearchHosts->mac = "mac";
        $datafrmSearchHosts->macValidate = true;
        if (!$datafrmSearchHosts->macValidate) {
            $datafrmSearchHosts->macCssClass = 'error-red';
        } else {
            $datafrmSearchHosts->macCssClass = '';
        }
        $this->viewClass->addValueintoStorage('frmSearchHosts', $datafrmSearchHosts);
        $this->viewClass->addValueintoStorage('page', $this->page);
        $this->viewClass->addValueintoStorage('action', $this->action);
        $this->viewClass->addValueintoStorage('selectedDb', $this->selectedDb);
        $this->viewClass->addValueintoStorage('selectedDbTitle', $this->settings->getConnectionTitle($this->selectedDb));
        if ( isset ($this->searchValue)) {
            $this->viewClass->addValueintoStorage('SearchValue', $this->searchValue);
        }
        $AddHostData = new stdClass();

        if ($this->viewClass->getStorageValue('AddHostData') == '') {
            $AddHostData->mac = '';
            $AddHostData->ip = '';
            $AddHostData->hostname = '';
            $this->viewClass->addValueintoStorage('AddHostData', $AddHostData);
        }
    }

    public function handleSearchRequest()
    {


        $connections = $this->settings->getConnectionTitles();
        $searchResults = [];
        foreach ($connections as $serverName => $title) {
            $this->modelClass->loadTable($serverName);
            $count = $this->modelClass->countInServer(trim($this->searchValue));
            $searchResults[$title] = $count;
        }
        $this->viewClass->addValueintoStorage("SearchValue", $this->searchValue);

        $this->viewClass->addValueintoStorage("SearchInServersResults", $searchResults);
    }

//    public function handleFilterServersRequest()
//    {
//        $connections = $this->settings->getConnectionTitles();
//        $filterResults = [];
//        foreach ($connections as $serverName => $title) {
//            $this->modelClass->loadTable($serverName);
//            $records = $this->modelClass->filterInServer(trim($this->searchValue));
//            $filterResults[] = $records;
//        }
//        $this->viewClass->addValueintoStorage("FilterInServersResults", $filterResults);
//    }

    /**
     * @return void
     * @throws Exception
     */
    private function handleReadConfigRequest()
    {
        $configPath = DhcpSettings::getInstance()->getConfigPath($this->selectedDb);
        if (file_exists($configPath)) {
            DhcpSettings::getInstance()->updateSubnets();
            #$configContent = file_get_contents($configPath);
            #$this->viewClass->addValueintoStorage('configContent', $configContent);
        } else {
            DhcpLogger::error("Config-Datei existiert nicht in $configPath");
        }
    }

    /**
     * @return void
     */
    private function handleDeleteRequest()
    {
        # wenn nicht form submit aktiv ist mit "confirm"
        # dann: zeige template confirmDeleteHost
        # daten für view bereitstellen
        # -infos für die datensätze ermitteln und in storage ablegen

        # sonst: löschen



        if ($this->formName === "frmDeleteHost" && !empty($this->submitButton)) {
            if ($this->submitButton === "CancelSubmit") {
//                ob_clean();
                header('Location: index.php?page=host');
                session_write_close();
                exit;
            }elseif ($this->submitButton === "DeleteSubmit") {
                if (!empty($this->delete_id)) {


                $record = $this->modelClass->getRecordById($this->delete_id);
                $deletedHostIp = $record->ip;
                $this->ip = $this->string2ip($record->ip);
                $deletedHostMac = $record->mac;
                $deletedHostname = $record->hostname;


                $this->modelClass->deleteRecords(array($this->delete_id));

                DhcpLogger::log("delete Host", array($deletedHostMac, $deletedHostIp, $deletedHostname));

                $this->handleDeleteLeaseRequest();

                header('Location: index.php?page=host');
                session_write_close();
                exit;
                } else {
                $this->errors[] = "No rows to delete";
                }
            }
        }else{
            if (!empty($this->delete_id)) {
                $hostsToDelete = [];

                $record = $this->modelClass->getRecordById($this->delete_id);
                if ($record) {
                    $hostsToDelete[] = $record;
                }

                $this->viewClass->addValueintoStorage("hostsToDelete", $hostsToDelete);
                #$this->viewClass->getTemplate("templates/confirmDeleteHost.tpl");
            } else {
                $this->errors[] = "Keine Zeilen zum Löschen";
            }
        }
    }


    /**
     * @return void
     */
    private function handleDeleteLeaseRequest()
    {

        if (!empty($this->ip)) {
            $model = new DhcpLeaseModel();
            $model->loadTable($this->selectedDb);

            $model->deleteLeaseRecord($this->ip);
            $deletedLeaseIp = $this->ip2string($this->ip);

            DhcpLogger::log("", array($deletedLeaseIp));

        }
    }

    private function handleAddHostRequest()
    {

        $AddHostData = new stdClass();
        $this->modelClass->loadTable($this->selectedDb);

        $AddHostData->formName = $this->formName;
        $AddHostData->submitButton = $this->submitButton;

        $AddHostData->mac = $this->mac;
        $AddHostData->ip = $this->ip;
        $AddHostData->hostname = $this->hostname;


        if ($this->formName == "frmAddHost" && $this->submitButton == "AddHostSubmit") {
            $hostEntity = new DhcpHostEntity();
            $hostEntity->host = $this->security($this->hostname);
            $hostEntity->ip = $this->security($this->ip);
            $hostEntity->mac = $this->security($this->mac);

            $hostEntity->errors = $this->modelClass->validateHostEntity($hostEntity);
            if (!array_key_exists('mac', $hostEntity->errors)) {
                $AddHostData->mac = $this->formatMac($this->mac);
            }

            if (empty($hostEntity->errors)) {
                $hostEntity->prepareRecordForDatabase();
//                DhcpLogger::log("mac2binary", array($hostEntity->mac));
                if ($this->modelClass->insertRecord($hostEntity)) {
                    DhcpLogger::log("", array($hostEntity->mac, $hostEntity->ip, $hostEntity->host));
                } else {
                    DhcpLogger::error("insertRecord() ist fehlgeschlagen. Host konnte nicht hinzugefügt werden.");
                }
            }
        }
        $this->viewClass->addValueintoStorage('hostEntityErrors', $hostEntity->errors);
        foreach ($hostEntity->errors as $field => $error) {
            $this->viewClass->addValueintoStorage('hostEntityError_' . $field, 'is-invalid');
        }

        $this->viewClass->addValueintoStorage('AddHostData', $AddHostData);
    }

    /**
     * @return void
     * @throws Exception
     */
    private function handleEditRequest()
    {
        $EditHostData = new stdClass();
        $this->modelClass->loadTable($this->selectedDb);

        $EditHostData->formName = $this->formName;
        $EditHostData->submitButton = $this->submitButton;
        $EditHostData->host_id = $this->host_id;

        // hole 1x aktuellen datensatz um felder vorzubefüllen
        $record = $this->modelClass->getRecordById($this->host_id);

        if ($record) {
            $EditHostData->last_mac = $record->mac;
            $EditHostData->last_ip = $record->ip;
            $EditHostData->last_hostname = $record->host;

            $old_mac = $EditHostData->last_mac;
            $old_ip = $EditHostData->last_ip;
            $old_hostname = $EditHostData->last_hostname;
        }

        $EditHostData->mac = $this->mac;
        $EditHostData->ip = $this->ip;
        $EditHostData->hostname = $this->hostname;

        if ($this->formName == "frmEditHost" && $this->submitButton == "EditHostSubmit") {
            // Formular wurde gesendet
            // validation
            $hostEntity = new DhcpHostEntity();
            $hostEntity->id = $this->security($this->host_id);
            $hostEntity->host = $this->security($this->hostname);
            $hostEntity->ip = $this->security($this->ip);
            $hostEntity->mac = $this->security($this->mac);

            $EditHostData->last_mac = $this->mac;
            $EditHostData->last_ip = $this->ip;
            $EditHostData->last_hostname = $this->hostname;

            $EditHostData->errors = $this->modelClass->validateHostEntity($hostEntity);

            #var_dump($EditHostData->errors);
            if (empty($EditHostData->errors)) {
                $hostEntity->prepareRecordForDatabase();
                if ($this->modelClass->updateRecord($hostEntity)) {

                    DhcpLogger::log("edit host", array($old_ip, $hostEntity->ip, $old_mac, $hostEntity->mac, $old_hostname, $hostEntity->hostname));

                    header('Location: index.php?page=host');
                    session_write_close();
                    exit();
                } else {
                    DhcpLogger::error("updateRecord() ist fehlgeschlagen. Host konnte nicht bearbeitet werden.");
                }
            }
        }
        $this->viewClass->addValueintoStorage('editHostDataErrors', $EditHostData->errors);
        foreach ($EditHostData->errors as $field => $error) {
            $this->viewClass->addValueintoStorage('editHostDataError_' . $field, 'is-invalid');
        }
        $this->viewClass->addValueintoStorage('EditHostData', $EditHostData);
    }

    /**
     * @return void
     * @throws Exception
     */
    private function handleDataTableRequest()
    {

        $connectinfo = $this->settings->getConnectionInfo($this->selectedDb);
        if (is_null($connectinfo)) {
            throw new Exception("Config-Eintrag fuer DB Server " . $this->selectedDb . " nicht gefunden.");
        }

        // SQL server connection information
        $sqlDetails = array(
            'user' => $connectinfo['user'],
            'pass' => $connectinfo['pass'],
            'db' => $connectinfo['schema'],
            'host' => $connectinfo['host']
        , 'charset' => 'utf8' // Depending on your PHP and MySQL config, you may need this
        );
        $this->viewClass->addValueintoStorage('sqlDetails', $sqlDetails);
        // DB table to use
        $this->viewClass->addValueintoStorage('table', "view_hosts_vs_lease");
        // Table's primary key
        $this->viewClass->addValueintoStorage('primaryKey', "ipv4");

        // Optionaler Link zur Inventarsuche (z.B. GLPI), konfigurierbar ueber INVENTORY_SEARCH_URL
        $inventoryUrl = getenv('INVENTORY_SEARCH_URL') ?: '';
        $inventoryLink = function ($term) use ($inventoryUrl) {
            if ($inventoryUrl === '') {
                return '';
            }
            return '  <a class="icon-link" href="' . htmlspecialchars($inventoryUrl . urlencode($term)) . '" target="_blank"><i class="bi bi-search"></i></a>  ';
        };

        // Array of database columns which should be read and sent back to DataTables.
        // The `db` parameter represents the column name in the database, while the `dt`
        // parameter represents the DataTables column identifier. In this case simple
        // indexes
        $columns = array(

            array('db' => 'ipv4', 'dt' => 0, 'field' => 'ipv4',
                'formatter' => function ($d, $row) {}
            ),
            array('db' => 'host_id', 'dt' => 1, 'field' => 'host_id',
                'formatter' => function ($d, $row) {
                    if ($d) {
                        return '<a href="?page=host&action=delete&id=' . $d . '">Löschen</a>'
                            . ' | <a href="?page=host&action=edit&id=' . $d . '">Bearbeiten</a>';
                    } else {
                        $jsfunc = sprintf("setInputs('%s','%s','%s');", strtoupper(implode(':', str_split(bin2hex($row[2]), 2))), $row[3], $row[4]);
                        return '<a href="#" onclick="' . $jsfunc . '"> Host Anlegen</a>';
                    }
                }
            ),

            array('db' => 'mac', 'dt' => 2, 'field' => 'mac',
                'formatter' => function ($d, $row) use ($inventoryLink) {
                $macAdresse = strtoupper(implode(':', str_split(bin2hex($d), 2)));
                    return $inventoryLink($macAdresse) . $macAdresse;
                }

            ),
            array('db' => 'ipv4_string', 'dt' => 3, 'field' => 'ipv4_string',
                'formatter' => function ($d, $row) use ($inventoryLink) {
                    return $inventoryLink($d) . $d;
                }
            ),
            array('db' => 'hostname', 'dt' => 4, 'field' => 'hostname',
                'formatter' => function ($d, $row) use ($inventoryLink) {
                    if ($d) {
                        return '<nobr>' . $inventoryLink($d) . $d . "</nobr>";
                    } else {
                        return '';
                    }
                }
            ),
            array('db' => 'expire', 'dt' => 5, 'field' => 'expire',
                'formatter' => function ($d, $row) {
                    if ($d) {
                        return $d . '       ' . '<a href="?page=host&action=deleteLease&ip=' . ip2long($row[3]) . '">Lease Löschen</a>';
                    } else {
                        return '<span>Kein Lease vorhanden</span>';
                    }
                }
            )

        );

        $this->viewClass->addValueintoStorage('columns', $columns);
    }


    /**
     * @return void
     */
    public function finalSteps()
    {
        if ($this->action == 'getHostData') {
            $this->viewClass->getSSPData();
        }
        if ($this->action == 'searchInServers') {
            $this->viewClass->showSearchInServersResults();
        }
//        if ($this->action == 'filterServers') {
//            $this->viewClass->showFilterInServerResults();
//        }


        parent::finalSteps();
    }

}