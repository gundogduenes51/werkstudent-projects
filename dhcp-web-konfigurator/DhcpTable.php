<?php


class DhcpTable extends DhcpBase
{

    public $records; # to store the records retrieved from the database

    protected $_mapping;
    protected $_tablename; #to store the name of the database table

    protected $_entityClassName; #to store the name of the entity class that corresponds to this table

    protected $_identifier_column; #to store the name of the identifier column in the table

    protected $db; #intended to hold the database connection object

    /**
     * @return array
     */
    public function getRecords()
    { #To retrieve records from the table and store them in the records property
        $fields = $this->getFieldNamesAsString();
        $sql = "SELECT %s FROM %s;";  // order by?  limit?
        $sql = sprintf($sql, $fields, $this->_tablename);
        $this->db->query($sql);
        $this->records = $this->db->fetchRecords($this->_entityClassName);
        return $this->records;
    }

    /**
     * @param bool $excludeIdentifierColumn
     * @return string
     */
    protected function getFieldNamesAsString($excludeIdentifierColumn = false)
    {
        $fieldnames = array_keys($this->_mapping);

        if ($excludeIdentifierColumn) { #true, removes the identifier column from the array
            $identifierIndex = array_search($this->_identifier_column, $fieldnames);
            unset($fieldnames[$identifierIndex]);
        }

        return implode(',', $fieldnames);

    }

    /**
     * @param $id
     * @return mixed
     */
    public function getRecordById($id)
    { #To retrieve a record by its identifier
        $fields = $this->getFieldNamesAsString();
        $sql = "SELECT %s FROM %s WHERE %s = '%s'";
        $sql = sprintf($sql, $fields, $this->_tablename, $this->_identifier_column, $id);
        $this->db->query($sql);
        $this->records = $this->db->fetchRecords($this->_entityClassName);
        return $this->records;
    }

    /**
     * @param $ids
     * @return void
     */
    public function deleteRecords($ids)
    {
        #$sql = '';
        foreach ($ids as $id) {
            $sql = $this->deleteRecordByIdSql($id);
            $this->db->query($sql);
        }
        #return $this->db->query($sql);
    }

    /**
     * @param $id
     * @return string
     */
    public function deleteRecordByIdSql($id)
    { #To delete a record by its identifier
        $sql = "DELETE FROM %s WHERE %s = '%s';";
        $sql = sprintf($sql, $this->_tablename, $this->_identifier_column, $id);
        return $sql; #$this->db->query($sql);
    }

    /**
     * @param $data DhcpEntity
     * @return string containing the SQL insert query.
     * $data: An object of type DhcpEntity containing the data to insert
     */
    public function buildInsertSql(DhcpEntity $data)
    { #To build an SQL query for inserting a record

        // isnert into t (f1, f2, f3, f4) values(v1, v2, v3, v4)

        // obj->f1 = v1
        // obj->f2 = v2
        // obj->f3 = v3
        // ..


        $sql = "INSERT INTO " . $this->_tablename . " (%s) VALUES (%s);";
        $fieldNames = $this->getFieldNamesAsString(true);


        $values = array();

        foreach ($this->_mapping as $column => $datatype) {
            if ($column != $this->_identifier_column) {
                $value = $data->$column;
                if (is_null($value)) {
                    $value = 'NULL';
                }

                switch ($datatype) {
                    case "int":
                    {
                        $values[] = $value;
                        break;
                    }
                    case "binary":
                    {
                        $values[] = sprintf("X'%s'", bin2hex($value));
                        break;
                    }

                    default:
                    { // string, date, usw
                        if ($value == 'NULL') {
                            $values[] = $value;
                        } else {
                            $values[] = "'" . $value . "'";
                        }
                        break;
                    }
                }
            }
        }

        $valuesString = implode(",", $values);

        $sql = sprintf($sql, $fieldNames, $valuesString);

        return $sql;
    }

    /**
     * @param $type
     * @param $value
     * @return int|string
     */
    public function formatValue($type, $value)
    { # to correctly format the value based on its type
        if ($type === 'int') {
            return (int)$value;
        } else { // string
            return "'" . $this->db->mysqli()->real_escape_string($value) . "'"; #preventing SQL injection
        }
    }

    /**
     * @param $mac
     * @return mixed
     */
    public function validate_mac($mac)
    {
        return filter_var($mac, FILTER_VALIDATE_MAC);
    }

    /**
     * @param $ip
     * @return mixed
     */
    public function validate_ip($ip)
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
    }

    /**
     * @param $ip
     * @param $ranges
     * @return bool
     */
    public function validate_ip_range($ip, $ranges, DhcpHostEntity $entity)
    {
        $is_in_range = false;
        if (empty($ranges)) {
            return true;
        }
        foreach ($ranges as $id => $range) {
            if ($this->ip_in_range($ip, $range)) {
                $is_in_range = true;
                $entity->dhcp4_subnet_id = $id;
            }
        }
        return $is_in_range;
    }


    /**
     * @param $host
     * @return false|int
     */
    public function validate_hostname($host)
    {
        // erlaube nur
        // a-z
        // A-Z
        // 0-9
        // .-_
        return preg_match('/[^a-z_\-\.0-9]/i', $host);
    }


}