<?php
// Allow external domains to fetch the restaurants (CORS)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Respond to preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

require "../config/db.php";
require "../utils/response.php";

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(["message" => "Method not allowed"], 405);
}

$result = $conn->query("SELECT * FROM restaurants");
if (!$result) {
    sendJSON(["message" => "Failed to fetch restaurants"], 500);
}

sendJSON($result->fetch_all(MYSQLI_ASSOC));

?>
