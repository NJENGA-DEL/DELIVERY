<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer();
$customer_id = $_SESSION['user_id'];

// Fetch all customer orders
$stmt_orders = $conn->prepare("
    SELECT id, pickup_location, delivery_location, status, total, created_at
    FROM orders
    WHERE customer_id=:cid
    ORDER BY created_at DESC
");
$stmt_orders->execute([':cid'=>$customer_id]);
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary totals
$total_orders = count($orders);
$total_spent = 0;
$delivered_orders = 0;
$active_orders = 0;
foreach($orders as $o){
    $total_spent += $o['total'];
    if($o['status'] === 'delivered') $delivered_orders++;
    if(in_array($o['status'], ['pending','accepted'])) $active_orders++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Report</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:95%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{text-align:center;margin-bottom:20px;color:#4b0082;}
table{width:100%;border-collapse:collapse;margin-bottom:20px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;font-size:14px;}
table th{background:#f0f0f0;}
.status-badge{padding:4px 8px;border-radius:5px;color:white;font-weight:bold;font-size:13px;}
.status-pending{background:#f0ad4e;}
.status-accepted{background:#5bc0de;}
.status-delivered{background:#5cb85c;}
.status-cancelled{background:#d9534f;}
.summary{margin-top:20px;width:50%;float:right;font-size:14px;}
.summary td{padding:8px;}
.summary td.label{text-align:right;font-weight:bold;}
.summary td.value{text-align:right;}
</style>
</head>
<body>

<div class="container">
<h2>Customer Order Report</h2>

<?php if(empty($orders)): ?>
    <p>No orders found.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Pickup</th>
                <th>Delivery</th>
                <th>Status</th>
                <th>Grand Total (Ksh)</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($orders as $o): ?>
                <tr>
                    <td><?= $o['id'] ?></td>
                    <td><?= htmlspecialchars($o['pickup_location']) ?></td>
                    <td><?= htmlspecialchars($o['delivery_location']) ?></td>
                    <td>
                        <?php
                            $cls = match($o['status']){
                                'pending'=>'status-pending',
                                'accepted'=>'status-accepted',
                                'delivered'=>'status-delivered',
                                'cancelled'=>'status-cancelled',
                                default=>''
                            };
                        ?>
                        <span class="status-badge <?= $cls ?>"><?= ucfirst($o['status']) ?></span>
                    </td>
                    <td><?= number_format($o['total'],2) ?></td>
                    <td><?= $o['created_at'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Summary -->
    <table class="summary">
        <tr>
            <td class="label">Total Orders:</td>
            <td class="value"><?= $total_orders ?></td>
        </tr>
        <tr>
            <td class="label">Delivered Orders:</td>
            <td class="value"><?= $delivered_orders ?></td>
        </tr>
        <tr>
            <td class="label">Active Orders:</td>
            <td class="value"><?= $active_orders ?></td>
        </tr>
        <tr>
            <td class="label">Total Spent:</td>
            <td class="value">Ksh <?= number_format($total_spent,2) ?></td>
        </tr>
    </table>
<?php endif; ?>
</div>

</body>
</html>