<?php
require_once 'config.php';
$last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;
$res = $conn->query("SELECT COUNT(*) as new_orders, (SELECT COUNT(*) FROM orders) as total_orders, (SELECT MAX(id) FROM orders) as max_id FROM orders WHERE id > $last_id");
$row = $res->fetch_assoc();
echo json_encode([
    'new_orders' => (int)$row['new_orders'],
    'total_orders' => (int)$row['total_orders'],
    'max_id' => (int)$row['max_id']
]);
?>
