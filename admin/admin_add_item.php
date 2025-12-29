<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin(); // Only admin can access

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['quantity_in_stock']);

    if(empty($name) || $price <= 0 || $stock < 0) {
        die("Please provide valid name, price, and stock.");
    }

    try {
        $stmt = $conn->prepare("INSERT INTO items (name, price, quantity_in_stock, created_at) VALUES (:name, :price, :stock, NOW())");
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':stock', $stock);
        $stmt->execute();

        echo "Item added successfully!";
    } catch(Exception $e) {
        echo "Error adding item: " . $e->getMessage();
    }
}
?>

<h2>Add New Item</h2>
<form method="POST">
    Name: <input type="text" name="name" required><br>
    Price: <input type="number" step="0.01" name="price" required><br>
    Quantity in Stock: <input type="number" name="quantity_in_stock" required><br>
    <button type="submit">Add Item</button>
</form>