<?php
$conn = new mysqli("localhost", "root", "", "restaurant_service");
if ($conn->connect_error) {
    die("Connection failed");
}
?>
