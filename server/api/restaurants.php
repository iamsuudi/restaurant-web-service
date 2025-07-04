<?php
require "../config/db.php";
require "../utils/response.php";
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // if id is provided, return single restaurant
    if (isset($_GET['id'])) {
        $id = (int) $_GET['id'];
        $stmt = $conn->prepare("SELECT * FROM restaurants WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = null;
        // support environments with/without get_result
        if (method_exists($stmt, 'get_result')) {
            $res = $stmt->get_result()->fetch_assoc();
        } else {
            $stmt->bind_result($rid, $name, $location, $description);
            if ($stmt->fetch()) $res = ['id'=>$rid,'name'=>$name,'location'=>$location,'description'=>$description];
        }
        sendJSON($res ?: []);
        exit;
    }

    // otherwise support search by q or return all
    $q = $_GET['q'] ?? '';
    if ($q !== '') {
        $stmt = $conn->prepare("SELECT * FROM restaurants WHERE name LIKE ? OR location LIKE ?");
        $like = "%$q%";
        $stmt->bind_param('ss', $like, $like);
        $stmt->execute();
        if (method_exists($stmt, 'get_result')) sendJSON($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
        else {
            $stmt->bind_result($id,$name,$location,$description);
            $out = [];
            while ($stmt->fetch()) $out[]=['id'=>$id,'name'=>$name,'location'=>$location,'description'=>$description];
            sendJSON($out);
        }
        exit;
    }

    $result = $conn->query("SELECT * FROM restaurants");
    sendJSON($result->fetch_all(MYSQLI_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $conn->prepare(
        "INSERT INTO restaurants(name,location,description) VALUES (?,?,?)"
    );
    $stmt->bind_param("sss", $data['name'], $data['location'], $data['description']);
    $stmt->execute();

    sendJSON(["message" => "Restaurant added"]);
    exit;
}

?>
