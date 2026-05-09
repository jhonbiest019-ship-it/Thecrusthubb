<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    die("Unauthorized access");
}
require_once 'config.php';

if (!isset($_GET['id'])) {
    die("Order ID missing");
}

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    die("Order not found");
}

$items = json_decode($order['items'], true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Order #<?php echo $order['id']; ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            background: #f0f0f0;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
        }
        .receipt {
            background: #fff;
            width: 80mm;
            padding: 15px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        .header h2 { margin: 0; font-size: 20px; text-transform: uppercase; }
        .header p { margin: 5px 0; font-size: 12px; }
        .info {
            font-size: 12px;
            margin-bottom: 10px;
            border-bottom: 2px dashed #333;
            padding-bottom: 10px;
        }
        .info p { margin: 3px 0; }
        .items table {
            width: 100%;
            font-size: 12px;
            border-collapse: collapse;
        }
        .items th { text-align: left; border-bottom: 1px solid #333; padding-bottom: 5px; }
        .items td { padding: 5px 0; vertical-align: top; }
        .total {
            margin-top: 10px;
            border-top: 2px dashed #333;
            padding-top: 10px;
            text-align: right;
            font-size: 16px;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            border-top: 2px dashed #333;
            padding-top: 10px;
        }
        @media print {
            body { background: #fff; padding: 0; display: block; }
            .receipt { box-shadow: none; width: 100%; padding: 0; }
        }
    </style>
</head>
<body onload="window.print(); setTimeout(() => window.close(), 1000);">
    <div class="receipt">
        <div class="header">
            <h2>The Crust Hub</h2>
            <p>Order #<?php echo $order['id']; ?></p>
            <p><?php echo date('d M Y h:i A', strtotime($order['created_at'])); ?></p>
        </div>
        <div class="info">
            <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
            <p><strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
            <p><strong>Delivery Time:</strong> <?php echo htmlspecialchars($order['delivery_time']); ?></p>
        </div>
        <div class="items">
            <table>
                <tr>
                    <th>Item</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Price</th>
                </tr>
                <?php if($items): foreach($items as $i): ?>
                <tr>
                    <td><?php echo htmlspecialchars($i['title']); ?></td>
                    <td style="text-align: center;"><?php echo $i['qty']; ?></td>
                    <td style="text-align: right;"><?php echo number_format($i['qty'] * $i['price'], 0); ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </table>
        </div>
        <div class="total">
            TOTAL: PKR <?php echo number_format($order['total_amount'], 2); ?>
        </div>
        <div class="footer">
            Thank you for your order!
        </div>
    </div>
</body>
</html>
