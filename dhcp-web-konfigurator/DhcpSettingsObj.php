<?php

// Die Klassen setzen Eigenschaften dynamisch (z.B. Formularwerte, fetch_object);
// ab PHP 8.2 ist dafuer dieses Attribut noetig. Es wird an alle Unterklassen vererbt.
#[\AllowDynamicProperties]
class DhcpSettingsObj
{

    public $connections = array();
    public $connTitles = array();
    public $serverCore = array();
    public $logDir;
    public $defaultDhcpHost;
    public $defaultPage;
    public $debugLog;
}