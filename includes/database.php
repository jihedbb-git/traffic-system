<?php

require_once 'config.php';

if (!class_exists('Database')) {
    class Database {
        private $host = DB_HOST;
        private $dbname = DB_NAME;
        private $username = DB_USER;
        private $password = DB_PASS;
        public $conn;

        public function getConnection() {
            $this->conn = null;
            try {
                $this->conn = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->dbname . ";charset=utf8",
                    $this->username,
                    $this->password
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch(PDOException $exception) {
                echo "خطأ في الاتصال: " . $exception->getMessage();
            }
            return $this->conn;
        }
    }
}
?>