<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require "../config/db.php";
require "../utils/response.php";

// ---------- POST: Create reservation ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);

    if (!isset($data['user_id'], $data['restaurant_id'], $data['date'])) {
        sendJSON(["error" => "Invalid input"], 400);
    }

    $stmt = $conn->prepare(
        "INSERT INTO reservations (user_id, restaurant_id, reservation_date)
         VALUES (?, ?, ?)"
    );
    $stmt->bind_param(
        "iis",
        $data['user_id'],
        $data['restaurant_id'],
        $data['date']
    );

    if ($stmt->execute()) {
        sendJSON(["message" => "Reservation successful"]);
    } else {
        sendJSON(["error" => "Failed to reserve"], 500);
    }
}

/* ---------- GET: Fetch reservations ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : null;

    if ($user_id) {
        $stmt = $conn->prepare(
            "SELECT 
                r.id,
                r.reservation_date,
                res.name AS restaurant_name,
                res.location
             FROM reservations r
             JOIN restaurants res ON r.restaurant_id = res.id
             WHERE r.user_id = ?
             ORDER BY r.reservation_date DESC"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        $result = $stmt->get_result();
        if ($result) {
            sendJSON($result->fetch_all(MYSQLI_ASSOC));
        }

        // Fallback (safe)
        $stmt->bind_result($id, $date, $name, $location);
        $rows = [];
        while ($stmt->fetch()) {
            $rows[] = [
                "id" => $id,
                "reservation_date" => $date,
                "restaurant_name" => $name,
                "location" => $location
            ];
        }
        sendJSON($rows);
    }

    // If no user_id → return empty array (safe)
    sendJSON([]);
}
