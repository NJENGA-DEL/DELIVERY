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

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>All Transactions</title>
<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6fb;
    margin: 0;
    padding: 0;
}
.container {
    max-width: 1000px;
    margin: 40px auto;
    background: #fff;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.08);
}
h3 {
    color: #4b2aad;
    margin-bottom: 20px;
}
table {
    width: 100%;
    border-collapse: collapse;
}
table th, table td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}
table th {
    background: #f0f0f0;
    color: #333;
}
table tr:hover {
    background: #f9f4ff;
}
.success { color: green; }
.error { color: red; }
</style>
</head>
<body>
<div class="container">
    <h3>All Transactions</h3>
    <?php if(empty($transactions)): ?>
        <p>No transactions found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Transaction #</th>
                <th>Order #</th>
                <th>Customer</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($transactions as $t): ?>
            <tr>
                <td><?= $t['id'] ?></td>
                <td>#<?= $t['order_id'] ?></td>
                <td><?= htmlspecialchars($t['f_name'] . ' ' . $t['l_name']) ?></td>
                <td><?= ucfirst($t['type']) ?></td>
                <td>Ksh <?= number_format($t['amount'],2) ?></td>
                <td><?= $t['created_at'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>