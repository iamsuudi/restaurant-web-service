<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// Simulated taxi services
$data = [
    ["id"=>1, "name"=>"Addis City Taxi", "price_per_km"=>0.5],
    ["id"=>2, "name"=>"Rapid Taxi Service", "price_per_km"=>0.6],
    ["id"=>3, "name"=>"Safe Ride Taxi", "price_per_km"=>0.55]
];

echo json_encode($data);
