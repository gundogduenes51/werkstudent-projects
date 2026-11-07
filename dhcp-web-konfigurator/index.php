<?php

if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['time'] = time();

date_default_timezone_set('Europe/Berlin');

const DHCP_FAKE_LOGIN = 0;

require_once "DhcpBase.php";
require_once "DhcpLogger.php";
require_once "DhcpController.php";

try {

    $dhcp = new DhcpController();

    // lädt Controller abhängig von $page (ist page leer -> "start" oder erster besuch -> "login")
    /** @var DhcpHostController $dhcp */
    $dhcp = DhcpBase::loadClass($dhcp->getControllerClassName());

    // ab Hier ist $dhcp der vererbte Controller

    $dhcp->init();
    $dhcp->analyzeRequest();
    $dhcp->handleRequest();
    $dhcp->finalSteps();

} catch (Exception $ex) {

#    echo $ex->getTraceAsString();
    DhcpLogger::error($ex->getMessage(), $ex->getTraceAsString());

//    DhcpLogger::log($e->getMessage());
//    DhcpLogger::log($e->getTraceAsString());#
//    DhcpLogger::error($e->getMessage());
//    DhcpLogger::error($e->getTraceAsString());
}

