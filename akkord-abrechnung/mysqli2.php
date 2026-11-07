<?php

//class mysqli2 extends mysqli
//{
//    function __construct(?string $hostname = null, ?string $username = null, ?string $password = null, ?string $database = null, ?int $port = null, ?string $socket = null)
//    {
//        // test only !!!!
//
////        $props = array ($hostname, $username, $password, $database, $port, $socket);
////        echo json_encode($props);
//        #logtofile(json_encode($props));
//        return parent::__construct($hostname, $username, $password, $database, $port, $socket);
//    }
//
//}


class mysqli2 extends mysqli
{
    public function __construct(
        ?string $hostname = null,
        ?string $username = null,
        ?string $password = null,
        ?string $database = null,
        ?int    $port = null,
        ?string $socket = null
    )
    {
//        echo $hostname . $username . $password . $database . $port . $socket;
        parent::__construct($hostname, $username, $password, $database, $port, $socket);

        if ($this->connect_errno) {
            throw new Exception(sprintf(
                "MySQL connect failed (%d): %s [host=%s, user=%s, db=%s]",
                $this->connect_errno,
                $this->connect_error,
                (string)$hostname,
                (string)$username,
                (string)$database
            ));
        }

        if (!$this->set_charset('utf8mb4')) {
            throw new Exception("Failed to set charset: " . $this->error);
        }
    }
}
