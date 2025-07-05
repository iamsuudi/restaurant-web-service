<?php
// Allow browser integrations (CORS)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-API-KEY");

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

require __DIR__ . "/../utils/response.php";

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(["message" => "Method not allowed"], 405);
}

// External taxi API endpoint
$external_base = 'https://taxi-system.infinityfreeapp.com/api/services.php';

// Forward any incoming query params (except none) to upstream
$query = '';
if (!empty($_SERVER['QUERY_STRING'])) {
    $query = '?' . $_SERVER['QUERY_STRING'];
}

$url = $external_base . $query;

// Preferred authentication: header. Use partner key below.
$apiKey = 'TAXI_GROUP_SECURE_KEY_2024';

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

// Prepare a lightweight fallback list so the frontend can render something
$fallback = [
    [
        "id" => 1,
        "name" => "Standard Sedan",
        "description" => "Comfortable ride for up to 4 passengers",
        "base_price" => "5.00",
        "price_per_km" => "2.00"
    ],
    [
        "id" => 2,
        "name" => "Premium SUV",
        "description" => "Spacious ride for up to 6 passengers",
        "base_price" => "10.00",
        "price_per_km" => "3.50"
    ]
];

if ($resp === false || $err) {
    // Upstream failed — return fallback so UI can show taxis
    sendJSON($fallback, 200);
}

$decoded = json_decode($resp, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    // Upstream returned non-JSON (likely an HTML error page) — return fallback
    sendJSON($fallback, 200);
}

http_response_code($code >= 100 ? $code : 200);
sendJSON($decoded, $code >= 100 ? $code : 200);

?>
