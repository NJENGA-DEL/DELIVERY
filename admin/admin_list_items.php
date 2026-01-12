<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin(); // restrict access to admin

$admin_name = $_SESSION['name'] ?? "Admin";

try {
    // Fetch all items
    $stmt = $conn->query("SELECT id, name, price, quantity_in_stock, created_at FROM items ORDER BY created_at DESC");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate total items and total stock
    $stmt_total = $conn->query("SELECT COUNT(*) as total_items, SUM(quantity_in_stock) as total_stock FROM items");
    $totals = $stmt_total->fetch(PDO::FETCH_ASSOC);

} catch(Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Items</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{margin-bottom:20px;color:#4b0082;}
.cards{display:flex;gap:15px;margin-bottom:20px;}
.card{flex:1;padding:15px;border-radius:10px;color:white;text-align:center;}
.card.blue{background:#0275d8;}
.card.green{background:#5cb85c;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f0f0f0;}
a.button{padding:6px 12px;background:#4b0082;color:#fff;border-radius:5px;text-decoration:none;}
a.button:hover{background:#2e005f;}
</style>
</head>
<body>

<div class="container">
    <h2>All Items</h2>

    <!-- Cards showing total items and total stock -->
    <div class="cards">
        <div class="card blue">
            <h4>Total Items</h4>
            <p><?= $totals['total_items'] ?? 0 ?></p>
        </div>
        <div class="card green">
            <h4>Total Stock</h4>
            <p><?= $totals['total_stock'] ?? 0 ?></p>
        </div>
    </div>

    <?php if(empty($items)): ?>
        <p>No items found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Item ID</th>
                    <th>Name</th>
                    <th>Price (KES)</th>
                    <th>Quantity in Stock</th>
                    <th>Added On</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td><?= $item['id'] ?></td>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['price'],2) ?></td>
                    <td><?= $item['quantity_in_stock'] ?></td>
                    <td><?= $item['created_at'] ?></td>
                    <td>
                        <a href="admin_item_view.php?id=<?= $item['id'] ?>" class="button">View</a>
                        <a href="admin_item_edit.php?id=<?= $item['id'] ?>" class="button">Edit</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</div>
</body>
</html>