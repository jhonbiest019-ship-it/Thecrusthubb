<?php
require_once 'config.php';

$products = $conn->query("SELECT id, title FROM products");
while ($row = $products->fetch_assoc()) {
    $title = $row['title'];
    // The image name is likely "$title.jfif" inside "Web Image"
    $image_path = "Web Image/" . $title . ".jfif";
    
    // Check if the file exists in the folder
    if (file_exists($image_path)) {
        $stmt = $conn->prepare("UPDATE products SET image = ? WHERE id = ?");
        $stmt->bind_param("si", $image_path, $row['id']);
        $stmt->execute();
        echo "Updated image for $title to $image_path\n";
    } else {
        echo "Image not found for $title\n";
    }
}
echo "Done updating images.\n";
?>
