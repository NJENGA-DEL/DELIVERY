<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin(); // restrict to admin

$admin_name = $_SESSION['name'] ?? "Admin";

try {
    // Fetch all orders with customer names
    $stmt = $conn->query("
        SELECT o.id, o.customer_id, o.status, o.total, o.created_at,
               u.f_name, u.l_name
        FROM orders o
        JOIN users u ON o.customer_id = u.id
        ORDER BY o.created_at DESC
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Orders</title>
<style>
body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:#fff;padding:20px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.1);}
h2{color:#6a0dad;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f2f2f2;}
a.button{padding:6px 12px;background:#6a0dad;color:#fff;border-radius:5px;text-decoration:none;}
a.button:hover{background:#4b0a9a;}
</style>
</head>
<body>

<div class="container">
    <h2>All Orders</h2>

    <?php if(empty($orders)): ?>
        <p>No orders found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($orders as $o): ?>
                <tr>
                    <td><?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['f_name'].' '.$o['l_name']) ?></td>
                    <td><?= ucfirst($o['status']) ?></td>
                    <td>Ksh <?= number_format($o['total'],2) ?></td>
                    <td><?= $o['created_at'] ?></td>
                    <td>
                        <a href="admin_order_view.php?id=<?= $o['id'] ?>" class="button">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>