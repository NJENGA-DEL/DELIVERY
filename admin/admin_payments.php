<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

// Fetch transactions
$stmt = $conn->query("
    SELECT ct.id, ct.order_id, ct.type, ct.amount, u.f_name, u.l_name, ct.created_at
    FROM customer_transaction ct
    JOIN users u ON ct.customer_id = u.id
    ORDER BY ct.created_at DESC
");
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h3>All Transactions</h3>
<table border="1" cellpadding="5">
<tr>
    <th>Transaction #</th>
    <th>Order #</th>
    <th>Customer</th>
    <th>Type</th>
    <th>Amount</th>
    <th>Date</th>
</tr>
<?php foreach($transactions as $t): ?>
<tr>
    <td><?php echo $t['id']; ?></td>
    <td><?php echo $t['order_id']; ?></td>
    <td><?php echo htmlspecialchars($t['f_name'] . ' ' . $t['l_name']); ?></td>
    <td><?php echo ucfirst($t['type']); ?></td>
    <td>Ksh <?php echo number_format($t['amount'],2); ?></td>
    <td><?php echo $t['created_at']; ?></td>
</tr>
<?php endforeach; ?>
</table>