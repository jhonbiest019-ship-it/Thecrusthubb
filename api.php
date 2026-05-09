<?php
header('Content-Type: application/json');
require_once 'config.php';

$response = [
    'settings' => [],
    'products' => []
];

$settings = $conn->query("SELECT whatsapp_number, store_logo FROM settings LIMIT 1")->fetch_assoc();
if ($settings) {
    $response['settings'] = $settings;
}

$products = $conn->query("SELECT * FROM products ORDER BY id ASC");
while ($row = $products->fetch_assoc()) {
    // Cast price to number
    $row['price'] = (float)$row['price'];
    $row['id'] = (int)$row['id'];
    $response['products'][] = $row;
}

echo json_encode($response);
?>
