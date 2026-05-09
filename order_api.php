<?php
header('Content-Type: application/json');
require_once 'config.php';

$data = json_decode(file_get_contents("php://input"), true);
if ($data) {
    $stmt = $conn->prepare("INSERT INTO orders (customer_name, phone, address, delivery_time, items, total_amount) VALUES (?, ?, ?, ?, ?, ?)");
    $items_json = json_encode($data['items']);
    $stmt->bind_param("sssssd", $data['customerName'], $data['phone'], $data['address'], $data['delivery'], $items_json, $data['total']);
    
    if ($stmt->execute()) {
        echo json_encode(["status" => "success", "order_id" => $conn->insert_id]);
    } else {
        echo json_encode(["status" => "error", "message" => $conn->error]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "No data provided"]);
}
?>
