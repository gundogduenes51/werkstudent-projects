<?php
#require_once ("methods.php");
require_once("AbrSettings.php");
require_once ("AbrDatabase.php");

class AbrController extends AbrBase
{

    /**
     * @var AbrSettings
     */
    protected $settings;

    /**
     * @var string
     */
    protected $action;
    protected $action2;
    protected $step = 1;

    /**
     * @var string
     */
    protected $page = "";

    /**
     * @var bool
     */
    protected $isLoggedIn = false;

    protected $uploadsDir = '/var/www/uploads/';

    protected $fileUploaded = false;

    /**
     * @var string
     */
    protected $selectedDb;


    /**
     * @var AbrView
     */
    protected $viewClass;

    /**
     * @var string
     */
    protected $viewClassName;

    /** @var AbrModel */
    protected $modelClass;

    /**
     * @var mixed|string|null
     */
    protected $debug = true;

    protected $isAjax;


    public function __construct()
    {
        parent::__construct();

        $this->settings = AbrSettings::getInstance(); // TODO: delete settings or transform it into default settings


        $this->isLoggedIn = $this->getSessionValue("login") == 1;

        if (defined('AKKORD_FAKE_LOGIN') && AKKORD_FAKE_LOGIN == 1) {
            $this->isLoggedIn = true;
        }

        $this->page = $this->getRequestValue("page", "login");

        if ($this->page == "logout") {
            if (session_status() == PHP_SESSION_ACTIVE) {
                $username = $_SESSION['username'] ?? 'unknown';
                AbrLogger::log("Logout");
                $_SESSION = array();
            }
            header("Location: index.php", true, 302);
            session_write_close();
            exit;
        }

        if (!$this->isLoggedIn) {
            if (session_status() == PHP_SESSION_ACTIVE) {
                $_SESSION = array();
            }
            if ($this->getRequestValue('action') == 'login') {
                $this->page = "login";
            } else {
                if ($this->page != "login") {
                    header("Location: index.php?page=login", true, 302);
                    session_write_close();
                    exit();
                }
            }
        }



        $this->debug = $this->getRequestValue('debug', 0);
        $this->isAjax = $this->getRequestValue('ajax', 0);

        $getvalue = $this->getGetValue('page', 'page');
        $postvalue = $this->getPostValue('page', 'page');

        if ($getvalue !== 'page' && $postvalue !== 'page' && $getvalue !== $postvalue) {

            #http_redirect(); <- $post
        }



        $files = array_diff(scandir($this->uploadsDir), array('.', '..'));


        $this->viewClassName = $this->getViewClassName();
        $this->viewClass = self::loadClass($this->viewClassName); #new BASE_PROJECTHostView();

        $this->viewClass->isAjax = $this->isAjax;
        $this->viewClass->debug = $this->debug;

        //Übernehme Model-Objekt aus View BASE_PROJECTHostModel
        //Hinweis: wir erzeugen keine neue Instanz des Models, sondern übernehmen das Objekt, dass uns die View schon erzeugt hat.
        $this->modelClass = $this->viewClass->modelClass;




    }


    /**
     * @return void
     * @throws Exception
     */
    // called by index.php
    /**
     * retrieve a value from $_SESSION
     * @param $name
     * @param $default
     * @return mixed|null
     */
    protected function getSessionValue($name, $default = null)
    {
        return $_SESSION[$name] ?? $default;
    }

    /**
     * retrieve a value from $_SESSION, $_POST or $_GET
     * @param $name
     * @param $default
     * @param $scope
     * @return mixed|string|null
     */
    public function getRequestValue($name, $default = null, $scope = null)
    {
        switch ($scope) {
            case "session":
            {
                return $this->getSessionValue($name, $default);
            }
            case "post":
            {
                return $this->getPostValue($name, $default);
            }
            case "get":
            {
                return $this->getGetValue($name, $default);
            }
            default:
            {
                $request = array_merge($_GET, $_POST);
                return $request[$name] ?? $default;
            }
        }
    }

