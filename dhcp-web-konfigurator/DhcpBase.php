<?php

// Die Klassen setzen Eigenschaften dynamisch (z.B. Formularwerte, fetch_object);
// ab PHP 8.2 ist dafuer dieses Attribut noetig. Es wird an alle Unterklassen vererbt.
#[\AllowDynamicProperties]
class DhcpBase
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
     * Converts an long integer address into a string in (IPv4) internet standard dotted format
     * @param $ip
     * @return false|string
     */
    function ip2string($ip)
    {
        return long2ip($ip);
    }

    /**
     * Converts a string containing an (IPv4) Internet Protocol dotted address into a long integer
     * @param string $ip
     * @return false|int
     */
    function string2ip($ip)
    {
        return ip2long($ip);
    }

    /**
     * Wandelt Binary Mac as Datenbank zu String
     * @param string $binaryMacAddress
     * @return string
     */
    function binary2mac($binaryMacAddress)
    {
        return strtoupper(implode(':', str_split(bin2hex($binaryMacAddress), 2)));
    }

    /**
     * Wandelt String Mac zu Binary für Datenbank
     * @param string $macString
     * @return string
     */
    function mac2binary($macString)
    {
        return pack('H*', trim(str_replace(array(':', '-', ' ', ',', '.'), '', $macString)));
    }

    /**
     * normalize Mac-Address-String
     * @param string $mac
     * @return string
     */
    function formatMac($mac)
    {
        $clean = str_replace(array(',', '.', ':', ' ', '-'), '', $mac);
        return strtoupper(implode(':', str_split($clean, 2)));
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
     * Check if a given ip is in a network
     * @param string $ip IP to check in IPV4 format eg. 127.0.0.1
     * @param string $range IP/CIDR netmask e.g. 127.0.0.0/24, also 127.0.0.1 is accepted and /32 assumed
     * @return boolean true if the ip is in this range / false if not.
     */
    function ip_in_range($ip, $range)
    {
        #echo "range : " . $ip .':'.$range . "\n";
        if (strpos($range, '/') == false) {
            $range .= '/32';
        }
        // $range is in IP/CIDR format eg 127.0.0.1/24
        list($range, $netmask) = explode('/', $range, 2);
        $range_decimal = ip2long($range);
        $ip_decimal = ip2long($ip);
        $wildcard_decimal = pow(2, (32 - $netmask)) - 1;
        $netmask_decimal = ~$wildcard_decimal;
        return (($ip_decimal & $netmask_decimal) == ($range_decimal & $netmask_decimal));
    }
}