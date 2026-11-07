<?php

class AbrLogger
{

    /*
     * informations:
     * logged in user
     * current server
     * session id
     * action
     * on error: sql-string <- muss übergeben werden?!
     */

    public static $recursion = 0;

    //logger("msg in log", "Filename", "extra info");
    public static function log($logMsg, $extraMsg = array())
    {
        self::writeToLog('info', $logMsg, $extraMsg);
    }
    /**
     * @param $logType
     * @param $logMsg
     * @param $extraMsg
     * @return bool
     */
    private static function writeToLog($logType, $logMsg, $extraMsg = array())
    {
        global $akkord;

        if (self::$recursion++ > 10) {
            echo "recursion limit reached. " . $logType . ':' . $logMsg;
            self::$recursion--;
            return false;
        }

        $timestamp = date('Y-m-d H:i:s');
        $action = isset($akkord) ? $akkord->getAction() : '';
        if (array_key_exists('username', $_SERVER)) {
            $user = $_SESSION['username'];
        } else {
            $user = 'n/a';
        }

        $server = isset($akkord) ? $akkord->getSelectedDb() : '';
        $sessionid = session_id();

        if (is_array($extraMsg)) {
            $extra = implode(";", $extraMsg);
        } else {
            $extra = $extraMsg;
        }
        $log = sprintf("%s %s:%s;%s;%s;PHPSESS_%s;%s;%s", $timestamp, $logType, $action, $user, $server, $sessionid, $logMsg, $extra) . PHP_EOL;
        try {
            $logFile = self::getLogFileName();
            if ($logFile) {
                file_put_contents($logFile, $log, FILE_APPEND);
            }
        } catch (Exception $e) {
            // dont throw new Exception here. Reasion: Risc of recursion
            echo "error while trying to write to " . self::getLogFileName();
            echo $e->getMessage();
        } finally {
            self::$recursion--;
        }
        return true;
    }

    /**
     * get Filename of current Logfile, file will be created if not exist
     * @return false|string
     */
    private static function getLogFileName()
    {

        // log directory
        $logDir = AbrSettings::getInstance()->getSettings('logDir');

        if (strstr($logDir, '/var/www/html')) {
            self::toScreen('Warnung: LogDir ist nicht geschützt /var/www/html. An einen anderen Ort verschieben.');
        }

        $filename = "akkord_user_activity";

        //  log file name
        $logFile = $logDir . $filename . "." . date("Y-m") . '.log';
        try {
            if (!file_exists($logFile)) {
                $log = "New log file created on " . date("Y-m-d") . PHP_EOL;

                if (!is_writable($logDir)) {
                    echo $logDir . " is not writable." . PHP_EOL;
                    return false;
                } else {
                    file_put_contents($logFile, $log, FILE_APPEND);
                }
            }
        } catch (Exception $e) {
            // dont throw new Exception here. Reasion: Risc of recursion
            echo "error while trying to write to " . $logFile;
            echo $e->getMessage();
            return false;
        }

        return $logFile;
    }

    /**
     * @param $message
     * @return void
     */
    private static function toScreen($message)
    {
        echo '<div class="alert alert-success" role="alert">' . $message . '</div>';
    }

    public static function info($logMsg, $extraMsg = array())
    {
        self::writeToLog('info', $logMsg, $extraMsg);
    }

    public static function debug($logMsg, $extraMsg = array())
    {
        if (AbrSettings::getInstance()->getSettings('debugLog')) {
            self::writeToLog('debug', $logMsg, $extraMsg);
        }
    }

    public static function error($logMsg, $extraMsg = array(), $toScreen = true)
    {
        self::writeToLog('error', $logMsg, $extraMsg);
        if ($toScreen) {
            self::toScreen($logMsg);
        }

    }

    /**
     * @param $logDir
     * @return void
     * @deprecated unused
     * @todo: write shell script and run by cron for delete-check
     */
    public static function delete_log($logDir)
    {
        // Delete log files older than 2 months
        $files = glob($logDir . '*.log');
        foreach ($files as $file) {
            // Extract the date from the file name
            preg_match('/(\d{1,2})\.(\d{1,2})\.(\d{4})/', $file, $matches);
            if (!empty($matches)) {
                $fileDate = DateTime::createFromFormat('j.n.Y', $matches[0]);
                $currentDateObj = new DateTime();
                $interval = $currentDateObj->diff($fileDate);
                if ($interval->m >= 2 || $interval->y >= 1) {
                    // If the file is older than 2 months or in a different year, delete it
                    unlink($file);
                }
            }
        }
    }
}