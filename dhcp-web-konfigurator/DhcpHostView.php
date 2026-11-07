<?php

require_once "DhcpView.php";

class DhcpHostView extends DhcpView
{


    /** @var DhcpHostModel */
    public $modelClass;

    protected $hostHtmlTable;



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
        parent::showHtml();

        if (!$this->isAjax) {
            echo '<div class="content-wrapper">';

            if ($this->getStorageValue('action') == 'edit') {
                include("templates/edithost.tpl");
            } elseif ($this->getStorageValue('action') == 'delete') {
                include("templates/confirmDeleteHost.tpl");
            } else {
                include("templates/addnewhost.tpl");
            }

            // @todo: check /div ... breaks html?

            echo '</div>';
            $this->renderDataTable();
            echo '</div>';

//            if($this->getStorageValue('action') == 'readLog') {
//            echo '<textarea id="logBox" name="logBox" rows="30" cols="50">';
//            $this->showNewestLogFile();
//            echo '</textarea>';
//            echo '<p><label for="logBox">' . $this->getStorageValue('newestLogFile') . '</label></p>';
//            }
            $this->getTemplate("templates/pageFooter.tpl");
        }
    }


    public function renderDataTable()
    {
        $this->getTemplate("templates/datatable.tpl");
    }

    /**
     * @return void
     */
    public function getSSPData()
    {
        require('SSPJoin.class.php');

        $joinQuery = "FROM view_hosts_vs_lease";
        $search = $_GET['search']['value'];
        $ntoa_ip = "INET_NTOA(ipv4)";
        $extraCondition = "";
        if (!empty($search)) {
            $extraCondition = "(1=1) OR";
            $extraCondition .= " 
            (
                HEX(mac) LIKE '%" . str_replace(array(',', '.', ':', ' ', '-'), '', trim($search)) . "%'
                OR ". $ntoa_ip . "LIKE '%" . $search . "%'
                OR hostname LIKE '%" . $search . "%'
            )";

            #bei searchValue 8218 wird eine Zeile gezeigt obwohl es 8218 in INET_NTOA(ipv4) nicht enthält sondern in ipv4 also '174358218'


        }

        $simple = SSPJoin::simple($_GET,
            $this->getStorageValue('sqlDetails'),
            $this->getStorageValue('table'),
            $this->getStorageValue('primaryKey'),
            $this->getStorageValue('columns'),
            $joinQuery,
            $extraCondition
        );

        $json = json_encode($simple);
        if ($json !== false) {
            echo $json;
        } else {
            echo '{"draw":0,"recordsTotal":0,"recordsFiltered":0,"data":[]}';
        }
    }

    /**
     * @param $data
     * @param $htmltablename
     * @return void
     */
    public function prepareHtmlTable($data, $htmltablename = "host")
    {
        $form_url = ''; // todo <- wegmachen

        $tablehtml = '<h2>Hosts Table</h2>
        <div class="table-responsive">
            <form method="POST" name="frmHostTable" action="' . $form_url . '">
                <button type="submit" name="delete_selected" class="btn btn-danger justify-content-start">Delete Selected</button>
                <input type="hidden" name="action" value="delete"> (paging?)
                <table class="table table-striped">
                    <thead class="thead-dark">
                        <tr>
                            <th><i class="bi bi-pencil-fill"></i> Edit</th>
                            <th><i class="bi bi-trash"></i> Delete</th>
                            <th><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-h-circle-fill" viewBox="0 0 16 16">
                                          <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-5-3.998H9.67v3.322H6.33V4.002H5V12h1.33V8.455h3.34V12H11z"/>
                                        </svg> Host ID</th>
                            <th>IPv4 Address</th>
                            <th>DHCP Identifier</th>
                            <th><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-database" viewBox="0 0 16 16">
                                          <path d="M4.318 2.687C5.234 2.271 6.536 2 8 2s2.766.27 3.682.687C12.644 3.125 13 3.627 13 4c0 .374-.356.875-1.318 1.313C10.766 5.729 9.464 6 8 6s-2.766-.27-3.682-.687C3.356 4.875 3 4.373 3 4c0-.374.356-.875 1.318-1.313M13 5.698V7c0 .374-.356.875-1.318 1.313C10.766 8.729 9.464 9 8 9s-2.766-.27-3.682-.687C3.356 7.875 3 7.373 3 7V5.698c.271.202.58.378.904.525C4.978 6.711 6.427 7 8 7s3.022-.289 4.096-.777A5 5 0 0 0 13 5.698M14 4c0-1.007-.875-1.755-1.904-2.223C11.022 1.289 9.573 1 8 1s-3.022.289-4.096.777C2.875 2.245 2 2.993 2 4v9c0 1.007.875 1.755 1.904 2.223C4.978 15.71 6.427 16 8 16s3.022-.289 4.096-.777C13.125 14.755 14 14.007 14 13zm-1 4.698V10c0 .374-.356.875-1.318 1.313C10.766 11.729 9.464 12 8 12s-2.766-.27-3.682-.687C3.356 10.875 3 10.373 3 10V8.698c.271.202.58.378.904.525C4.978 9.71 6.427 10 8 10s3.022-.289 4.096-.777A5 5 0 0 0 13 8.698m0 3V13c0 .374-.356.875-1.318 1.313C10.766 14.729 9.464 15 8 15s-2.766-.27-3.682-.687C3.356 13.875 3 13.373 3 13v-1.302c.271.202.58.378.904.525C4.978 12.71 6.427 13 8 13s3.022-.289 4.096-.777c.324-.147.633-.323.904-.525"/>
                                       </svg> Server</th>
                            <th><i class="bi bi-person-fill"></i> Hostname</th>
                        </tr>
                    </thead>
                    <tbody>';


        $schnippsel = "<tr class='%s'><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>";


        $obj = $this->getStorageValue('EditHostData', false);
        foreach ($data as $record) {
            $edit_link = "<a href='" . $form_url . "?page=host&action=edit&id=" . $record->id . "'>Edit</a>";
            $delete_box = "<input type='checkbox' name='delete_row[]' value='" . $record->id . "'>";
            $css = ($obj && $record->id == $obj->host_id) ? 'highlight' : '';

            $tablehtml .= sprintf($schnippsel, $css, $edit_link, $delete_box, $record->id, $record->ip, $record->mac, $this->getStorageValue("selectedDb"), $record->host);
        }

        $tablehtml .= '</tbody>
                </table>
            </form>
        </div>';
        $this->hostHtmlTable = $tablehtml;

    }

    public function showSearchInServersResults() {

        $results = $this->getStorageValue("SearchInServersResults");
        $settings = DhcpSettings::getInstance();

        if (is_array($results)) {
            $str = "<div class='container-fluid' id='searchInServersResults' >";
            $str .= "<div class='row'>";
            foreach ($results as $server => $value) {
                $str .= "<div class='col-6 col-md-4 col-lg-2'>";
                $str .= "<a href='?page=host&selectedDb=" . $settings->getTitleKey($server) . "&searchValue=" . $this->getStorageValue("SearchValue") . "' style='color: blue;   text-decoration:none;'>" . $server . ":</a> ";
                $str .= "<a style='color: black; font-weight: bold ; font-size: 17px'>" . $value . "</a>";
                $str .= "</div>";
            }
            $str .= "</div>";
            $str .= "</div>";
            echo $str;
        }
    }

//    public function showFilterInServerResults()
//    {
//
//        $results = $this->getStorageValue("FilterInServersResults");
//        foreach ($results as $result){
//
//            var_dump($result);
//        }
////        echo "showFilterInServerResults";
//    }
}











