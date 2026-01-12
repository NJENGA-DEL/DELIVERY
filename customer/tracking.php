<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer(); // Ensure only customers can access

$customer_id = $_SESSION['user_id'];

// Fetch customer orders including total
$stmt_orders = $conn->prepare("
    SELECT id, status, total, created_at 
    FROM orders 
    WHERE customer_id = :customer_id 
    ORDER BY created_at DESC
");
$stmt_orders->bindParam(':customer_id', $customer_id);
$stmt_orders->execute();
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Helper function to assign colors based on status
function statusColor($status) {
    return match($status) {
        'pending' => '#f0ad4e', 
        'assigned' => '#5bc0de',
        'in_transit' => '#0275d8',
        'delivered' => '#5cb85c',
        'cancelled' => '#d9534f',
        default => '#777'
    };
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Order Tracking</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f6fb;
            padding: 30px;
        }

        h2 {
            color: #4b0082;
            margin-bottom: 25px;
        }

        .order-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            padding: 20px;
            margin-bottom: 25px;
            transition: transform 0.3s;
        }

        .order-card:hover {
            transform: translateY(-5px);
        }

        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .order-header h3 {
            margin: 0;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 12px;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }

        .order-total {
            font-weight: bold;
            color: #4b0082;
        }

        .timeline {
            list-style: none;
            padding-left: 0;
            border-left: 3px solid #ddd;
            margin-left: 10px;
        }

        .timeline li {
            position: relative;
            padding: 10px 15px;
            margin-bottom: 10px;
            background: #f8f8f8;
            border-radius: 8px;
        }

        .timeline li::before {
            content: '';
            position: absolute;
            left: -9px;
            top: 12px;
            width: 15px;
            height: 15px;
            background: #4b0082;
            border-radius: 50%;
        }

        .timestamp {
            font-size: 12px;
            color: #777;
            margin-bottom: 5px;
        }

        .remarks {
            font-size: 14px;
        }

        .no-orders {
            color: #555;
            font-size: 16px;
        }
    </style>
</head>
<body>

<h2>Order Tracking</h2>

<?php if(empty($orders)): ?>
    <p class="no-orders">No orders found.</p>
<?php else: ?>
    <?php foreach($orders as $order): ?>
        <div class="order-card">
            <div class="order-header">
                <h3>Order #<?php echo $order['id']; ?></h3>
                <span class="status-badge" style="background: <?php echo statusColor($order['status']); ?>;">
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>
            <p class="order-total">Total: Ksh <?php echo number_format($order['total'],2); ?></p>
            <p>Created at: <?php echo $order['created_at']; ?></p>

            <?php
            $stmt_logs = $conn->prepare("SELECT status, timestamp, remarks FROM tracking_logs WHERE order_id=:order_id ORDER BY timestamp ASC");
            $stmt_logs->bindParam(':order_id', $order['id']);
            $stmt_logs->execute();
            $logs = $stmt_logs->fetchAll(PDO::FETCH_ASSOC);
            ?>

            <?php if(!empty($logs)): ?>
                <ul class="timeline">
                    <?php foreach($logs as $log): ?>
                        <li>
                            <div class="timestamp"><?php echo $log['timestamp']; ?> - <?php echo ucfirst($log['status']); ?></div>
                            <div class="remarks"><?php echo htmlspecialchars($log['remarks']); ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p>No tracking updates yet.</p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

</body>
</html>