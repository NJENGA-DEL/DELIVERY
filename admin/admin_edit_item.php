<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin();

if(!isset($_GET['id'])) die("Item ID missing.");

$id = intval($_GET['id']);

// Fetch current item
$stmt = $conn->prepare("SELECT * FROM items WHERE id = :id");
$stmt->bindParam(':id', $id);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$item) die("Item not found.");

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['quantity_in_stock']);

    $stmt = $conn->prepare("UPDATE items SET name=:name, price=:price, quantity_in_stock=:stock WHERE id=:id");
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':stock', $stock);
    $stmt->bindParam(':id', $id);
    $stmt->execute();

    echo "Item updated successfully!";
    header("Refresh:1; url=admin_list_items.php");
}
?>

<h2>Edit Item</h2>
<form method="POST">
    Name: <input type="text" name="name" value="<?php echo htmlspecialchars($item['name']); ?>" required><br>
    Price: <input type="number" step="0.01" name="price" value="<?php echo $item['price']; ?>" required><br>
    Quantity in Stock: <input type="number" name="quantity_in_stock" value="<?php echo $item['quantity_in_stock']; ?>" required><br>
    <button type="submit">Update Item</button>
</form>