<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isRider(); // Only riders can access

$rider_id = $_SESSION['user_id'];

// Fetch orders assigned to this rider and not delivered
$stmt_orders = $conn->prepare("
    SELECT o.id, o.customer_id, o.status, o.total
    FROM orders o
    JOIN deliveries d ON o.id = d.order_id
    WHERE d.rider_id = :rider_id AND o.status IN ('assigned', 'in_transit')
");
$stmt_orders->bindParam(':rider_id', $rider_id);
$stmt_orders->execute();
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Handle status update
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id']);
    $new_status = $_POST['status'];

    if(!in_array($new_status, ['in_transit','delivered'])) {
        die("Invalid status.");
    }

    // Update order status
    $stmt_update = $conn->prepare("UPDATE orders SET status=:status WHERE id=:order_id");
    $stmt_update->bindParam(':status', $new_status);
    $stmt_update->bindParam(':order_id', $order_id);
    $stmt_update->execute();

    // Insert tracking log
    $stmt_log = $conn->prepare("INSERT INTO tracking_logs (order_id, status, timestamp, remarks) VALUES (:order_id, :status, NOW(), :remarks)");
    $remarks = $new_status === 'in_transit' ? 'Order picked up' : 'Order delivered';
    $stmt_log->bindParam(':order_id', $order_id);
    $stmt_log->bindParam(':status', $new_status);
    $stmt_log->bindParam(':remarks', $remarks);
    $stmt_log->execute();

    echo "Order status updated to '$new_status'";
}
?>

<h2>Update Order Status</h2>
<form method="POST">
    <label>Select Order:</label>
    <select name="order_id" required>
        <option value="">Choose order</option>
        <?php foreach($orders as $order): ?>
            <option value="<?php echo $order['id']; ?>">
                Order #<?php echo $order['id']; ?> - Current Status: <?php echo $order['status']; ?> - Total: Ksh <?php echo number_format($order['total'],2); ?>
            </option>
        <?php endforeach; ?>
    </select><br>

    <label>Update Status:</label>
    <select name="status" required>
        <option value="in_transit">In Transit</option>
        <option value="delivered">Delivered</option>
    </select><br>

    <button type="submit">Update Status</button>
</form>