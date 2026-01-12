<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'rider') {
    header("Location: ../authentication/login.php");
    exit;
}

$rider_id = $_SESSION['user_id'];
$order_id = $_GET['id'] ?? null;

if (!$order_id) {
    die("Order ID missing.");
}

/* ===== FETCH ORDER (ONLY IF ASSIGNED TO RIDER) ===== */
$stmt = $conn->prepare("
    SELECT o.*, u.f_name, u.l_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.id = ? AND o.rider_id = ?
");
$stmt->execute([$order_id, $rider_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Order not found or not assigned to you.");
}

/* ===== FETCH ORDER ITEMS ===== */
$stmt = $conn->prepare("
    SELECT oi.quantity, i.name, i.price
    FROM order_items oi
    JOIN items i ON oi.item_id = i.id
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== CALCULATE TOTALS ===== */
$sub_total = 0;
foreach ($items as $item) {
    $sub_total += $item['quantity'] * $item['price'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order #<?= $order_id ?></title>
    <style>
        body{font-family:Arial;background:#f4f6fb;margin:0}
        .container{width:90%;margin:30px auto;background:#fff;padding:25px;border-radius:10px}
        h2{color:#6a0dad}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        th,td{border:1px solid #ddd;padding:10px}
        th{background:#f0f0f0}
        .back{
            display:inline-block;
            margin-top:15px;
            text-decoration:none;
            background:#6a0dad;
            color:white;
            padding:8px 14px;
            border-radius:6px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Order #<?= $order_id ?></h2>

    <p><strong>Customer:</strong> <?= htmlspecialchars($order['f_name'].' '.$order['l_name']) ?></p>
    <p><strong>Status:</strong> <?= ucfirst($order['status']) ?></p>
    <p><strong>Pickup Location:</strong> <?= htmlspecialchars($order['pickup_location']) ?></p>
    <p><strong>Delivery Location:</strong> <?= htmlspecialchars($order['delivery_location']) ?></p>

    <h3>Order Items</h3>
    <table>
        <tr>
            <th>Item</th>
            <th>Price</th>
            <th>Qty</th>
            <th>Subtotal</th>
        </tr>
        <?php foreach ($items as $item): ?>
        <tr>
            <td><?= htmlspecialchars($item['name']) ?></td>
            <td>KES <?= number_format($item['price'],2) ?></td>
            <td><?= $item['quantity'] ?></td>
            <td>KES <?= number_format($item['quantity']*$item['price'],2) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3>Total: KES <?= number_format($sub_total,2) ?></h3>

    <a href="my_order.php" class="back">← Back to My Orders</a>
</div>

</body>
</html>