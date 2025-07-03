<?php
class Restaurant {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create($name,$location,$desc) {
        $stmt = $this->conn->prepare(
            "INSERT INTO restaurants(name,location,description)
             VALUES (?,?,?)"
        );
        return $stmt->execute([$name,$location,$desc]);
    }

    public function all() {
        return $this->conn
            ->query("SELECT * FROM restaurants")
            ->fetch_all(MYSQLI_ASSOC);
    }
}
