<?php

class AbrView extends AbrBase
{


    // bereitstellung von Variablen für Templates
    public $storage;


    /** @var AbrModel */
    public $modelClass;

    /** @var string */
    public $modelClassName;

    public $form_url;

    public $isAjax = 0;

    public $debug;


    /**
     * @throws Exception
     */
    public function __construct()
    {
        $this->form_url = $this->getUrl();
        $this->modelClassName = str_replace("View", "Model", get_class($this));

        if (!empty($this->modelClassName)) {
            $this->modelClass = self::loadClass($this->modelClassName);
        }
        $this->storage = new stdClass();

        parent::__construct();

    }

    /**
     * @return void
     */
    public function showHtml()
    {
        if (!$this->isAjax) {
            #echo "vererbte Methode muss überschrieben werden."  . __FILE__ . ': ' .  __CLASS__ . '->' . __METHOD__ . '()';
            if ($this->modelClass->isCurrentMonthAbgeschlossen()) {
                echo '
    <style>
        body {
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #f8f8f8;
            font-family: Arial, sans-serif;
        }
        .previous-month-abgeschlossen {
            text-align: center;
            background: #ffebee;
            padding: 40px 60px;
            border: 3px solid #f44336;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .previous-month-abgeschlossen h1 {
            color: #c62828;
            font-size: 2em;
            margin: 0;
            letter-spacing: 1px;
        }
    </style>
    <div class="previous-month-abgeschlossen">
        <h1>MONAT SCHON ABGESCHLOSSEN</h1>
    </div>
    ';
                exit;
            }

            include "templates/pageHead.tpl";
            echo '<div class="content-wrapper">';
            //if ($this->getStorageValue("action") == "" || $this->getStorageValue("action") == "showInputs" ){
            if (!isset($_SESSION['offen']) || $_SESSION['offen'] != 1) {
                $this->getTemplate("templates/akkordion.tpl");
            }else {
                echo '<div id="akkordionTemplate" style="display:none;">';
                $this->getTemplate("templates/akkordion.tpl");
                echo '</div>';
            }
            //}
            /*
            if ($this->getStorageValue('action') == "showInputs"){
            $this->getTemplate("templates/confirmInputsKrank.tpl");
            }elseif ($this->getStorageValue('action') == "step0"){
                $this->getTemplate("templates/step0.tpl");
            }*/

            $this->getTemplate("templates/pageFooter.tpl");
        }

    }



    /**
     * @param $tplFile
     * @return string|void
     */
    public function getTemplate($tplFile)
    {
        if ($this->isAjax) {
            return '';
        }
        include($tplFile);

    }

    /**
     * @param $name
     * @param $value
     * @return void
     */
    public function addValueintoStorage($name, $value)
    {

        $this->storage->$name = $value;
    }

    /**
     * @param $name
     * @param $default
     * @return void
     */
    public function printStorageValue($name, $default = '')
    {
        if (isset($this->storage->$name)) {
            echo $this->storage->$name;
        } else {
            echo $default;
        }
    }

    /**
     * @return void
     */
    public function showServerAuswahl()
    {

         $connTitles = array(
        "Zentrale" => "server-hq",
        "Filiale 1" => "server-branch-1",
        "Filiale 2" => "server-branch-2",
        "Filiale 3" => "server-branch-3",
        "Lager Nord" => "server-wh-north",
        "Lager Süd" => "server-wh-south"
    );
        foreach ($connTitles as $title => $server) {
            echo "<li><a class='dropdown-item' href=" . $this->getUrl() . "?page=" . $this->getStorageValue('page') . ">$title</a></li>";
        }
    }


    /**
     * @param $name
     * @param $default
     * @return mixed|string
     */
    public function getStorageValue($name, $default = '')
    {
        return $this->storage->$name ?? $default;
    }


    function getLogFiles($logDirectory, $filePrefix) {
        $files = scandir($logDirectory);
        return array_filter($files, function($file) use ($filePrefix) {
            return str_starts_with($file, $filePrefix);
        });
    }


    function sortLogFilesByDate($logFiles, $filePrefix) {
        usort($logFiles, function($a, $b) use ($filePrefix) {

            $dateA = str_replace([$filePrefix, '.log'], '', $a); //  (YYYY-MM)
            $dateB = str_replace([$filePrefix, '.log'], '', $b);


            return strcmp($dateB, $dateA);
        });
        return $logFiles;
    }


    function getNewestLogFileName($sortedLogFiles) {
        $this->addValueintoStorage('newestLogFile', $sortedLogFiles[0]);
        return $sortedLogFiles[0] ?? null;
    }


    function readLogFileContent($filePath) {
        return is_readable($filePath) ? file_get_contents($filePath) : null;
    }

    function showNewestLogFile($logDirectory = '/var/www/log', $filePrefix = 'akkord_user_activity.') {
        if (!is_dir($logDirectory)) {
            echo "Log-Directory nicht vorhanden.";
            return;
        }

        $logFiles = $this->getLogFiles($logDirectory, $filePrefix);

        if (empty($logFiles)) {
            echo "Keine Log-Datei gefunden.";
            return;
        }

        $sortedLogFiles = $this->sortLogFilesByDate($logFiles, $filePrefix);
        $newestFile = $this->getNewestLogFileName($sortedLogFiles);

        if (!$newestFile) {
            echo "Die neuste Log-Datei kann nicht ermittelt werden.";
            return;
        }

        $filePath = $logDirectory . '/' . $newestFile;
        $fileContent = $this->readLogFileContent($filePath);

        if ($fileContent === null) {
            echo "Log-Datei konnte nicht gelesen werden.";
            return;
        }

        echo nl2br(htmlspecialchars($fileContent));
    }



}