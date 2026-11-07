<?php

// Die Klassen setzen Eigenschaften dynamisch (z.B. Formularwerte, fetch_object);
// ab PHP 8.2 ist dafuer dieses Attribut noetig. Es wird an alle Unterklassen vererbt.
#[\AllowDynamicProperties]
class AbrBase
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



    function getUploadedFileName(int $step, $uploadsDir = '/var/www/uploads/')
    {
//        if ([ENVIRONMENT] == 'TEST'){
//            $uploadsDir = '/var/tmp/uploads/';
//        }
        $uploadsDir = rtrim($uploadsDir, '/') . '/';

        if (!is_dir($uploadsDir)) {
            return null;
        }

        $files = array_diff(scandir($uploadsDir), ['.', '..']);

        usort($files, function ($a, $b) use ($uploadsDir) {
            return filemtime($uploadsDir . $b) <=> filemtime($uploadsDir . $a);
        });

        if ($step === 1) {
            return count($files) > 0 ? basename($files[0]) : null;
        }
        // Other steps: return the latest file only if at least 2 .asc files exist
        if (count($files) >= 2) {
            return basename($files[0]);
        }

        return null; // No new file → trigger danger alert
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

    function validateAndNormalizeDateKrank($mydate) {
        // Normalize the date format
        $normalizedDate = str_replace(['.', '/', ' '], '-', $mydate);

        // Define the regex pattern for a valid date in YYYY-MM-DD format
        $pattern = '/^\d{4}-\d{2}-\d{2}$/'; // YYYY-MM-DD regex

        // Check if the date matches the pattern
        if (preg_match($pattern, $normalizedDate)) {
            list($year, $month, $day) = explode('-', $normalizedDate);

            // Check if the date is valid (correct day, month, and year)
            if (checkdate($month, $day, $year)) {

                // Get the current date and calculate the previous month range
                $currentDate = new DateTime();
                $currentMonth = $currentDate->format('m');
                $currentYear = $currentDate->format('Y');

                // First day of the previous month
                $firstDayPreviousMonth = new DateTime("first day of last month");
                $lastDayPreviousMonth = new DateTime("last day of last month");

                // Check if the given date is within the range of the previous month
                $inputDate = new DateTime($normalizedDate);

                if ($inputDate >= $firstDayPreviousMonth && $inputDate <= $lastDayPreviousMonth) {
                    return $normalizedDate;
                } else {
                    return "<strong>Datum muss im vorherigen Monat liegen.</strong>"; // Date must be in the previous month
                }
            }
        }

        return "<strong>Falsche Datum-Eingabe</strong>"; // Invalid date format
    }

    function validateKuerzel($kuerzel) {
        if (preg_match('/^[a-z]{3}$/', $kuerzel)) {
            return $kuerzel;
        }
        return "<strong>Falsche Kuerzel-Eingabe</strong>";
    }

    function validateExcelLSN($excelLSN) {
        if (preg_match('/^\d{9}$/', $excelLSN)) {
            return $excelLSN;
        }
        return "<strong>Falsche LSN-Eingabe</strong>";
    }
}