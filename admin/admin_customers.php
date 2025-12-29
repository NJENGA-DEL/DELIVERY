<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

// Fetch all customers
$stmt = $conn->query("SELECT id, f_name, l_name, email, wallet_balance, created_at FROM users WHERE role='customer'");
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h3>All Customers</h3>
<table border="1" cellpadding="5">
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Email</th>
    <th>Wallet Balance</th>
    <th>Joined At</th>
</tr>
<?php foreach($customers as $c): ?>
<tr>
    <td><?php echo $c['id']; ?></td>
    <td><?php echo htmlspecialchars($c['f_name'] . ' ' . $c['l_name']); ?></td>
    <td><?php echo htmlspecialchars($c['email']); ?></td>
    <td>Ksh <?php echo number_format($c['wallet_balance'],2); ?></td>
    <td><?php echo $c['created_at']; ?></td>
</tr>
<?php endforeach; ?>
</table>