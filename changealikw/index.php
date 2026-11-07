<?php

if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['time'] = time();

date_default_timezone_set('Europe/Berlin');

const LifKwFinder_FAKE_LOGIN = 0;

require_once "mysqli2.php";
require_once "LifKwFinder_Base.php";
require_once "LifKwFinder_Logger.php";
require_once "LifKwFinder_Controller.php";

try {

    $lifKwFinder = new LifKwFinder_Controller();

    // lädt Controller abhängig von $page (ist page leer -> "start" oder erster besuch -> "login")
    $lifKwFinder = LifKwFinder_Base::loadClass($lifKwFinder->getControllerClassName());

    // ab Hier ist $lifKwFinder der vererbte Controller

    $lifKwFinder->init();
    $lifKwFinder->analyzeRequest();
    $lifKwFinder->handleRequest();
    $lifKwFinder->finalSteps();

} catch (Exception $ex) {

#    echo $ex->getTraceAsString();
    LifKwFinder_Logger::error($ex->getMessage(), $ex->getTraceAsString());

//    LifKwFinder_Logger::log($e->getMessage());
//    LifKwFinder_Logger::log($e->getTraceAsString());#
//    LifKwFinder_Logger::error($e->getMessage());
//    LifKwFinder_Logger::error($e->getTraceAsString());
}

