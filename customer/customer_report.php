<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer();
$customer_id = $_SESSION['user_id'];

// Wallet balance
$stmt_wallet = $conn->prepare("SELECT wallet_balance FROM users WHERE id=:customer_id");
$stmt_wallet->bindParam(':customer_id', $customer_id);
$stmt_wallet->execute();
$wallet_balance = $stmt_wallet->fetch(PDO::FETCH_ASSOC)['wallet_balance'];

// Orders & Transactions
$stmt_orders = $conn->prepare("SELECT id, pickup_location, delivery_location, package_description, status, created_at FROM orders WHERE customer_id=:customer_id ORDER BY created_at DESC");
$stmt_orders->bindParam(':customer_id', $customer_id);
$stmt_orders->execute();
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

$stmt_txn = $conn->prepare("SELECT order_id, type, amount, description, created_at FROM customer_transaction WHERE customer_id=:customer_id ORDER BY created_at DESC");
$stmt_txn->bindParam(':customer_id', $customer_id);
$stmt_txn->execute();
$transactions = $stmt_txn->fetchAll(PDO::FETCH_ASSOC);

// Stats for last 6 months
$stmt_stats = $conn->prepare("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS total_orders, SUM(total) AS total_amount
    FROM orders
    WHERE customer_id=:customer_id AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$stmt_stats->bindParam(':customer_id', $customer_id);
$stmt_stats->execute();
$orders_stats = $stmt_stats->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for bar graph
$max_orders = $max_amount = 1;
foreach($orders_stats as $o){
    if($o['total_orders'] > $max_orders) $max_orders = $o['total_orders'];
    if($o['total_amount'] > $max_amount) $max_amount = $o['total_amount'];
}
?>

<style>
.report-section { margin-bottom: 40px; font-family: Arial, sans-serif; }
.report-section h2 { color: #4b0082; margin-bottom: 10px; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
table th, table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
table th { background: #6a0dad; color: white; }
.positive { color: green; font-weight: bold; }
.negative { color: red; font-weight: bold; }

/* Graph styling */
.graph { display: flex; align-items: flex-end; height: 200px; gap: 10px; padding: 20px 0; border-left:1px solid #333; border-bottom:1px solid #333; }
.bar { width: 40px; display: flex; flex-direction: column-reverse; justify-content: flex-start; align-items: center; }
.bar span { display:block; width:100%; text-align:center; margin-top:5px; font-size:12px; }
.bar-orders { background:#007bff; }
.bar-amount { background:#28a745; }
</style>

<div class="report-section">
    <h2>Wallet Balance</h2>
    <p class="<?php echo $wallet_balance >=0 ? 'positive' : 'negative'; ?>">Ksh <?php echo number_format($wallet_balance,2); ?></p>
</div>

<div class="report-section">
    <h2>Orders in the Last 6 Months</h2>
    <?php if(empty($orders_stats)): ?>
        <p>No order data for the last 6 months.</p>
    <?php else: ?>
        <div class="graph">
            <?php foreach($orders_stats as $o): 
                $order_height = ($o['total_orders']/$max_orders)*150; 
                $amount_height = ($o['total_amount']/$max_amount)*150;
            ?>
                <div class="bar">
                    <div class="bar-orders" style="height:<?php echo $order_height;?>px;"></div>
                    <div class="bar-amount" style="height:<?php echo $amount_height;?>px;"></div>
                    <span><?php echo $o['month']; ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <p><span style="background:#007bff;padding:2px 6px;color:white;">Orders</span> <span style="background:#28a745;padding:2px 6px;color:white;">Amount (KES)</span></p>
    <?php endif; ?>
</div>

<div class="report-section">
    <h2>My Orders</h2>
    <?php if(empty($orders)): ?>
        <p>No orders yet.</p>
    <?php else: ?>
        <table>
            <tr><th>Order #</th><th>Pickup</th><th>Delivery</th><th>Description</th><th>Status</th><th>Created At</th></tr>
            <?php foreach($orders as $o): ?>
                <tr>
                    <td><?php echo $o['id']; ?></td>
                    <td><?php echo htmlspecialchars($o['pickup_location']); ?></td>
                    <td><?php echo htmlspecialchars($o['delivery_location']); ?></td>
                    <td><?php echo htmlspecialchars($o['package_description']); ?></td>
                    <td><?php echo $o['status']; ?></td>
                    <td><?php echo $o['created_at']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<div class="report-section">
    <h2>My Transactions</h2>
    <?php if(empty($transactions)): ?>
        <p>No transactions yet.</p>
    <?php else: ?>
        <table>
            <tr><th>Order #</th><th>Type</th><th>Amount</th><th>Description</th><th>Date</th></tr>
            <?php foreach($transactions as $t): ?>
                <tr>
                    <td><?php echo $t['order_id']; ?></td>
                    <td><?php echo ucfirst($t['type']); ?></td>
                    <td class="<?php echo $t['type']=='credit'?'positive':'negative'; ?>">Ksh <?php echo number_format($t['amount'],2); ?></td>
                    <td><?php echo htmlspecialchars($t['description']); ?></td>
                    <td><?php echo $t['created_at']; ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>