    /**
     * retrieve a value from $_POST
     * @param $name
     * @param $default
     * @return mixed|string|null
     */
    protected function getPostValue($name, $default = null)
    {
        if (isset($_POST[$name])) {
            return $this->security($_POST[$name]);
        } else {
            return $default;
        }
    }

    /**
     * retrieve a value from $_GET
     * @param $name
     * @param $default
     * @return mixed|null
     */
    protected function getGetValue($name, $default = null)
    {
        return $_GET[$name] ?? $default;
    }


    public function init()
    {
        $this->viewClassName = $this->getViewClassName();
        $this->viewClass = self::loadClass($this->viewClassName); #new BASE_PROJECTHostView();

        $this->viewClass->isAjax = $this->isAjax;
        $this->viewClass->debug = $this->debug;

        //Übernehme Model-Objekt aus View BASE_PROJECTHostModel
        //Hinweis: wir erzeugen keine neue Instanz des Models, sondern übernehmen das Objekt, dass uns die View schon erzeugt hat.
        $this->modelClass = $this->viewClass->modelClass;

        if ($this->debug) {
            echo "page:" . $this->page . PHP_EOL;
        }
        $this->step = $this->modelClass->getStepNr();
        $this->viewClass->addValueintoStorage("step", $this->step);
        $_SESSION['step'] = $this->step;
    }

    /**
     * @return string
     */
    protected function getViewClassName()
    {
        return "Abr" . ucfirst($this->page) . "View";
    }

