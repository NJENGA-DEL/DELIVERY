<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';

isAdmin();

/* =======================
   SYSTEM SUMMARY
======================= */
$total_orders = $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$delivered_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn();
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','accepted')")->fetchColumn();
$cancelled_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='cancelled'")->fetchColumn();

$total_customers = $conn->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$total_riders = $conn->query("SELECT COUNT(*) FROM users WHERE role='rider'")->fetchColumn();

/* =======================
   FINANCIAL REPORT
======================= */
$total_revenue = $conn->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status='delivered'")->fetchColumn();
$avg_order = $conn->query("SELECT COALESCE(AVG(total),0) FROM orders WHERE status='delivered'")->fetchColumn();
$max_order = $conn->query("SELECT COALESCE(MAX(total),0) FROM orders")->fetchColumn();
$min_order = $conn->query("SELECT COALESCE(MIN(total),0) FROM orders WHERE total > 0")->fetchColumn();

/* =======================
   INVENTORY REPORT
======================= */
$total_items = $conn->query("SELECT COUNT(*) FROM items")->fetchColumn();
$total_stock = $conn->query("SELECT COALESCE(SUM(quantity_in_stock),0) FROM items")->fetchColumn();

$low_stock_items = $conn->query("
    SELECT name, quantity_in_stock 
    FROM items 
    WHERE quantity_in_stock <= 5
    ORDER BY quantity_in_stock ASC
")->fetchAll(PDO::FETCH_ASSOC);

/* =======================
   ORDER STATUS BREAKDOWN
======================= */
$order_statuses = $conn->query("
    SELECT status, COUNT(*) as total 
    FROM orders 
    GROUP BY status
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Reports</title>
<style>
body{font-family:Arial,sans-serif;background:#f5f5f5;margin:0;padding:20px;}
.container{background:#fff;padding:25px;border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,.1);}
h2{color:#6a0dad;margin-bottom:10px;}
h3{margin-top:30px;color:#4b0082;}
table{width:100%;border-collapse:collapse;margin-top:10px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f2f2f2;}
.badge{padding:5px 10px;border-radius:5px;color:#fff;font-size:13px;}
.green{background:#28a745;}
.orange{background:#f0ad4e;}
.red{background:#dc3545;}
.blue{background:#007bff;}
.stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px;margin-top:15px;}
.stat-box{background:#fafafa;padding:15px;border-radius:8px;border-left:5px solid #6a0dad;}
.stat-box strong{display:block;font-size:14px;color:#555;}
.stat-box span{font-size:20px;font-weight:bold;color:#000;}
</style>
</head>
<body>

<div class="container">

<h2>System Reports</h2>
<p><em>Comprehensive administrative overview of system performance.</em></p>

<!-- SYSTEM SUMMARY -->
<h3>1. System Overview</h3>
<div class="stat-grid">
    <div class="stat-box"><strong>Total Orders</strong><span><?= $total_orders ?></span></div>
    <div class="stat-box"><strong>Delivered Orders</strong><span><?= $delivered_orders ?></span></div>
    <div class="stat-box"><strong>Pending / Accepted</strong><span><?= $pending_orders ?></span></div>
    <div class="stat-box"><strong>Cancelled Orders</strong><span><?= $cancelled_orders ?></span></div>
    <div class="stat-box"><strong>Total Customers</strong><span><?= $total_customers ?></span></div>
    <div class="stat-box"><strong>Total Riders</strong><span><?= $total_riders ?></span></div>
</div>

<!-- FINANCIAL REPORT -->
<h3>2. Financial Report</h3>
<table>
<tr><th>Metric</th><th>Value (KES)</th></tr>
<tr><td>Total Revenue</td><td><?= number_format($total_revenue,2) ?></td></tr>
<tr><td>Average Order Value</td><td><?= number_format($avg_order,2) ?></td></tr>
<tr><td>Highest Order</td><td><?= number_format($max_order,2) ?></td></tr>
<tr><td>Lowest Order</td><td><?= number_format($min_order,2) ?></td></tr>
</table>

<!-- ORDER STATUS -->
<h3>3. Order Status Breakdown</h3>
<table>
<tr><th>Status</th><th>Total Orders</th></tr>
<?php foreach($order_statuses as $row): ?>
<tr>
    <td><?= ucfirst($row['status']) ?></td>
    <td><?= $row['total'] ?></td>
</tr>
<?php endforeach; ?>
</table>

<!-- INVENTORY -->
<h3>4. Inventory Report</h3>
<table>
<tr><th>Metric</th><th>Value</th></tr>
<tr><td>Total Items</td><td><?= $total_items ?></td></tr>
<tr><td>Total Stock Available</td><td><?= $total_stock ?></td></tr>
</table>

<?php if(!empty($low_stock_items)): ?>
<h4 style="margin-top:15px;color:#dc3545;">Low Stock Items</h4>
<table>
<tr><th>Item Name</th><th>Remaining Stock</th></tr>
<?php foreach($low_stock_items as $item): ?>
<tr>
    <td><?= htmlspecialchars($item['name']) ?></td>
    <td><?= $item['quantity_in_stock'] ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p>No low-stock items.</p>
<?php endif; ?>

</div>

</body>
</html>