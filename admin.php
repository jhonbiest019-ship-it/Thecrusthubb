<?php
session_start();
require_once 'config.php';

// Handle Login
if (isset($_POST['login'])) {
    $user = $_POST['username'];
    $pass = $_POST['password'];
    $stmt = $conn->prepare("SELECT admin_pass FROM settings WHERE admin_user = ?");
    $stmt->bind_param("s", $user);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()) {
        if (password_verify($pass, $row['admin_pass'])) {
            $_SESSION['admin_logged_in'] = true;
        } else {
            $error = "Invalid Password";
        }
    } else {
        $error = "Invalid Username";
    }
}

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin.php");
    exit;
}

if (!isset($_SESSION['admin_logged_in'])) {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login - The Crust Hub</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 360px; }
        h2 { margin-top: 0; color: #333; text-align: center; margin-bottom: 24px; }
        input { width: 100%; padding: 12px; margin-bottom: 16px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #d4af37; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; font-weight: bold; }
        button:hover { background: #b58a4b; }
        .error { color: red; margin-bottom: 16px; text-align: center; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Admin Login</h2>
        <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Username (default: admin)" required>
            <input type="password" name="password" placeholder="Password (default: admin123)" required>
            <button type="submit" name="login">Login</button>
        </form>
    </div>
</body>
</html>
<?php
    exit;
}

// Handle Actions
function handleImageUpload($file_array, $fallback_url) {
    if (isset($file_array) && $file_array['error'] == 0) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9.\-_]/', '', basename($file_array['name']));
        $target = 'uploads/' . $file_name;
        if (move_uploaded_file($file_array['tmp_name'], $target)) {
            return $target;
        }
    }
    return $fallback_url;
}

if (isset($_POST['add_product'])) {
    $image_val = handleImageUpload($_FILES['image_file'], $_POST['image_url']);
    $stmt = $conn->prepare("INSERT INTO products (title, category, description, price, image) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $_POST['title'], $_POST['category'], $_POST['description'], $_POST['price'], $image_val);
    $stmt->execute();
    header("Location: admin.php");
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete']);
    $stmt->execute();
    header("Location: admin.php");
    exit;
}

if (isset($_POST['update_product'])) {
    $image_val = handleImageUpload($_FILES['image_file'], $_POST['image_url']);
    $stmt = $conn->prepare("UPDATE products SET title = ?, category = ?, description = ?, price = ?, image = ? WHERE id = ?");
    $stmt->bind_param("sssssi", $_POST['title'], $_POST['category'], $_POST['description'], $_POST['price'], $image_val, $_POST['id']);
    $stmt->execute();
    header("Location: admin.php?msg=product_updated");
    exit;
}

if (isset($_POST['update_settings'])) {
    $logo_val = handleImageUpload($_FILES['store_logo'] ?? null, $_POST['current_logo']);
    $stmt = $conn->prepare("UPDATE settings SET whatsapp_number = ?, store_logo = ?");
    $stmt->bind_param("ss", $_POST['whatsapp_number'], $logo_val);
    $stmt->execute();
    header("Location: admin.php?msg=settings_updated");
    exit;
}

// Fetch Data
$products = $conn->query("SELECT * FROM products ORDER BY id DESC");
$orders = $conn->query("SELECT * FROM orders ORDER BY id DESC");
$settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();

$categories_res = $conn->query("SELECT DISTINCT category FROM products WHERE category != '' ORDER BY category ASC");
$categories = [];
while ($cat_row = $categories_res->fetch_assoc()) {
    $categories[] = $cat_row['category'];
}

$max_id_res = $conn->query("SELECT MAX(id) as max_id FROM orders");
$max_id_row = $max_id_res->fetch_assoc();
$last_order_id = $max_id_row['max_id'] ? $max_id_row['max_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - The Crust Hub</title>
    <style>
        body { font-family: 'Inter', 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; color: #2c3e50; }
        .header { 
            background: linear-gradient(135deg, #1a1a1a 0%, #2c3e50 100%); 
            color: #d4af37; 
            padding: 20px 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header h1 { margin: 0; font-size: 26px; font-family: 'Playfair Display', serif; letter-spacing: 1px; }
        
        /* Premium Buttons */
        .nav-btn {
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: white !important;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .nav-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            filter: brightness(1.1);
        }
        .nav-btn:active { transform: translateY(-1px); }

        .btn-contacts { background: linear-gradient(135deg, #3498db, #2980b9); }
        .btn-orders { background: linear-gradient(135deg, #2ecc71, #27ae60); position: relative; }
        .btn-logout { background: linear-gradient(135deg, #e74c3c, #c0392b); }

        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
        .card { background: white; padding: 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); margin-bottom: 30px; border: 1px solid #edf2f7; }
        .card h3 { margin-top: 0; color: #1a202c; margin-bottom: 25px; font-size: 20px; border-left: 4px solid #d4af37; padding-left: 15px; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #4a5568; font-weight: 600; font-size: 14px; }
        input, select, textarea { 
            width: 100%; padding: 12px 15px; border: 2px solid #e2e8f0; border-radius: 10px; box-sizing: border-box; 
            transition: border-color 0.2s; font-size: 15px;
        }
        input:focus, select:focus, textarea:focus { border-color: #d4af37; outline: none; box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1); }
        
        button[type="submit"] { 
            padding: 12px 25px; background: #d4af37; color: #111; border: none; border-radius: 10px; 
            cursor: pointer; font-weight: 700; transition: all 0.3s; font-size: 15px;
        }
        button[type="submit"]:hover { background: #b58a4b; transform: scale(1.02); }
        
        table { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        th { text-align: left; padding: 15px; color: #718096; font-weight: 600; text-transform: uppercase; font-size: 12px; letter-spacing: 1px; }
        td { padding: 15px; background: #fff; border-top: 1px solid #edf2f7; border-bottom: 1px solid #edf2f7; }
        td:first-child { border-left: 1px solid #edf2f7; border-radius: 10px 0 0 10px; }
        td:last-child { border-right: 1px solid #edf2f7; border-radius: 0 10px 10px 0; }
        
        .edit-btn { color: white; background: #3498db; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; margin-right: 5px; transition: 0.2s; }
        .delete-btn { color: white; background: #e74c3c; text-decoration: none; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; transition: 0.2s; }
        .edit-btn:hover, .delete-btn:hover { opacity: 0.9; transform: translateY(-1px); }

        .success-msg { background: #c6f6d5; color: #22543d; padding: 15px; border-radius: 10px; margin-bottom: 25px; font-weight: 600; border: 1px solid #9ae6b4; }
        
        @media print {
            body { background: white; }
            .header, .success-msg, a[href="admin.php"], .export-actions { display: none !important; }
            .container { margin: 0; padding: 0; max-width: 100%; }
            .card { box-shadow: none; padding: 0; margin: 0; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #000 !important; padding: 8px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>The Crust Hub - Admin</h1>
        <div style="display: flex; gap: 15px; position: relative; align-items: center;">
            <a href="admin.php?view=contacts" class="nav-btn btn-contacts">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                CONTACTS
            </a>
            <a id="ordersBtn" href="admin.php?view=orders" class="nav-btn btn-orders" style="position: relative;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                <span>ORDERS (<?php echo $orders->num_rows; ?>)</span>
                
                <div id="newOrderTooltip" style="display: none; position: absolute; top: 125%; left: 50%; transform: translateX(-50%); background: #e74c3c; color: white; padding: 6px 12px; border-radius: 6px; font-size: 11px; font-weight: 700; white-space: nowrap; box-shadow: 0 4px 15px rgba(231, 76, 60, 0.4); z-index: 100; animation: popup 0.3s ease; border: 1px solid #ff7675; text-transform: uppercase; letter-spacing: 0.5px;">
                    <span id="tooltipText">🔔 New Order</span>
                    <div style="position: absolute; top: -5px; left: 50%; transform: translateX(-50%); width: 0; height: 0; border-left: 5px solid transparent; border-right: 5px solid transparent; border-bottom: 5px solid #ff7675;"></div>
                </div>
            </a>
            <a href="admin.php?logout=1" class="nav-btn btn-logout">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                Logout
            </a>
        </div>
    </div>
    <style>@keyframes popup { 0% { opacity: 0; transform: translateY(-10px); } 100% { opacity: 1; transform: translateY(0); } }</style>

    <div class="container">
        <?php if(isset($_GET['msg'])) echo "<div class='success-msg'>Settings Updated Successfully!</div>"; ?>

        <?php if(isset($_GET['view']) && $_GET['view'] == 'contacts'): 
            $customers_res = $conn->query("SELECT customer_name, phone, address, COUNT(id) as total_orders, MAX(created_at) as last_order FROM orders GROUP BY phone ORDER BY last_order DESC");
        ?>
        <div class="card" id="contactsTableArea">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <h3 style="margin: 0;">Customer Directory</h3>
                <div style="display: flex; gap: 10px; align-items: center; flex: 1; max-width: 400px;" class="export-actions">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#718096" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" id="contactSearch" placeholder="Search customers..." style="padding: 8px 12px; font-size: 14px;" onkeyup="filterContacts()">
                </div>
                <div class="export-actions" style="display: flex; gap: 8px;">
                    <button onclick="shareWhatsApp()" style="background: #25d366; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">📱 WhatsApp</button>
                    <button onclick="downloadRealPDF()" style="background: #e74c3c; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">📄 PDF File</button>
                    <button onclick="window.print()" style="background: #34495e; color: white; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold;">🖨️ Print</button>
                    <a href="admin.php" style="text-decoration: none; color: #3498db; font-weight: bold; padding: 6px 0px; margin-left: 10px;">&larr; Back to Dashboard</a>
                </div>
            </div>
            <table style="font-size: 14px; width: 100%; border-collapse: collapse;" id="contactsTable">
                <tr>
                    <th style="border-bottom: 2px solid #ddd; padding: 10px;">Name</th>
                    <th style="border-bottom: 2px solid #ddd; padding: 10px;">Phone Number</th>
                    <th style="border-bottom: 2px solid #ddd; padding: 10px;">Address</th>
                    <th style="border-bottom: 2px solid #ddd; padding: 10px; text-align: center;">Total Orders</th>
                    <th style="border-bottom: 2px solid #ddd; padding: 10px;">Last Order</th>
                    <th class="export-actions" style="border-bottom: 2px solid #ddd; padding: 10px; text-align: center;">Action</th>
                </tr>
                <?php while($c = $customers_res->fetch_assoc()): ?>
                <tr>
                    <td style="border-bottom: 1px solid #eee; padding: 10px;"><strong><?php echo htmlspecialchars($c['customer_name']); ?></strong></td>
                    <td style="border-bottom: 1px solid #eee; padding: 10px;"><?php echo htmlspecialchars($c['phone']); ?></td>
                    <td style="border-bottom: 1px solid #eee; padding: 10px;"><?php echo htmlspecialchars($c['address']); ?></td>
                    <td style="border-bottom: 1px solid #eee; padding: 10px; text-align: center;">
                        <a href="admin.php?view=orders&search=<?php echo urlencode($c['phone']); ?>" style="text-decoration: none;">
                            <span style="background: #27ae60; color: white; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; cursor: pointer; transition: 0.2s; display: inline-block;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
                                <?php echo $c['total_orders']; ?> Orders
                            </span>
                        </a>
                    </td>
                    <td style="border-bottom: 1px solid #eee; padding: 10px;"><?php echo date('d M Y', strtotime($c['last_order'])); ?></td>
                    <td class="export-actions" style="border-bottom: 1px solid #eee; padding: 10px; text-align: center; min-width: 120px;">
                        <a href="admin.php?view=orders&search=<?php echo urlencode($c['phone']); ?>" class="nav-btn" style="background: #3498db; margin-bottom: 8px; font-size: 11px; padding: 6px 10px; justify-content: center; width: 100%; box-sizing: border-box;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            View Orders
                        </a>
                        <button onclick="shareCustomerWhatsApp(this, '<?php echo base64_encode($c['customer_name']); ?>', '<?php echo base64_encode($c['phone']); ?>', '<?php echo base64_encode($c['address']); ?>', '<?php echo $c['total_orders']; ?>', '<?php echo date('d M Y', strtotime($c['last_order'])); ?>')" class="nav-btn" style="background: #25d366; font-size: 11px; padding: 6px 10px; justify-content: center; width: 100%; border: none; cursor: pointer; box-sizing: border-box; transition: 0.3s;">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            WhatsApp
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        


        <?php elseif(isset($_GET['view']) && $_GET['view'] == 'orders'): ?>
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
                <h3 style="margin: 0;">All Orders</h3>
                <div style="display: flex; gap: 10px; align-items: center; flex: 1; max-width: 400px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#718096" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    <input type="text" id="orderSearch" placeholder="Search by name or phone..." style="padding: 8px 12px; font-size: 14px;" onkeyup="filterOrders()">
                </div>
                <a href="admin.php" style="text-decoration: none; color: #3498db; font-weight: bold;">&larr; Back to Dashboard</a>
            </div>
            
            <table style="font-size: 14px;" id="ordersTable">
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Customer Info</th>
                    <th>Items</th>
                    <th style="text-align: right;">Total</th>
                </tr>
                <?php 
                $grand_total = 0;
                while($o = $orders->fetch_assoc()): 
                    $grand_total += $o['total_amount'];
                ?>
                <tr class="order-row" style="vertical-align: top;" data-amount="<?php echo $o['total_amount']; ?>">
                    <td><span style="background: #2c3e50; color: #fff; padding: 4px 8px; border-radius: 4px; font-weight: bold;">#<?php echo $o['id']; ?></span></td>
                    <td><span style="color: #718096; font-size: 13px;"><?php echo date('d M Y', strtotime($o['created_at'])); ?><br><?php echo date('h:i A', strtotime($o['created_at'])); ?></span></td>
                    <td>
                        <div style="background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                            <strong style="color: #2d3748;"><?php echo htmlspecialchars($o['customer_name']); ?></strong><br>
                            <span style="color: #4a5568; font-size: 13px;">📞 <?php echo htmlspecialchars($o['phone']); ?></span><br>
                            <span style="color: #4a5568; font-size: 13px;">📍 <?php echo htmlspecialchars($o['address']); ?></span><br>
                            <span style="display: inline-block; margin-top: 5px; background: #ebf8ff; color: #2b6cb0; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: bold;">🚚 Delivery: <?php echo htmlspecialchars($o['delivery_time']); ?></span>
                        </div>
                    </td>
                    <td>
                        <div style="min-width: 250px;">
                            <?php 
                            $items = json_decode($o['items'], true); 
                            if ($items) {
                                foreach($items as $i) {
                                    echo '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px; padding-bottom: 8px; border-bottom: 1px dashed #edf2f7;">';
                                    if(isset($i['image'])) {
                                        echo '<img src="'.htmlspecialchars($i['image']).'" style="width: 32px; height: 32px; object-fit: cover; border-radius: 4px; border: 1px solid #eee;">';
                                    }
                                    echo '<div style="flex: 1;">';
                                    echo '<span style="font-weight: 600; font-size: 13px;">'.htmlspecialchars($i['title']).'</span><br>';
                                    echo '<span style="font-size: 12px; color: #718096;">Qty: '.$i['qty'].' x '.number_format($i['price'], 0).'</span>';
                                    echo '</div>';
                                    echo '<span style="font-weight: bold; font-size: 13px;">'.number_format($i['qty'] * $i['price'], 0).'</span>';
                                    echo '</div>';
                                }
                            }
                            ?>
                        </div>
                    </td>
                    <td style="text-align: right;">
                        <div style="font-size: 18px; font-weight: 800; color: #27ae60; margin-bottom: 10px;">PKR <?php echo number_format($o['total_amount'], 2); ?></div>
                        <button onclick="window.open('print_order.php?id=<?php echo $o['id']; ?>', '_blank')" class="edit-btn" style="background: #718096; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                            Print
                        </button>
                    </td>
                </tr>
                <?php endwhile; ?>
                <tr id="revenueRow" style="background: #f8fafc; border-top: 3px solid #e2e8f0;">
                    <td colspan="4" style="text-align: right; font-size: 18px; font-weight: bold; padding: 20px;">Total Revenue:</td>
                    <td style="text-align: right; font-size: 22px; font-weight: 900; color: #27ae60; padding: 20px;">PKR <span id="grandTotalRevenue"><?php echo number_format($grand_total, 2); ?></span></td>
                </tr>
            </table>
        </div>
        <?php else: ?>
        <div class="card" style="margin-bottom: 30px;">
            <h3>Store Settings</h3>
            <form method="POST" enctype="multipart/form-data" style="display: flex; flex-wrap: wrap; gap: 20px;">
                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                    <label>WhatsApp Number (format: 923...)</label>
                    <input type="text" name="whatsapp_number" value="<?php echo htmlspecialchars($settings['whatsapp_number']); ?>" required>
                </div>
                <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                    <label>Store Logo</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <?php if(!empty($settings['store_logo'])): ?>
                            <img src="<?php echo htmlspecialchars($settings['store_logo']); ?>" style="width: 46px; height: 46px; object-fit: cover; border-radius: 50%; border: 1px solid #ccc;">
                        <?php endif; ?>
                        <input type="file" name="store_logo" accept="image/*">
                    </div>
                    <input type="hidden" name="current_logo" value="<?php echo htmlspecialchars($settings['store_logo'] ?? ''); ?>">
                </div>
                <div style="width: 100%;">
                    <button type="submit" name="update_settings">Update Settings</button>
                </div>
            </form>
        </div>

        <?php if (isset($_GET['edit_id'])): 
            $edit_id = $_GET['edit_id'];
            $edit_stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
            $edit_stmt->bind_param("i", $edit_id);
            $edit_stmt->execute();
            $edit_prod = $edit_stmt->get_result()->fetch_assoc();
            if ($edit_prod):
        ?>
        <div class="card">
            <h3>Edit Product</h3>
            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 15px; flex-wrap: wrap;">
                <input type="hidden" name="id" value="<?php echo $edit_prod['id']; ?>">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Title</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($edit_prod['title']); ?>" required>
                </div>
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Category</label>
                    <div style="display: flex; gap: 5px;">
                        <?php if (count($categories) > 0): ?>
                        <select name="category" id="cat_edit_select" style="flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px;" required>
                            <?php foreach($categories as $c): ?>
                            <option value="<?php echo htmlspecialchars($c); ?>" <?php if($c == $edit_prod['category']) echo 'selected'; ?>><?php echo htmlspecialchars($c); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" onclick="document.getElementById('cat_edit_select').outerHTML='<input type=\'text\' name=\'category\' placeholder=\'Enter new category\' required style=\'flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px;\'>'; this.style.display='none';" style="background: #3498db; color: white; border: none; border-radius: 4px; padding: 0 10px; cursor: pointer; font-size: 16px;" title="Add New Category">+</button>
                        <?php else: ?>
                        <input type="text" name="category" value="<?php echo htmlspecialchars($edit_prod['category']); ?>" required style="flex: 1;">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($edit_prod['price']); ?>" required>
                </div>
                <div class="form-group" style="width: 100%;">
                    <label>Description</label>
                    <textarea name="description" rows="2"><?php echo htmlspecialchars($edit_prod['description']); ?></textarea>
                </div>
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Upload New Image (Optional)</label>
                    <input type="file" name="image_file" accept="image/*">
                    <small style="display: block; margin-top: 5px; color: #7f8c8d;">Leave empty to keep current image</small>
                </div>
                <input type="hidden" name="image_url" value="<?php echo htmlspecialchars($edit_prod['image']); ?>">
                <button type="submit" name="update_product">Update Product</button>
                <a href="admin.php" style="padding: 10px 20px; background: #666; color: white; border-radius: 4px; text-decoration: none;">Cancel</a>
            </form>
        </div>
        <?php endif; else: ?>
        <div class="card">
            <h3>Add New Product</h3>
            <form method="POST" enctype="multipart/form-data" style="display: flex; gap: 15px; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Title</label>
                    <input type="text" name="title" required>
                </div>
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Category</label>
                    <div style="display: flex; gap: 5px;">
                        <?php if (count($categories) > 0): ?>
                        <select name="category" id="cat_add_select" style="flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px;" required>
                            <?php foreach($categories as $c): ?>
                            <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" onclick="document.getElementById('cat_add_select').outerHTML='<input type=\'text\' name=\'category\' placeholder=\'New category name\' required style=\'flex: 1; padding: 8px; border: 1px solid #ccc; border-radius: 4px;\'>'; this.style.display='none';" style="background: #3498db; color: white; border: none; border-radius: 4px; padding: 0 10px; cursor: pointer; font-size: 16px;" title="Add New Category">+</button>
                        <?php else: ?>
                        <input type="text" name="category" placeholder="e.g. Cakes, Cookies" required style="flex: 1;">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Price</label>
                    <input type="number" step="0.01" name="price" required>
                </div>
                <div class="form-group" style="width: 100%;">
                    <label>Description</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <div class="form-group" style="flex: 1; min-width: 200px;">
                    <label>Upload Image</label>
                    <input type="file" name="image_file" accept="image/*" required>
                </div>
                <input type="hidden" name="image_url" value="">
                <button type="submit" name="add_product">Add Product</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3>Manage Products</h3>
            <table>
                <tr>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Action</th>
                </tr>
                <?php while($p = $products->fetch_assoc()): ?>
                <tr>
                    <td><img src="<?php echo htmlspecialchars($p['image']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;"></td>
                    <td><?php echo htmlspecialchars($p['title']); ?></td>
                    <td><?php echo htmlspecialchars($p['category']); ?></td>
                    <td>PKR <?php echo number_format($p['price'], 2); ?></td>
                    <td>
                        <a href="admin.php?edit_id=<?php echo $p['id']; ?>" class="edit-btn">Edit</a>
                        <a href="admin.php?delete=<?php echo $p['id']; ?>" class="delete-btn" onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
    let lastOrderId = <?php echo $last_order_id; ?>;
    let unseenNewOrders = 0;
    
    setInterval(() => {
        fetch('check_new_orders.php?last_id=' + lastOrderId)
        .then(res => res.json())
        .then(data => {
            if (data.new_orders > 0) {
                unseenNewOrders += data.new_orders;
                // Play notification sound
                let audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
                audio.play().catch(e => console.log('Audio autoplay blocked'));
                
                // Show tooltip and update button
                let tooltip = document.getElementById('newOrderTooltip');
                tooltip.style.display = 'block';
                
                let orderText = unseenNewOrders === 1 ? "1 New order" : unseenNewOrders + " New orders";
                document.getElementById('tooltipText').innerHTML = '🔔 ' + orderText + ' <span style="color: #ffeaa7; text-decoration: underline; margin-left: 4px;">View</span>';
                
                document.querySelector('#ordersBtn span').textContent = 'ORDERS (' + data.total_orders + ')';
                document.getElementById('ordersBtn').style.boxShadow = '0 0 15px #25d366';
                
                lastOrderId = data.max_id;
            }
        }).catch(err => console.log("Order check error", err));
    }, 5000); // Check every 5 seconds

    // SMOOTH SPA NAVIGATION FOR ADMIN PANEL
    document.addEventListener('submit', async (e) => {
        if (!e.target.closest('.container')) return;
        
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        
        const submitBtn = document.activeElement;
        if (submitBtn && submitBtn.tagName === 'BUTTON' && submitBtn.name) {
            formData.append(submitBtn.name, submitBtn.value || '1');
            submitBtn.textContent = 'Processing...';
            submitBtn.style.opacity = '0.7';
        }

        try {
            const res = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });
            const html = await res.text();
            
            if (res.url && res.url !== window.location.href) {
                window.history.pushState({}, '', res.url);
            }
            
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            document.querySelector('.container').innerHTML = doc.querySelector('.container').innerHTML;
            applySearchFromURL();
            showAdminToast("Action completed smoothly! ✅");
        } catch(err) {
            console.error(err);
            form.submit(); // fallback
        }
    });

    document.addEventListener('click', async (e) => {
        const link = e.target.closest('a');
        if (link && (link.closest('.container') || link.closest('.header')) && link.href && !link.href.includes('logout') && !link.target) {
            if (link.classList.contains('delete-btn') && !confirm('Are you sure you want to delete this product?')) {
                e.preventDefault();
                return;
            }
            
            e.preventDefault();
            link.style.opacity = '0.5';
            
            try {
                const res = await fetch(link.href);
                const html = await res.text();
                window.history.pushState({}, '', link.href);
                
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                document.querySelector('.container').innerHTML = doc.querySelector('.container').innerHTML;
                applySearchFromURL();
                
                // If navigating to orders, clear the tooltip and reset new order count
                if (link.href.includes('view=orders')) {
                    let tooltip = document.getElementById('newOrderTooltip');
                    if (tooltip) tooltip.style.display = 'none';
                    if (typeof unseenNewOrders !== 'undefined') unseenNewOrders = 0;
                    document.getElementById('ordersBtn').style.boxShadow = 'none';
                    
                    let newDocBtn = doc.querySelector('#ordersBtn span');
                    if (newDocBtn) {
                        document.querySelector('#ordersBtn span').textContent = newDocBtn.textContent;
                        // re-hide tooltip since it was just replaced
                        document.getElementById('newOrderTooltip').style.display = 'none';
                    }
                }
                
                if (link.classList.contains('delete-btn')) {
                    showAdminToast("Deleted successfully! 🗑️");
                }
            } catch(err) {
                window.location.href = link.href;
            }
        }
    });

    window.addEventListener('popstate', async (e) => {
        try {
            const res = await fetch(window.location.href);
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            document.querySelector('.container').innerHTML = doc.querySelector('.container').innerHTML;
            applySearchFromURL();
        } catch(err) {
            window.location.reload();
        }
    });

    function filterContacts() {
        let input = document.getElementById('contactSearch');
        let filter = input.value.toLowerCase();
        let table = document.getElementById('contactsTable');
        let tr = table.getElementsByTagName('tr');

        for (let i = 1; i < tr.length; i++) {
            let nameCol = tr[i].getElementsByTagName('td')[0];
            let phoneCol = tr[i].getElementsByTagName('td')[1];
            if (nameCol || phoneCol) {
                let nameText = nameCol.textContent || nameCol.innerText;
                let phoneText = phoneCol.textContent || phoneCol.innerText;
                if (nameText.toLowerCase().indexOf(filter) > -1 || phoneText.toLowerCase().indexOf(filter) > -1) {
                    tr[i].style.display = "";
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
    }

    function filterOrders() {
        let input = document.getElementById('orderSearch');
        let filter = input.value.toLowerCase();
        let table = document.getElementById('ordersTable');
        let tr = table.getElementsByTagName('tr');
        
        let totalRevenue = 0;

        for (let i = 1; i < tr.length; i++) {
            if (tr[i].id === 'revenueRow') continue;
            let customerInfo = tr[i].getElementsByTagName('td')[2];
            if (customerInfo) {
                let text = customerInfo.textContent || customerInfo.innerText;
                let isExactMatch = false;
                if (/^\d+$/.test(filter) && filter.length > 5) {
                    isExactMatch = text.indexOf(filter) > -1;
                } else {
                    isExactMatch = text.toLowerCase().indexOf(filter) > -1;
                }
                
                if (isExactMatch) {
                    tr[i].style.display = "";
                    totalRevenue += parseFloat(tr[i].getAttribute('data-amount')) || 0;
                } else {
                    tr[i].style.display = "none";
                }
            }
        }
        
        let totalEl = document.getElementById('grandTotalRevenue');
        if (totalEl) {
            totalEl.innerText = totalRevenue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
    }

    // Auto-filter if search param exists
    function applySearchFromURL() {
        const urlParams = new URLSearchParams(window.location.search);
        const search = urlParams.get('search');
        if (search && document.getElementById('orderSearch')) {
            document.getElementById('orderSearch').value = search;
            filterOrders();
        }
    }
    applySearchFromURL();

    function showAdminToast(msg) {
        let toast = document.createElement("div");
        toast.innerHTML = msg;
        Object.assign(toast.style, {
            position: "fixed", top: "20px", left: "50%", transform: "translateX(-50%)",
            background: "#2c3e50", color: "#f1c40f", padding: "12px 24px",
            borderRadius: "30px", fontSize: "15px", fontWeight: "bold",
            boxShadow: "0 4px 15px rgba(0,0,0,0.2)", zIndex: "9999",
            opacity: "0", transition: "opacity 0.3s, top 0.3s"
        });
        document.body.appendChild(toast);
        setTimeout(() => { toast.style.opacity = "1"; toast.style.top = "40px"; }, 10);
        setTimeout(() => {
            toast.style.opacity = "0"; toast.style.top = "20px";
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    }
    
    // Global Error Handler for debugging
    window.onerror = function(msg, url, lineNo, columnNo, error) {
        showAdminToast(`❌ JS Error: ${msg} (Line ${lineNo})`);
        return false;
    };
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
    function shareCustomerWhatsApp(btn, nameB64, phoneB64, addressB64, totalOrders, lastOrder) {
        let name = decodeURIComponent(escape(window.atob(nameB64)));
        let phone = decodeURIComponent(escape(window.atob(phoneB64)));
        let address = decodeURIComponent(escape(window.atob(addressB64)));
        
        let oldHTML = btn.innerHTML;
        btn.innerHTML = "⏳ Wait...";
        btn.disabled = true;
        btn.style.opacity = "0.7";
        
        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFontSize(22);
            doc.setTextColor(212, 175, 55);
            doc.text("The Crust Hub", 105, 20, { align: "center" });
            
            doc.setFontSize(16);
            doc.setTextColor(0, 0, 0);
            doc.text("Customer Profile", 105, 30, { align: "center" });
            
            doc.setLineWidth(0.5);
            doc.line(20, 35, 190, 35);
            
            doc.setFontSize(12);
            doc.text("Name:", 20, 50);
            doc.text(name, 60, 50);
            
            doc.text("Phone:", 20, 60);
            doc.text(phone, 60, 60);
            
            doc.text("Address:", 20, 70);
            doc.text(address, 60, 70);
            
            doc.text("Total Orders:", 20, 80);
            doc.text(totalOrders.toString(), 60, 80);
            
            doc.text("Last Order Date:", 20, 90);
            doc.text(lastOrder, 60, 90);
            
            doc.line(20, 100, 190, 100);
            doc.setFontSize(10);
            doc.setTextColor(100, 100, 100);
            doc.text("Thank you for being a valued customer!", 105, 110, { align: "center" });
            
            showAdminToast(`⏳ Generating Text PDF for ${name}...`);
            let pdfBase64 = doc.output('datauristring');
            
            fetch('save_pdf.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ pdfData: pdfBase64, filename: `${name.replace(/[^a-zA-Z0-9]/g, '_')}_Profile.pdf` })
            }).then(res => res.json()).then(data => {
                btn.innerHTML = oldHTML;
                btn.disabled = false;
                btn.style.opacity = "1";
                if(data.success) {
                    showAdminToast(`🔗 PDF Link Generated! Sending to WhatsApp...`);
                    setTimeout(() => {
                        let cleanPhone = phone.replace(/\D/g, "");
                        let text = `Hello ${name},\n\nHere are your customer profile details from The Crust Hub. You can view and download your PDF profile directly from this link:\n\n🔗 ${data.url}`;
                        window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(text)}`, "_blank");
                    }, 500);
                } else {
                    showAdminToast(`❌ Failed to generate link.`);
                }
            }).catch(err => {
                console.error(err);
                btn.innerHTML = oldHTML;
                btn.disabled = false;
                btn.style.opacity = "1";
                showAdminToast(`❌ Error creating link.`);
            });
        } catch(err) {
            console.error(err);
            btn.innerHTML = oldHTML;
            btn.disabled = false;
            btn.style.opacity = "1";
            showAdminToast(`❌ Please refresh the page.`);
        }
    }

    function shareWhatsApp() {
        let btnOriginal = document.querySelector('.export-actions button:nth-child(1)');
        let oldText = btnOriginal.innerText;
        btnOriginal.innerText = "⏳ Wait...";
        btnOriginal.disabled = true;
        btnOriginal.style.opacity = "0.7";
        
        try {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFontSize(22);
            doc.setTextColor(212, 175, 55);
            doc.text("The Crust Hub - Customer Directory", 105, 20, { align: "center" });
            
            let yPos = 40;
            let table = document.getElementById('contactsTable');
            let tr = table.getElementsByTagName('tr');
            
            doc.setFontSize(10);
            doc.setTextColor(0, 0, 0);
            
            for (let i = 1; i < tr.length; i++) {
                let cols = tr[i].getElementsByTagName('td');
                if(cols.length >= 5) {
                    let nameStr = cols[0].innerText || cols[0].textContent;
                    let phoneStr = cols[1].innerText || cols[1].textContent;
                    let orderCount = cols[3].innerText || cols[3].textContent;
                    
                    doc.text(`Name: ${nameStr} | Phone: ${phoneStr} | ${orderCount}`, 10, yPos);
                    yPos += 10;
                    
                    if (yPos > 280) {
                        doc.addPage();
                        yPos = 20;
                    }
                }
            }
            
            let pdfBase64 = doc.output('datauristring');
            
            fetch('save_pdf.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ pdfData: pdfBase64, filename: 'Customer_Directory.pdf' })
            }).then(res => res.json()).then(data => {
                btnOriginal.style.opacity = "1";
                btnOriginal.disabled = false;
                btnOriginal.innerText = oldText;
                if(data.success) {
                    showAdminToast(`🔗 Directory Link Generated! Sending to WhatsApp...`);
                    setTimeout(() => {
                        let text = `👥 *The Crust Hub - Customer Directory*\n\nBhai ye rahi hamari mukammal customer directory ki list!\n\nIsko yahan click kar ke download karein:\n🔗 ${data.url}`;
                        window.open(`https://wa.me/?text=${encodeURIComponent(text)}`, "_blank");
                    }, 500);
                } else {
                    showAdminToast(`❌ Failed to generate link.`);
                }
            }).catch(err => {
                console.error(err);
                btnOriginal.style.opacity = "1";
                btnOriginal.disabled = false;
                btnOriginal.innerText = oldText;
                showAdminToast(`❌ Error creating link.`);
            });
        } catch(err) {
            console.error(err);
            btnOriginal.style.opacity = "1";
            btnOriginal.disabled = false;
            btnOriginal.innerText = oldText;
            showAdminToast(`❌ Error loading PDF generator.`);
        }
    }

    function downloadRealPDF() {
        let btnOriginal = document.querySelector('.export-actions button:nth-child(2)');
        btnOriginal.innerText = "⏳ Generating...";
        
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        
        doc.setFontSize(22);
        doc.setTextColor(212, 175, 55);
        doc.text("The Crust Hub - Customer Directory", 105, 20, { align: "center" });
        
        let yPos = 40;
        let table = document.getElementById('contactsTable');
        let tr = table.getElementsByTagName('tr');
        
        doc.setFontSize(10);
        doc.setTextColor(0, 0, 0);
        
        for (let i = 1; i < tr.length; i++) {
            let cols = tr[i].getElementsByTagName('td');
            if(cols.length >= 5) {
                let nameStr = cols[0].innerText || cols[0].textContent;
                let phoneStr = cols[1].innerText || cols[1].textContent;
                let addressStr = cols[2].innerText || cols[2].textContent;
                let orderCount = cols[3].innerText || cols[3].textContent;
                
                doc.text(`Name: ${nameStr} | Phone: ${phoneStr} | Orders: ${orderCount}`, 10, yPos);
                yPos += 10;
                
                if (yPos > 280) {
                    doc.addPage();
                    yPos = 20;
                }
            }
        }
        
        doc.save('Customer_Directory.pdf');
        btnOriginal.innerText = "📄 PDF File";
    }
    </script>
</body>
</html>
