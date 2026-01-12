<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';

isAdmin(); // Only admin access

$rider_id = $_GET['id'] ?? null;
if (!$rider_id) die("Rider ID not specified.");

// Fetch rider info
$stmt = $conn->prepare("SELECT id, f_name, l_name, email FROM users WHERE id=:id AND role='rider'");
$stmt->execute([':id' => $rider_id]);
$rider = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$rider) die("Rider not found.");

// Fetch orders assigned to this rider
$stmt_orders = $conn->prepare("
    SELECT o.id, o.customer_id, o.status, o.total, o.created_at,
           u.f_name, u.l_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.rider_id=:rider_id
    ORDER BY o.created_at DESC
");
$stmt_orders->execute([':rider_id' => $rider_id]);
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Fetch all pending orders to assign (rider_id IS NULL AND status = 'accepted')
$stmt_pending = $conn->query("
    SELECT o.id, u.f_name, u.l_name, o.status
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.status='accepted' AND o.rider_id IS NULL
    ORDER BY o.created_at DESC
");
$pending_orders = $stmt_pending->fetchAll(PDO::FETCH_ASSOC);

// Handle assigning an order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_order'])) {
    $order_to_assign = $_POST['order_id'] ?? null;
    if ($order_to_assign) {
        $stmt_assign = $conn->prepare("UPDATE orders SET rider_id=:rider_id WHERE id=:order_id");
        $stmt_assign->execute([':rider_id'=>$rider_id, ':order_id'=>$order_to_assign]);
        header("Location: admin_rider_view.php?id=$rider_id");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Rider Orders</title>
<link rel="stylesheet" href="dashboard.css">
<style>
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2,h3{color:#4b2aad;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f0f0f0;}
.button{padding:6px 12px;background:#4b2aad;color:white;border-radius:5px;text-decoration:none;}
.button:hover{background:#3a1e82;}
form{margin-top:20px;}
select{padding:10px;border-radius:5px;border:1px solid #ddd;}
button{padding:10px 15px;background:#4b2aad;color:white;border:none;border-radius:5px;cursor:pointer;}
button:hover{background:#3a1e82;}
</style>
</head>
<body>

<div class="container">
    <h2>Rider: <?= htmlspecialchars($rider['f_name'].' '.$rider['l_name']) ?></h2>
    <p>Email: <?= htmlspecialchars($rider['email']) ?></p>

    <h3>Assigned Orders</h3>
    <?php if(empty($orders)): ?>
        <p>No orders assigned to this rider yet.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Created At</th>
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
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h3>Assign New Order</h3>
    <?php if(empty($pending_orders)): ?>
        <p>No pending orders available for assignment.</p>
    <?php else: ?>
        <form method="POST">
            <select name="order_id" required>
                <option value="">-- Select Pending Order --</option>
                <?php foreach($pending_orders as $po): ?>
                    <option value="<?= $po['id'] ?>">Order #<?= $po['id'] ?> - <?= htmlspecialchars($po['f_name'].' '.$po['l_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" name="assign_order">Assign Order</button>
        </form>
    <?php endif; ?>
</div>

</body>
</html>