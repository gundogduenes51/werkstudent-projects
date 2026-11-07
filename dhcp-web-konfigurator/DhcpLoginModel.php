<?php
require_once "DhcpModel.php";

class DhcpLoginModel extends DhcpModel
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

        $db = new mysqli($connection['host'], $connection['user'], $connection['pass'], $connection['schema']);
        if (!$db->connect_errno) {
            $sql = "SELECT pw_us, COUNT(*), IF(COUNT(*)=1,1,0) AS ok FROM wws.pw JOIN wws.env ON FIND_IN_SET(pw_us, env_value) WHERE env_key LIKE 'WebPermDhcp' AND pw_exdt > NOW() AND pw_pw = PASSWORD('%s') AND pw_us = '%s';";
            $res = $db->query(sprintf($sql, $db->real_escape_string($password), $db->real_escape_string($username)));
            $row = $res->fetch_assoc();
            return (bool)$row['ok'];
        } else {

            return array("global" => "Database error");
        }
    }


}