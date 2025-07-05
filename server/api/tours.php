<?php
// Allow browser integrations (CORS)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

require __DIR__ . "/../utils/../utils/response.php";

// POST: create a booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ensure we have DB access
    require __DIR__ . "/../config/db.php";

    $data = json_decode(file_get_contents('php://input'), true);
    if (!$data || !isset($data['tour_id'])) {
        sendJSON(["message" => "Invalid input"], 400);
    }

    $tour_id = intval($data['tour_id']);
    $user_id = isset($data['user_id']) ? intval($data['user_id']) : null;
    $guest_email = isset($data['email']) ? $data['email'] : null;
    $guest_name = isset($data['name']) ? $data['name'] : null;

    if (!$user_id && !$guest_email) {
        sendJSON(["message" => "Provide user_id or guest email"], 400);
    }

    // Create bookings table if it doesn't exist
    $createSql = "CREATE TABLE IF NOT EXISTS tour_bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        tour_id INT NOT NULL,
        user_id INT DEFAULT NULL,
        guest_name VARCHAR(255) DEFAULT NULL,
        guest_email VARCHAR(255) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'confirmed',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($createSql);

    $stmt = $conn->prepare(
        "INSERT INTO tour_bookings (tour_id, user_id, guest_name, guest_email, status) VALUES (?, ?, ?, ?, ?)"
    );
    $status = 'confirmed';
    // Bind parameters (user_id may be null)
    $stmt->bind_param('iisss', $tour_id, $user_id, $guest_name, $guest_email, $status);

    if ($stmt->execute()) {
        $inserted_id = $conn->insert_id;
        $responseData = [
            'tour_id' => $tour_id,
            'status' => $status
        ];
        if ($user_id) $responseData['user_id'] = $user_id;
        if ($guest_email) $responseData['guest_email'] = $guest_email;

        sendJSON(["message" => "Booking Created", "data" => $responseData], 201);
    } else {
        sendJSON(["message" => "Failed to create booking"], 500);
    }

    exit();
}

// Otherwise handle GET: proxy to external tours API

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(["message" => "Method not allowed"], 405);
}

// External tours API base
$external_base = 'https://tour-management-web.onrender.com/api/v1/tours.php';

// Allowed query params: id, guide_id, q
$allowed = ['id', 'guide_id', 'q'];
$qs = [];
foreach ($allowed as $k) {
    if (isset($_GET[$k]) && $_GET[$k] !== '') {
        $qs[$k] = $_GET[$k];
    }
}

$url = $external_base;
if (!empty($qs)) {
    $url .= '?' . http_build_query($qs);
}

// Outgoing API key — default demo key. For partners, request per-partner keys.
$apiKey = 'demo-api-key';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'X-API-KEY: ' . $apiKey
]);

$resp = curl_exec($ch);
$err = curl_error($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($resp === false || $err) {
    sendJSON(["message" => "Failed to fetch tours", "error" => $err], 502);
}

$decoded = json_decode($resp, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    // Return raw response if not JSON
    header('Content-Type: text/plain');
    echo $resp;
    exit();
}

// Forward status code from upstream if available (fall back to 200)
http_response_code($code >= 100 ? $code : 200);
sendJSON($decoded, $code >= 100 ? $code : 200);

?>
