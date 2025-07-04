<?php
require "../config/db.php";
require "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(["message" => "Method not allowed"], 405);
}

$email = isset($data['email']) ? trim($data['email']) : null;
$password = isset($data['password']) ? $data['password'] : null;

if (!$email || !$password) {
    sendJSON(["message" => "Email and password required"], 400);
}

$stmt = $conn->prepare("SELECT id,name,email,password,role FROM users WHERE email = ? LIMIT 1");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if ($user && password_verify($password, $user['password'])) {
    unset($user['password']);
    sendJSON(["success" => true, "user" => $user]);
} else {
    sendJSON(["success" => false, "message" => "Invalid credentials"], 401);
}

?>
