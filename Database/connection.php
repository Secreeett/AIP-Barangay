<?php
/**
 * Database Connection for AIP Barangay
 * 
 * This file handles the database connection using PDO
 * for the AIP Barangay system.
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'aip_barangay_db';
    private $username = 'root'; // Change this to your database username
    private $password = ''; // Change this to your database password
    private $conn;

    /**
     * Get database connection
     * @return PDO|null
     */
    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username,
                $this->password,
                array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8"
                )
            );
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
        }

        return $this->conn;
    }

    /**
     * Close database connection
     */
    public function closeConnection() {
        $this->conn = null;
    }
}

// Global database connection function
function getDB() {
    $database = new Database();
    return $database->getConnection();
}
// No closing PHP tag - prevents whitespace output issues