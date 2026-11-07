<?php
require_once "DhcpEntity.php";

/**
 * @deprecated
 */
class DhcpLeaseEntity extends DhcpEntity
{

    public $lease_id;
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
     * @var string
     */
    public $hostname;

    public $expiredRaw; #name von $expired in tabelle


    public $ip;
    public $mac;
    public $host;
    public $expired;
    public $id;

    /**
     *
     */
    public function __construct()
    {
        $this->prepareLeaseRecordForWebsite();
        parent::__construct();
    }

    /**
     * @return void
     */
    private function prepareLeaseRecordForWebsite()
    {
        $this->ip = $this->ip2string($this->ipv4_address);
        $this->mac = $this->binary2mac($this->dhcp_identifier);
        $this->host = $this->hostname;
        $this->id = $this->lease_id;
        $this->expired = $this->expiredRaw;
    }

    /**
     * @return void
     */
    public function prepareLeaseRecordForDatabase()
    {
        $this->ipv4_address = $this->string2ip($this->ip);
        $this->dhcp_identifier = $this->mac2binary($this->mac);
        $this->hostname = $this->host;
        $this->lease_id = $this->id;
        $this->expiredRaw = $this->expired;

    }


}