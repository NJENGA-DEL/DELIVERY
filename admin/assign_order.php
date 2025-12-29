<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin(); // Only admin can assign

// Fetch orders that are pending (not yet assigned)
$stmt_orders = $conn->query("SELECT id, customer_id, total, status FROM orders WHERE status='pending'");
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

// Fetch available riders (riders without pending/in-transit orders)
$stmt_riders = $conn->query("
    SELECT u.id, u.f_name, u.l_name
    FROM users u
    WHERE u.role='rider' 
      AND u.id NOT IN (
          SELECT rider_id FROM deliveries d
          JOIN orders o ON d.order_id = o.id
          WHERE o.status IN ('assigned','in_transit')
      )
");
$riders = $stmt_riders->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id']);
    $rider_id = intval($_POST['rider_id']);

    if(!$order_id || !$rider_id) {
        die("Order and rider selection required.");
    }

    // Assign rider
    $stmt_assign = $conn->prepare("INSERT INTO deliveries (order_id, rider_id) VALUES (:order_id, :rider_id)");
    $stmt_assign->bindParam(':order_id', $order_id);
    $stmt_assign->bindParam(':rider_id', $rider_id);
    $stmt_assign->execute();

    // Update order status
    $stmt_update = $conn->prepare("UPDATE orders SET status='assigned' WHERE id=:order_id");
    $stmt_update->bindParam(':order_id', $order_id);
    $stmt_update->execute();

    echo "Rider assigned successfully!";
}
?>

<h2>Assign Rider to Order</h2>
<form method="POST">
    <label>Pending Orders:</label>
    <select name="order_id" required>
        <option value="">Select order</option>
        <?php foreach($orders as $order): ?>
            <option value="<?php echo $order['id']; ?>">
                Order #<?php echo $order['id']; ?> - Total: Ksh <?php echo number_format($order['total'],2); ?>
            </option>
        <?php endforeach; ?>
    </select><br>

    <label>Available Riders:</label>
    <select name="rider_id" required>
        <option value="">Select rider</option>
        <?php foreach($riders as $rider): ?>
            <option value="<?php echo $rider['id']; ?>">
                <?php echo htmlspecialchars($rider['f_name'] . ' ' . $rider['l_name']); ?>
            </option>
        <?php endforeach; ?>
    </select><br>

    <button type="submit">Assign Rider</button>
</form>