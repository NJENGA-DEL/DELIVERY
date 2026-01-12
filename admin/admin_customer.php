<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';

isAdmin(); // Only admin access

$admin_name = $_SESSION['name'] ?? "Admin";

try {
    // Fetch all customers
    $stmt = $conn->prepare("
        SELECT id, f_name, l_name, email, role, wallet_balance, created_at
        FROM users
        WHERE role='customer'
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Customers</title>
<link rel="stylesheet" href="dashboard.css">
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{margin-bottom:15px;color:#4b2aad;}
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
    <h2>All Customers</h2>

    <?php if(empty($customers)): ?>
        <p>No customers found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Customer ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Wallet Balance</th>
                    <th>Created At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($customers as $c): ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td><?= htmlspecialchars($c['f_name'].' '.$c['l_name']) ?></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                    <td class="wallet-balance">Ksh <?= number_format($c['wallet_balance'],2) ?></td>
                    <td><?= $c['created_at'] ?></td>
                    <td>
                        <a href="admin_customer_view.php?id=<?= $c['id'] ?>" class="button">View</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>