    /**
     * @return void
     */
    public function analyzeRequest()
    {
        $this->action = $this->getRequestValue('action');
        $this->action2 = $this->getRequestValue('action2');
        $this->step = $this->modelClass->getStepNr();
        $this->filePath = $this->viewClass->getStorageValue('filePath');
        $this->krankArray = $this->viewClass->getStorageValue('krankArray');

        if ($this->step == 0){
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            if ($this->modelClass->checkFileUpload() === 1){
                $this->modelClass->updateColumnValue('step_nr',1);
            }
        }

        if ($this->step == 1) {
            if ($this->action == "showInputsKrank") {
                $this->formName = $this->getRequestValue('formName');
                $this->submitButton = $this->getRequestValue('submitButton');
                $this->checkbox = $this->getRequestValue('checkbox');
                //KRANK INPUTS
                $this->krankDatumAnfang = $this->getRequestValue('krankDatumAnfang');
                $this->krankDatumEnde = $this->getRequestValue('krankDatumEnde');
                $this->krankKuerzel = $this->getRequestValue('krankKuerzel');
            }
        }
        if ($this->action == "skipKrank") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }
        if ($this->action == "skipInputsExcel") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }
        if ($this->action == "showInputsExcel"){
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
            $this->checkbox = $this->getRequestValue('checkbox');

            //excel inputs
            $this->excelKuerzel = $this->getRequestValue('excelKuerzel');
            $this->excelLSN = $this->getRequestValue('excelLSN');
        }
        if ($this->action == "deleteFile") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }

        if ($this->step == 2){
            if ($this->action2 == "step2") {
                $this->formName = $this->getRequestValue('formName');
                $this->submitButton = $this->getRequestValue('submitButton');
            }
        }
        if ($this->action == "step3") {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }
        if ($this->action == "step4" || $this->step == 4) {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }
        if ($this->action == "step5" || $this->step == 5) {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }
        if ($this->action == "step6" || $this->step == 6) {
            $this->formName = $this->getRequestValue('formName');
            $this->submitButton = $this->getRequestValue('submitButton');
        }

    }

    /**
     * @return void
     */
    public function handleRequest()
    {

        if ($this->debug) {
            echo "handle ... <br />";
        }
        $this->viewClass->addValueintoStorage('action', $this->action);
        $this->viewClass->addValueintoStorage('action2', $this->action2);

        if ($this->step == 0) {
            unset($_SESSION['offen']);
            if ($this->action == "confirmStep0") {
                if ($this->formName == "frmStep0" && $this->submitButton == "Step0Submit") {
                    $this->handleFileUpload();
                }
            }
            if ($this->action == "step1") {
//                echo $this->modelClass->getFilePath();
                $this->processFileUpload($this->modelClass->getFilePath());
                if ($this->modelClass->checkFileUpload() == 1) {
                    $this->modelClass->bashWorkflowStep1(basename($this->modelClass->getFilePath()));
                }
            }
        }

        if ($this->step == 1) {
            if ($this->action == "showInputsKrank") {
                $this->handleShowInputsKrankRequest();
            }
            if ($this->action == "executeInputsKrank") {
                //                var_dump($this->modelClass->getKrankInputs());;
                $this->modelClass->processKrankInputs($this->modelClass->getKrankInputs());
            }
            if ($this->action == "skipKrank") {
                $this->modelClass->updateColumnValue('bash_krank', -1);
                $this->action2 = 'step2';

            }
        }

        if ($this->action == "deleteFile") {
            $this->handleDeleteFileRequest();
        }

        if ($this->action2 == "step2" && $this->modelClass->checkFileUpload() == 1) {
                $this->handleStep2();
        }

        if ($this->action == "rerunStep6/7"){
            $this->modelClass->bashWorkflowStep6(true,false);
            $this->modelClass->bashWorkflowStep7(true, false);
        }

        if ($this->action == "step3") {
            $this->handleStep3();
        }

        if ($this->step == 3) {
            if ($this->action == "showInputsExcel") {
                $this->handleShowInputsExcelRequest();
            }
            if ($this->action == "executeInputsExcel") {
                $this->modelClass->processExcelInputs($this->modelClass->getExcelInputs());
            }
            if ($this->action == "skipInputsExcel") {
                $this->modelClass->updateColumnValue('bash_excel', -1);

            }
        }

        if ($this->step == 4) {
            if ($this->action == "confirmStep4") {
                if ($this->formName == "frmStep4" && $this->submitButton == "Step4Submit") {
                    $this->handleFileUpload();
                }
            }
            if ($this->action == "step5") {
                $this->processFileUpload($this->modelClass->getFilePathLast());
            }
//            var_dump($_FILES);
        }

        if ($this->action == "step5") {
//            var_dump(basename($this->modelClass->getFilePathLast()));
            $this->modelClass->bashWorkflowStep1(basename($this->modelClass->getFilePathLast()));
            $this->modelClass->bashWorkflowStep8();
        }


    }

    public function handleFileUpload()
    {
        // Define the uploads directory
        $uploadsDir = '/var/www/uploads/';
//        if ([ENVIRONMENT] == 'TEST'){
//            $uploadsDir = '/var/tmp/uploads/';
//        }

        // Ensure the uploads directory exists
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0777, true); // Create the directory if it doesn't exist
        }

        $uploadedFile = null;
        $inputField = null;

        if (isset($_FILES['formFile']) && $_FILES['formFile']['error'] == 0) {
            $uploadedFile = $_FILES['formFile'];
            $inputField = 'formFile';
        } elseif (isset($_FILES['formFile2']) && $_FILES['formFile2']['error'] == 0) {
            $uploadedFile = $_FILES['formFile2'];
            $inputField = 'formFile2';
        }

        if ($uploadedFile !== null) {

            $fileExtension = pathinfo($uploadedFile['name'], PATHINFO_EXTENSION);
            if (strtolower($fileExtension) !== 'asc') {
                $message = 'The uploaded file is not an .asc file!';
                $this->viewClass->addValueintoStorage('message', $message);

//                echo '<div class="alert alert-danger" role="alert">Nur .asc Dateien sind erlaubt!!!</div>';
                $_SESSION['fileUploaded'] = false;
                $this->modelClass->updateColumnValue('file_upload', 0);
                return;
            }

            $fileTmpName = $uploadedFile['tmp_name'];
            $fileName = $uploadedFile['name'];

            // Delete old files
            $existingFiles = glob($uploadsDir . "*");
            $threshold = time() - (7 * 24 * 60 * 60); // 7 days old
            foreach ($existingFiles as $existingFile) {
                if (is_file($existingFile) && filemtime($existingFile) < $threshold) {
                    unlink($existingFile);
                }
            }

            // Generate a unique name for the new file to avoid overwriting existing files
            $newFileName = uniqid() . '-' . $fileName;
            $newFilePath = $uploadsDir . $newFileName;
            if ($this->step == 1 || $inputField === 'formFile') {
                $this->modelClass->updateColumnValue('file_path', $newFilePath);
            } elseif ($this->step == 5 || $inputField === 'formFile2') {
                $this->modelClass->updateColumnValue('file_upload_last', $newFilePath);
            }

            // Move the file to the uploads folder
            if (move_uploaded_file($fileTmpName, $newFilePath) !== false) {
                // File uploaded successfully; the actual processing will happen elsewhere
                echo "File uploaded successfully.";
            } else {
                echo "No file uploaded or an error occurred.";
            }
        } else {
            echo "No file uploaded or an error occurred.";
        }
    }

    public function processFileUpload($filePath)
    {
        if (empty($filePath)) {
            echo "Invalid file path.";
            $_SESSION['fileUploaded'] = false;
            $this->modelClass->updateColumnValue('file_upload',0);
            return;
        }
        // Check if the file has a .asc extension
        $fileExtension = pathinfo($filePath, PATHINFO_EXTENSION);

        if (strtolower($fileExtension) !== 'asc') {
            $message = 'The uploaded file is not an .asc file!';
            $this->viewClass->addValueintoStorage('message', $message);

            echo '<div class="alert alert-danger" role="alert">Nur .asc Dateien sind erlaubt!!!</div>';


            $_SESSION['fileUploaded'] = false;
            $this->modelClass->updateColumnValue('file_upload', 0);
            return;
        }

        if($this->modelClass->getColumnValue('file_upload') == 0){
            if ($this->viewClass->modelClass->bashWorkflowFileUpload($filePath)) {
                echo "File uploaded and processed successfully.";
                SshHelper::disconnect();

                $_SESSION['fileUploaded'] = true;
                $this->modelClass->updateColumnValue('file_upload',1);
                $this->modelClass->updateColumnValue('status','offen');
            } else {
                $_SESSION['fileUploaded'] = false;
                $this->modelClass->updateColumnValue('file_upload',0);
                echo "Error processing the file.";
            }
        }else{
            echo "File already uploaded.";
        }
    }

    public function handleStep2()
    {
        $this->modelClass->bashWorkflowStep2();
        $this->modelClass->bashWorkflowStep3();
        $this->modelClass->bashWorkflowStep4();
        $this->modelClass->bashWorkflowStep5();



    }
    public function handleStep3()
    {
        return true;
    }

    public function handleStep4()
    {
//        $this->modelClass->bashWorkflowStep6();
//        $this->modelClass->bashWorkflowStep7();
    }


    public function handleShowInputsKrankRequest()
    {
        if ($this->formName == "frmAkkord"){

                // KRANK INPUTS ARRAY
                $krankArray = [];
                if (isset($this->checkbox)){
                    foreach ($this->krankDatumAnfang as $key => $datumAnfang) {
                        $datumEnde = $this->krankDatumEnde[$key];
                        $datumAnfang = $this->validateAndNormalizeDateKrank($this->security($datumAnfang));
                        $datumEnde = $this->validateAndNormalizeDateKrank($this->security($datumEnde));
                        $this->krankKuerzel[$key] =$this->validateKuerzel($this->security($this->krankKuerzel[$key]));
                        $krankArray[] = [$datumAnfang, $datumEnde, $this->krankKuerzel[$key]];

                    }
                }
            if (!empty($krankArray)) {
                $this->viewClass->addValueintoStorage("krankArray", $krankArray);
                $this->modelClass->saveKrankInputsInMysql($krankArray);
                $this->modelClass->previewKrankInputs($krankArray);
            }
        }
    }

    public function handleShowInputsExcelRequest(){
        if ($this->formName == "frmStep3"){

            // EXCEL INPUTS ARRAY
            $excelArray = [];
            if (isset($this->excelKuerzel) && isset($this->excelLSN)) {
                foreach ($this->excelKuerzel as $key => $kuerzel) {
                    $kuerzel = $this->validateKuerzel($this->security($kuerzel));
                    $lsn     = $this->validateExcelLSN($this->security($this->excelLSN[$key]));
                    $excelArray[] = [$kuerzel, $lsn];
                }
            }
            if (!empty($excelArray)) {
                $this->viewClass->addValueintoStorage("excelArray", $excelArray);
                $this->modelClass->saveExcelInputsInMysql($excelArray);
                $this->modelClass->previewExcelInputs($excelArray);
            }

        }
    }

    public function handleDeleteFileRequest()
    {
        $files = array_diff(scandir($this->uploadsDir), array('.', '..'));

        if (!empty($files)) {
                // get first file
                $fileToDelete = $this->uploadsDir . '/' . reset($files);

                // lösche datei
                if (unlink($fileToDelete)) {
                    echo "File deleted successfully.";
                    $this->modelClass->resetStepNr();
                    $this->modelClass->updateColumnValue('file_upload',0);
                    $this->modelClass->resetBashSteps();
                    $this->modelClass->clearUploads();
                    $this->modelClass->resetKrankTable();
                    $this->modelClass->resetExcelTable();
                    $this->step = 1;
                    $this->fileUploaded = false;
                    $_SESSION['fileUploaded'] = false;
                    $_SESSION['step'] = 1;
                } else {
                    echo "Error deleting the file.";
                }
            } else {
                echo "No files found to delete.";
                $this->modelClass->resetStepNr();
                $this->modelClass->updateColumnValue('file_upload',0);
                $this->modelClass->updateColumnValue('file_path',"");
                $this->modelClass->resetBashSteps();
            }

    }

    /**
     * @return void
     */
    public function finalSteps()
    {
        if ($this->debug) {
            echo "final ... <br />";
        }

        if ($this->step == 0 && isset($this->submitButton) && $this->submitButton == "step0Done" && $this->modelClass->checkFileUpload() == 1 && $this->action == 'step1') {
            $this->modelClass->stepUp(); //step 0 -> step 1
        }
        if ($this->step == 1 && (
                ($this->action == "executeInputsKrank" && $this->modelClass->getColumnValue('bash_step_1') == 1)
                || ($this->action == "skipKrank")
            )) {
            $this->modelClass->stepUp(); //step 1 -> step 2
        }

        if ($this->step == 2 && isset($this->submitButton) && $this->submitButton == "step2Done" && $this->modelClass->getColumnValue('bash_step_6') == 1) {
            $this->modelClass->stepUp(); //step 2 -> step 3
        }
        if ($this->step == 3 &&
                ($this->action2 == "step4" && ($this->modelClass->getColumnValue('bash_excel') == 1 || $this->modelClass->getColumnValue('bash_excel') == -1 )) || $this->action == "skipInputsExcel") {
            $this->modelClass->updateColumnValue('file_upload',0);
            $this->modelClass->stepUp(); //step 3 -> step 4
            unset($_POST["action2"]) ;
        }

        if ($this->step == 4 && isset($this->submitButton) && $this->submitButton == "step4Done") {
            $this->modelClass->stepUp(); //step 4 -> step 5
        }
        if ($this->step == 5 && isset($this->submitButton) && $this->submitButton == "step5Done" && $this->modelClass->checkFileUpload() == 1 && $this->action == 'step6') {
            $this->modelClass->updateColumnValue('status','abgeschlossen');
            $this->modelClass->stepUp(); //step 5 -> step 6
        }
        if ($this->step == 6 && isset($this->submitButton) && $this->submitButton == "step6Done" && $this->modelClass->getColumnValue('bash_step_8') == 1 && $this->modelClass->getColumnValue('bash_step_1') == 2) {
            $this->modelClass->createStepLog();
            $this->modelClass->stepUp(); //step 6 -> step 1

        }
        $_SESSION['step'] = $this->modelClass->getStepNr();;

//        print_r($_SESSION);
//        echo "''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''<br>" ;
//        print_r($_POST);
//        echo "''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''''<br>";
        $this->viewClass->showHtml();

    }

    /**
     * @return string
     */
    public function getControllerClassName()
    {
        return "Abr" . ucfirst($this->page) . "Controller";
    }

    /**
     * @return string
     */
    public function getSelectedDb()
    {
        return $this->selectedDb;
    }

    /**
     * @return string
     */
    public function getAction()
    {
        return $this->action;
    }
}