<?php

require_once "DhcpEntity.php";

class DhcpHostEntity extends DhcpEntity
{

    /**
     * @var int
     */
    public $host_id;

    /**
     * @var int
     */
    public $ipv4_address;

    /**
     * used as mac-address
     * @var string
     */
    public $dhcp_identifier;

    /**
     * @var int
     */
    public $dhcp_identifier_type = 0;

    public $dhcp4_subnet_id;

    /**
     * @var string
     */
    public $hostname;
    public $id;
    public $ip;
    public $mac;
    public $host;


    /**
     *
     */
    public function __construct()
    {
        parent::__construct();
        $this->prepareRecordForWebsite();
    }

    /**
     * @return void
     */
    private function prepareRecordForWebsite()
    {
        $this->ip = $this->ip2string($this->ipv4_address);
        $this->mac = $this->binary2mac($this->dhcp_identifier);
        $this->id = $this->host_id;
        $this->host = $this->hostname;
    }

    /**
     * @return void
     */
    public function prepareRecordForDatabase()
    {
        $this->ipv4_address = $this->string2ip($this->ip);
        $this->dhcp_identifier = $this->mac2binary($this->mac);
        $this->host_id = $this->id;
        $this->hostname = $this->host;
    }


}