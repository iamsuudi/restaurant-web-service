<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

// Simulated tour data
$data = [
    ["id"=>1, "name"=>"Lalibela Churches Tour", "location"=>"Lalibela", "price"=>120],
    ["id"=>2, "name"=>"Simien Mountains Trek", "location"=>"Gondar", "price"=>200],
    ["id"=>3, "name"=>"Omo Valley Cultural Tour", "location"=>"Omo Valley", "price"=>180]
];

echo json_encode($data);
