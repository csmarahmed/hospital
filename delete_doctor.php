<?php
header('Content-Type: application/json');
$data = json_decode(file_get_contents('php://input'), true);

if ($data && isset($data['name'])) {
    $conn = new mysqli("localhost", "root", "", "hospital");
    if ($conn->connect_error) {
        echo json_encode(["success" => false, "error" => $conn->connect_error]);
        exit();
    }

    $stmt = $conn->prepare("DELETE FROM doctors WHERE name = ?");
    $stmt->bind_param("s", $data['name']);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "error" => $stmt->error]);
    }
    $stmt->close();
    $conn->close();
}
?>
