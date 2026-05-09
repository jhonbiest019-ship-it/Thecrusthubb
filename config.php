<?php
$host = "localhost";
$user = "root";
$pass = "";
$db_name = "crust_hub_db";

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS $db_name");
$conn->select_db($db_name);

// Create tables
$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    category VARCHAR(255),
    description TEXT,
    price DECIMAL(10,2),
    image VARCHAR(255)
)");

$conn->query("CREATE TABLE IF NOT EXISTS settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    whatsapp_number VARCHAR(50),
    admin_user VARCHAR(50),
    admin_pass VARCHAR(255)
)");

// Safely add store_logo if it doesn't exist
try {
    $conn->query("ALTER TABLE settings ADD COLUMN store_logo VARCHAR(255) DEFAULT ''");
} catch (Exception $e) {
    // Column already exists, ignore
}

$conn->query("CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255),
    phone VARCHAR(50),
    address TEXT,
    delivery_time VARCHAR(100),
    items TEXT,
    total_amount DECIMAL(10,2),
    status VARCHAR(50) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Insert default settings
$res = $conn->query("SELECT * FROM settings LIMIT 1");
if ($res->num_rows == 0) {
    $default_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO settings (whatsapp_number, admin_user, admin_pass) VALUES ('923366660334', 'admin', '$default_pass')");
}
?>
