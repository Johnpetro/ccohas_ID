<?php
if(!defined('DB_SERVER')){
    require_once(__DIR__ . "/../initialize.php");
}

class DBConnection{
    private $host = DB_SERVER;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    private $database = DB_NAME;
    
    public $conn;
    
    public function __construct(){
        if (!isset($this->conn)) {
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
            
            if ($this->conn->connect_error) {
                echo 'Cannot connect to database server: ' . $this->conn->connect_error;
                exit;
            }            
        }    
    }
    
    /**
     * Execute query on the unified database
     */
    public function query($query){
        return $this->conn->query($query);
    }
    
    /**
     * Get connection for external use
     */
    public function getConnection(){
        return $this->conn;
    }
    
    /**
     * Escape string for security
     */
    public function escape($string){
        return $this->conn->real_escape_string($string);
    }
    
    /**
     * Get last insert ID
     */
    public function getLastInsertId(){
        return $this->conn->insert_id;
    }
    
    /**
     * Get affected rows
     */
    public function getAffectedRows(){
        return $this->conn->affected_rows;
    }
    
    public function __destruct(){
        if($this->conn){
            $this->conn->close();
        }
    }
}
?>
