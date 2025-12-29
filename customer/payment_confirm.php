<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer(); // Only customers can access
$customer_id = $_SESSION['user_id'];
$message = "";

// Handle payment confirmation
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_id'])) {
    $payment_id = intval($_POST['payment_id']);

    $stmt_payment = $conn->prepare("
        SELECT p.id, p.amount, o.id AS order_id 
        FROM payments p 
        JOIN orders o ON p.order_id=o.id 
        WHERE p.id=:payment_id AND o.customer_id=:customer_id AND p.status='pending'
    ");
    $stmt_payment->bindParam(':payment_id', $payment_id);
    $stmt_payment->bindParam(':customer_id', $customer_id);
    $stmt_payment->execute();
    $payment = $stmt_payment->fetch(PDO::FETCH_ASSOC);

    if($payment) {
        $amount = floatval($payment['amount']);
        $order_id = $payment['order_id'];

        try {
            $conn->beginTransaction();

            // Update payment
            $stmt_update_payment = $conn->prepare("UPDATE payments SET status='paid', paid_at=NOW() WHERE id=:payment_id");
            $stmt_update_payment->bindParam(':payment_id', $payment_id);
            $stmt_update_payment->execute();

            // Update wallet
            $stmt_wallet = $conn->prepare("SELECT wallet_balance FROM users WHERE id=:customer_id FOR UPDATE");
            $stmt_wallet->bindParam(':customer_id', $customer_id);
            $stmt_wallet->execute();
            $wallet = $stmt_wallet->fetch(PDO::FETCH_ASSOC);
            $new_balance = floatval($wallet['wallet_balance']) + $amount;

            $stmt_wallet_update = $conn->prepare("UPDATE users SET wallet_balance=:new_balance WHERE id=:customer_id");
            $stmt_wallet_update->bindParam(':new_balance', $new_balance);
            $stmt_wallet_update->bindParam(':customer_id', $customer_id);
            $stmt_wallet_update->execute();

            // Record transaction
            $description = "Payment received for order #$order_id";
            $stmt_txn = $conn->prepare("
                INSERT INTO customer_transaction (customer_id, order_id, type, amount, description, created_at)
                VALUES (:customer_id, :order_id, 'credit', :amount, :description, NOW())
            ");
            $stmt_txn->bindParam(':customer_id', $customer_id);
            $stmt_txn->bindParam(':order_id', $order_id);
            $stmt_txn->bindParam(':amount', $amount);
            $stmt_txn->bindParam(':description', $description);
            $stmt_txn->execute();

            $conn->commit();
            $message = "Payment confirmed! Wallet balance: Ksh " . number_format($new_balance,2);

        } catch(Exception $e) {
            $conn->rollBack();
            $message = "Error confirming payment: " . $e->getMessage();
        }
    } else {
        $message = "Payment not found or already processed.";
    }
}

// Fetch pending payments
$stmt = $conn->prepare("
    SELECT p.id, o.id AS order_id, p.amount 
    FROM payments p 
    JOIN orders o ON p.order_id=o.id 
    WHERE o.customer_id=:customer_id 
      AND p.status='pending'
");
$stmt->bindParam(':customer_id', $customer_id);
$stmt->execute();
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pending Payments</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            margin: 0;
            padding: 20px;
        }

        h2 {
            color: #4b0082;
        }

        .message {
            padding: 12px 20px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: #d4edda;
            color: #155724;
            font-weight: bold;
        }

        .payments-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .payment-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 20px;
            width: 250px;
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
        }

        .payment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .payment-card p {
            margin: 0 0 10px 0;
            font-size: 16px;
        }

        .confirm-btn {
            display: inline-block;
            padding: 10px 15px;
            background: #6a0dad;
            color: white;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }

        .confirm-btn:hover {
            background: #4b0082;
        }

        .no-payments {
            font-size: 16px;
            color: #555;
        }
    </style>
</head>
<body>

<h2>Pending Payments</h2>

<?php if($message): ?>
    <div class="message"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<?php if(empty($payments)): ?>
    <p class="no-payments">No pending payments.</p>
<?php else: ?>
    <div class="payments-container">
    <?php foreach($payments as $p): ?>
        <form method="POST" class="payment-card">
            <input type="hidden" name="payment_id" value="<?php echo $p['id']; ?>">
            <p><strong>Order #<?php echo $p['order_id']; ?></strong></p>
            <p>Amount: Ksh <?php echo number_format($p['amount'],2); ?></p>
            <button type="submit" class="confirm-btn">Confirm Payment (M-Pesa)</button>
        </form>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

</body>
</html>