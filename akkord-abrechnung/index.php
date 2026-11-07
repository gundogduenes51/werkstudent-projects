<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['time'] = time();


date_default_timezone_set('Europe/Berlin');

logtofile('pageload session: ' . json_encode($_SESSION));
logtofile('pageload post: ' . json_encode($_POST));

const AKKORD_FAKE_LOGIN = 0;

require_once "mysqli2.php";
require_once "AbrBase.php";
require_once "AbrLogger.php";
require_once "AbrController.php";

try {

    $akkord = new AbrController();

    // lädt Controller abhängig von $page (ist page leer -> "start" oder erster besuch -> "login")
    $akkord = AbrBase::loadClass($akkord->getControllerClassName());

    // ab Hier ist $akkord der vererbte Controller

    $akkord->init();
    $akkord->analyzeRequest();
    $akkord->handleRequest();
    $akkord->finalSteps();

} catch (Exception $ex) {



#    echo $ex->getTraceAsString();
    AbrLogger::error($ex->getMessage(), $ex->getTraceAsString());

//    Abr_Logger::log($e->getMessage());
//    Abr_Logger::log($e->getTraceAsString());#
//    Abr_Logger::error($e->getMessage());
//    Abr_Logger::error($e->getTraceAsString());
}

logtofile('pageend session: ' . json_encode($_SESSION));
logtofile('pageend post: ' . json_encode($_POST));



function logtofile($msg) {
    // Debug-Log ausserhalb des Webroots; Passwoerter werden nie geschrieben
    $msg = preg_replace('/"inputPassword":"[^"]*"/', '"inputPassword":"***"', $msg);
    $ts = date('Y-m-d H:i:s');
    $text = $ts . ' ' . $msg . "\n";
    $logDir = getenv('LOG_DIR') ?: '/var/www/log';
    if (is_dir($logDir) && is_writable($logDir)) {
        file_put_contents(rtrim($logDir, '/') . '/akkord_debug.log', $text, FILE_APPEND);
    }
}