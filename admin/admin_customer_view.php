<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';

isAdmin(); // Only admin access

$customer_id = $_GET['id'] ?? null;
if (!$customer_id) {
    die("Customer ID not specified.");
}

// Fetch customer details
$stmt = $conn->prepare("
    SELECT id, f_name, l_name, email, wallet_balance, created_at
    FROM users
    WHERE id=:id AND role='customer'
");
$stmt->execute([':id' => $customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    die("Customer not found.");
}

// Fetch customer orders
$stmt_orders = $conn->prepare("
    SELECT id, status, total, created_at
    FROM orders
    WHERE customer_id=:id
    ORDER BY created_at DESC
");
$stmt_orders->execute([':id' => $customer_id]);
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Customer View</title>
<link rel="stylesheet" href="dashboard.css">
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2,h3{color:#4b2aad;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f0f0f0;}
.button{padding:6px 12px;background:#4b2aad;color:white;border-radius:5px;text-decoration:none;}
.button:hover{background:#3a1e82;}
.wallet-balance{font-weight:bold;color:#4b2aad;}
</style>
</head>
<body>

<div class="container">
    <h2>Customer Details</h2>

    <p><strong>Name:</strong> <?= htmlspecialchars($customer['f_name'].' '.$customer['l_name']) ?></p>
    <p><strong>Email:</strong> <?= htmlspecialchars($customer['email']) ?></p>
    <p class="wallet-balance"><strong>Wallet Balance:</strong> Ksh <?= number_format($customer['wallet_balance'],2) ?></p>
    <p><strong>Created At:</strong> <?= $customer['created_at'] ?></p>

    <h3>Orders</h3>
    <?php if(empty($orders)): ?>
        <p>No orders placed yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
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
                    <td><?= ucfirst($o['status']) ?></td>
                    <td>Ksh <?= number_format($o['total'],2) ?></td>
                    <td><?= $o['created_at'] ?></td>
                    <td>
                        <a href="admin_order_view.php?id=<?= $o['id'] ?>" class="button">View Order</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>