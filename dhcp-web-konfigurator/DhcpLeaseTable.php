<?php
require_once "DhcpDatabase.php";
require_once "DhcpTable.php";
require_once "DhcpLeaseEntity.php";


/**
 * @deprecated
 */
class DhcpLeaseTable extends DhcpTable
{
    protected $_mapping = array(
        'lease_id' => 'int',
        'ipv4_address' => 'int',
        'dhcp_identifier' => 'string',
        'hostname' => 'string',
        'expiredRaw' => 'string'
    );


    protected $_tablename = 'lease4'; #????

    protected $_entityClassName = 'DhcpLeaseEntity';

    protected $_identifier_column = 'lease_id';

    /**
     * @param $servername
     * @throws Exception
     */
    public function __construct($servername)
    {
        $this->db = new DhcpDatabase($servername);
        parent::__construct();
    }

    /**
     * @param $ip
     * @return void
     * @throws Exception
     */
    public function deleteLeaseRecordByIp($ip)
    {
        $sql = "DELETE FROM lease4 WHERE address = '$ip';";
        $this->db->query($sql);
    }

}

