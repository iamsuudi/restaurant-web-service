<?php
require "../config/db.php";
require "../utils/response.php";

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // read fields from JSON body
    $name = isset($data['name']) ? trim($data['name']) : null;
    $email = isset($data['email']) ? trim($data['email']) : null;
    $password_plain = isset($data['password']) ? $data['password'] : null;
    $role = isset($data['role']) ? $data['role'] : 'customer';

    if (!$email || !$password_plain) {
        sendJSON(["message" => "Email and password are required"], 400);
    }

    $password = password_hash($password_plain, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users(name,email,password,role) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $name, $email, $password, $role);
    if ($stmt->execute()) {
        sendJSON(["message" => "User registered", "success" => true]);
    } else {
        // handle duplicate email error
        if ($conn->errno === 1062) {
            sendJSON(["message" => "Email already registered"], 409);
        }
        sendJSON(["message" => "Registration failed"], 500);
    }
}
?>
