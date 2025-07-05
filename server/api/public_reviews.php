<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

require "../config/db.php";
require "../utils/response.php";

// Public reviews endpoint
// Accepts JSON body with either `user_id` or `guest_name`+`guest_email`, plus `restaurant_id` and `rating`.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['error'=>'Method not allowed'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data) sendJSON(['error'=>'Invalid JSON'], 400);

$restaurant_id = isset($data['restaurant_id']) ? (int)$data['restaurant_id'] : null;
$rating = isset($data['rating']) ? (int)$data['rating'] : null;
$comment = isset($data['comment']) ? trim($data['comment']) : '';

if (!$restaurant_id || $rating === null) {
    sendJSON(['error'=>'restaurant_id and rating are required'], 400);
}

$user_id = isset($data['user_id']) ? (int)$data['user_id'] : null;

if (!$user_id) {
    $guest_email = isset($data['guest_email']) ? trim($data['guest_email']) : null;
    $guest_name = isset($data['guest_name']) ? trim($data['guest_name']) : 'Guest';
    if (!$guest_email) {
        sendJSON(['error'=>'Either user_id or guest_email is required'], 400);
    }

    // check if user exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param('s', $guest_email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $row = $res->fetch_assoc()) {
        $user_id = (int)$row['id'];
    } else {
        // create guest user (no password)
        $role = 'guest';
        $pw = null;
        $stmt2 = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
        $stmt2->bind_param('ssss', $guest_name, $guest_email, $pw, $role);
        if ($stmt2->execute()) {
            $user_id = $stmt2->insert_id;
        } else {
            sendJSON(['error'=>'Failed to create guest user'], 500);
        }
    }
}

$stmt = $conn->prepare("INSERT INTO reviews (user_id, restaurant_id, rating, comment) VALUES (?,?,?,?)");
$stmt->bind_param('iiis', $user_id, $restaurant_id, $rating, $comment);
if ($stmt->execute()) {
    sendJSON(['message'=>'Review added','id'=>$stmt->insert_id]);
} else {
    sendJSON(['error'=>'Failed to add review'], 500);
}

?>
