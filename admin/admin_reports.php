<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

// Monthly orders
$stmt = $conn->query("
    SELECT DATE_FORMAT(created_at,'%Y-%m') AS month, COUNT(*) AS total_orders, SUM(total) AS total_amount
    FROM orders
    GROUP BY month
    ORDER BY month DESC
    LIMIT 6
");
$stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h3>Reports - Last 6 Months</h3>
<table border="1" cellpadding="5">
<tr>
    <th>Month</th>
    <th>Total Orders</th>
    <th>Total Amount (Ksh)</th>
</tr>
<?php foreach($stats as $s): ?>
<tr>
    <td><?php echo $s['month']; ?></td>
    <td><?php echo $s['total_orders']; ?></td>
    <td>Ksh <?php echo number_format($s['total_amount'],2); ?></td>
</tr>
<?php endforeach; ?>
</table>