<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../authentication/login.php");
    exit;
}

$customer_id = $_SESSION['user_id'];
$message = "";

/* ==== FETCH PENDING ORDERS ==== */
$stmt = $conn->prepare("
    SELECT id, total, created_at
    FROM orders
    WHERE customer_id=? AND payment_status='pending'
    ORDER BY created_at DESC
");
$stmt->execute([$customer_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ==== HANDLE SANDBOX "PAYMENT" ==== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_order'])) {

    $order_id = $_POST['order_id'];
    $amount = str_replace(',', '', $_POST['amount']);
    $amount = floatval($amount);
    $phone  = $_POST['phone']; // for display only

    // Check order exists and is still pending
    $stmt = $conn->prepare("
        SELECT id FROM orders 
        WHERE id=? AND customer_id=? AND payment_status='pending'
    ");
    $stmt->execute([$order_id, $customer_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $message = "<div class='error'>Invalid order or already paid.</div>";
    } else {
        // --- Sandbox: pretend payment succeeds ---
        try {
            $conn->beginTransaction();

            // Update order payment status
            $stmt = $conn->prepare("UPDATE orders SET payment_status='paid' WHERE id=?");
            $stmt->execute([$order_id]);

            // Insert transaction record
            $stmt = $conn->prepare("
                INSERT INTO customer_transaction (customer_id, order_id, type, amount, description, created_at)
                VALUES (?, ?, 'debit', ?, ?, NOW())
            ");
            $desc = "Paid via Sandbox M-Pesa for Order #$order_id (Phone: $phone)";
            $stmt->execute([$customer_id, $order_id, $amount, $desc]);

            $conn->commit();
            $message = "<div class='success'>Payment successful! Order #$order_id is now marked as paid.</div>";

            // Refresh orders list
            $stmt = $conn->prepare("
                SELECT id, total, created_at
                FROM orders
                WHERE customer_id=? AND payment_status='pending'
                ORDER BY created_at DESC
            ");
            $stmt->execute([$customer_id]);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            $conn->rollBack();
            $message = "<div class='error'>Payment failed: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pending Payments</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{max-width:800px;margin:40px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{color:#4b2aad;margin-bottom:15px;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{padding:12px;border:1px solid #ddd;text-align:left;}
th{background:#f0f0f0;}
input,button{padding:6px 10px;border-radius:5px;}
input{width:150px;}
button{background:#6a0dad;color:white;border:none;cursor:pointer;}
button:hover{background:#520c8a;}
.success{background:#c8ffcb;padding:10px;border-radius:5px;margin-bottom:10px;}
.error{background:#ffd3d3;padding:10px;border-radius:5px;margin-bottom:10px;}
form{display:flex;gap:5px;}
</style>
</head>
<body>
<div class="container">
    <h2>Pending Payments</h2>
    <div id="message"><?php echo $message; ?></div>

    <?php if(empty($orders)): ?>
        <p>No pending payments.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Order ID</th>
                <th>Total</th>
                <th>Date</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($orders as $o): ?>
            <tr>
                <td>#<?= $o['id'] ?></td>
                <td><?= number_format($o['total'],2) ?></td>
                <td><?= $o['created_at'] ?></td>
                <td>
                    <form method="POST">
                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                        <input type="hidden" name="amount" value="<?= $o['total'] ?>">
                        <input type="text" name="phone" placeholder="2547XXXXXXXX" required>
                        <button type="submit" name="pay_order">Pay with M-Pesa (Sandbox)</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>