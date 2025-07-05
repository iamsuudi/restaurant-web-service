<?php
require "../config/db.php";
require "../utils/response.php";

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $restaurant_id = isset($_GET['restaurant_id']) ? (int) $_GET['restaurant_id'] : null;
    if (!$restaurant_id) {
        sendJSON([]);
        exit;
    }

    $stmt = $conn->prepare("SELECT r.id, r.rating, r.comment, r.user_id, u.name AS user_name FROM reviews r LEFT JOIN users u ON u.id = r.user_id WHERE r.restaurant_id = ? ORDER BY r.id DESC");
    $stmt->bind_param('i', $restaurant_id);
    $stmt->execute();
    if (method_exists($stmt, 'get_result')) {
        sendJSON($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    } else {
        $stmt->bind_result($id, $rating, $comment, $user_id, $user_name);
        $out = [];
        while ($stmt->fetch()) $out[] = ['id'=>$id,'rating'=>$rating,'comment'=>$comment,'user_id'=>$user_id,'user_name'=>$user_name];
        sendJSON($out);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['user_id'],$data['restaurant_id'],$data['rating'])) {
        http_response_code(400);
        sendJSON(['error'=>'Missing required fields']);
        exit;
    }

    $rating = (int)$data['rating'];
    $comment = $data['comment'] ?? '';
    $user_id = (int)$data['user_id'];
    $restaurant_id = (int)$data['restaurant_id'];

    $stmt = $conn->prepare("INSERT INTO reviews(user_id, restaurant_id, rating, comment) VALUES (?,?,?,?)");
    $stmt->bind_param('iiis', $user_id, $restaurant_id, $rating, $comment);
    $stmt->execute();

    sendJSON(['message'=>'Review added','id'=>$stmt->insert_id]);
    exit;
}

?>
