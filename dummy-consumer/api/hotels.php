<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// Simulated hotel data
$data = [
    ["id"=>1, "name"=>"Blue Nile Hotel", "location"=>"Addis Ababa", "rating"=>4.5],
    ["id"=>2, "name"=>"Harmony Hotel", "location"=>"Bahir Dar", "rating"=>4.2],
    ["id"=>3, "name"=>"Sunrise Hotel", "location"=>"Gondar", "rating"=>4.0]
];

echo json_encode($data);
