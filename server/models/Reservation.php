<?php
class Reservation {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function book($user,$restaurant,$date) {
        $stmt = $this->conn->prepare(
            "INSERT INTO reservations(user_id,restaurant_id,reservation_date)
             VALUES (?,?,?)"
        );
        return $stmt->execute([$user,$restaurant,$date]);
    }
}
