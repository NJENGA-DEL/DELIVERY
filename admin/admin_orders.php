<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

// Fetch all orders
$stmt = $conn->query("
    SELECT o.id, o.pickup_location, o.delivery_location, o.package_description, o.status, o.total, u.f_name, u.l_name, o.created_at
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    ORDER BY o.created_at DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h3>All Orders</h3>
<table border="1" cellpadding="5">
<tr>
    <th>Order #</th>
    <th>Customer</th>
    <th>Pickup</th>
    <th>Delivery</th>
    <th>Description</th>
    <th>Status</th>
    <th>Total (Ksh)</th>
    <th>Date</th>
</tr>
<?php foreach($orders as $o): ?>
<tr>
    <td><?php echo $o['id']; ?></td>
    <td><?php echo htmlspecialchars($o['f_name'] . ' ' . $o['l_name']); ?></td>
    <td><?php echo htmlspecialchars($o['pickup_location']); ?></td>
    <td><?php echo htmlspecialchars($o['delivery_location']); ?></td>
    <td><?php echo htmlspecialchars($o['package_description']); ?></td>
    <td><?php echo $o['status']; ?></td>
    <td><?php echo number_format($o['total'],2); ?></td>
    <td><?php echo $o['created_at']; ?></td>
</tr>
<?php endforeach; ?>
</table>