<?php

// Die Klassen setzen Eigenschaften dynamisch (z.B. Formularwerte, fetch_object);
// ab PHP 8.2 ist dafuer dieses Attribut noetig. Es wird an alle Unterklassen vererbt.
#[\AllowDynamicProperties]
class LifKwFinder_Base
{

    public function __construct()
    {

    }

    /**
     * include php-class-file by Name
     * @param string $className
     * @param array $constructor_args
     * @return mixed
     * @throws Exception
     * @todo: check if $constructor_args is needed
     */
    static function loadClass($className, $constructor_args = array())
    {

        if (file_exists($className . ".php")) {
            require_once $className . ".php";
            return new $className();
        } else {
            throw new Exception("File not found: " . $className . ".php");
        }
    }

    /**
     * get the current Server-URL
     * @return string
     */
    function getUrl()
    {
        return $_SERVER['REQUEST_SCHEME'] . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . '/index.php';
    }


    /**
     * clean special chars off a string
     * @param string $text
     * @return string
     */
    function security($text)
    {
        $text = trim($text);
        $text = stripslashes($text);
        return htmlspecialchars($text);
    }

    /**
     * Validate the LIFN input (5 digits, 90000-90999).
     * @param string $lifn
     * @return bool
     */
    public function isValidLifn($lifn)
    {
        // 1. Check if it's numeric and exactly 5 characters long
        if (!preg_match('/^\d{5}$/', $lifn)) {
            return false;
        }

        // 2. Check if it's within the valid range
        $lifn_int = (int)$lifn;
        if ($lifn_int < 90000 || $lifn_int > 90999) {
            return false;
        }

        return true;
    }

    /**
     * Validate the KW input (1-2 digits OR specific two-letter codes).
     * This is used for 'kw_text' in the first form and 'kw_text_neu' in the second.
     * @param string $kw
     * @return bool
     */
    public function isValidKw($kw)
    {
        // Define the allowed two-letter codes
        $allowedCodes = ['AA', 'DL', 'ES', 'GH', 'LB', 'QM', 'XX'];

        // Trim input to handle possible whitespace
        $kw = trim($kw);

        // Check if it's a number (1 or 2 digits)
        if (preg_match('/^\d{1,2}$/', $kw)) {
            return true;
        }

        // Check if it's one of the allowed two-letter codes
        if (in_array(strtoupper($kw), $allowedCodes)) {
            return true;
        }

        // If it fails both checks, it is invalid
        return false;
    }
}