<?php
require_once "LifKwFinder_Model.php";

class LifKwFinder_LoginModel extends LifKwFinder_Model
{

    /**
     * @param $username
     * @param $password
     * @return array|bool|string[]
     */
    public function checkUserPass($username, $password)
    {
        $errors = array();
        if (empty(trim($username))) {
            $errors['inputLogin'] = "Username cannot be empty";
        }
        if (empty(trim($password))) {
            $errors['inputPassword'] = "Password cannot be empty";
        }


        if (!empty($errors)) {
            return $errors;
        }

        $connection = $this->settings->getLinux2Conf();

        if (ENVIRONMENT == 'TEST') {
            $db = new mysqli2($connection['host'], $connection['user'], file_get_contents($connection['pass']), $connection['schema']);
        }else{
            $db = new mysqli2($connection['host'], $connection['user'], $connection['pass'], $connection['schema']);
        }
        if ($db->connect_errno) {
            return ["global" => "Database error: ".$db->connect_error];
        }


        $schema = $connection['schema']; // e.g. wws
        $u = $db->real_escape_string($username);
        $p = $db->real_escape_string($password);

        $sql = "
      SELECT pw_us, COUNT(*) AS c, IF(COUNT(*)=1,1,0) AS ok
      FROM {$schema}.pw
      JOIN {$schema}.env ON FIND_IN_SET(pw_us, env_value)
      WHERE env_key = 'WebPermLifKw'
        AND pw_exdt > NOW()
        AND pw_pw = PASSWORD('$p')
        AND pw_us = '$u'
    ";


        $res = $db->query($sql);
        if (!$res) return ["global" => "Query error: ".$db->error];

        $row = $res->fetch_assoc();
        return (bool)($row['ok'] ?? 0);
    }


}