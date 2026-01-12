<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';
isAdmin();

$order_id = $_GET['id'] ?? null;
if(!$order_id) die("Order ID not specified.");

$message = "";

// Handle accept order
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_order'])) {
    try {
        // Fetch order & customer
        $stmt = $conn->prepare("
            SELECT o.*, u.f_name, u.l_name 
            FROM orders o 
            JOIN users u ON o.customer_id = u.id 
            WHERE o.id=:id
        ");
        $stmt->execute([':id' => $order_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if($order && $order['status'] === 'pending') {

            // Begin transaction
            $conn->beginTransaction();

            // Update order status
            $stmt_update = $conn->prepare("UPDATE orders SET status='accepted', payment_notified=1 WHERE id=:id");
            $stmt_update->execute([':id' => $order_id]);

            // Fetch order items for inventory deduction
            $stmt_items = $conn->prepare("
                SELECT oi.item_id, oi.quantity, i.quantity_in_stock
                FROM order_items oi
                JOIN items i ON oi.item_id = i.id
                WHERE oi.order_id=:order_id
            ");
            $stmt_items->execute([':order_id' => $order_id]);
            $order_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

            // Deduct inventory quantities
            foreach($order_items as $item){
                $new_qty = $item['quantity_in_stock'] - $item['quantity'];
                if($new_qty < 0){
                    throw new Exception("Not enough stock for item ID ".$item['item_id']);
                }
                $stmt_update_item = $conn->prepare("UPDATE items SET quantity_in_stock=:qty WHERE id=:id");
                $stmt_update_item->execute([
                    ':qty' => $new_qty,
                    ':id'  => $item['item_id']
                ]);
            }

            // Insert notification for customer
            $notification_msg = "Your order #{$order_id} has been accepted by the admin and is awaiting delivery.";
            $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (:user_id, :message)");
            $stmt_notify->execute([
                ':user_id' => $order['customer_id'],
                ':message' => $notification_msg
            ]);

            // Commit transaction
            $conn->commit();

            $message = "<div class='success'>Order accepted, inventory updated, and customer notified!</div>";
        }

    } catch(Exception $e) {
        $conn->rollBack();
        $message = "<div class='error'>Error: ".$e->getMessage()."</div>";
    }
}

// Fetch order & customer
$stmt = $conn->prepare("
    SELECT o.*, u.f_name, u.l_name, u.wallet_balance
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.id=:id
");
$stmt->execute([':id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$order) die("Order not found.");

// Fetch order items
$stmt_items = $conn->prepare("
    SELECT oi.*, i.name AS item_name, i.price AS item_price
    FROM order_items oi
    JOIN items i ON oi.item_id = i.id
    WHERE oi.order_id=:order_id
");
$stmt_items->execute([':order_id' => $order_id]);
$order_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$sub_total = 0;
foreach($order_items as $item){
    $sub_total += $item['quantity'] * $item['item_price'];
}
$grand_total = $sub_total + $order['wallet_balance'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order View #<?php echo $order_id; ?></title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{margin-bottom:15px;color:#4b2aad;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:8px;text-align:left;}
table th{background:#f0f0f0;}
button{background:#4b2aad;color:white;border:none;padding:10px 15px;border-radius:6px;cursor:pointer;font-size:16px;margin-top:10px;}
button:hover{background:#3a1e82;}
.success{background:#c8ffcb;padding:10px;border-radius:5px;margin-bottom:10px;text-align:center;}
.error{background:#ffd3d3;padding:10px;border-radius:5px;margin-bottom:10px;text-align:center;}
</style>
</head>
<body>

<div class="container">
    <h2>Order #<?php echo $order_id; ?></h2>

    <div id="message"><?php echo $message; ?></div>

    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['f_name'].' '.$order['l_name']); ?></p>
    <p><strong>Wallet Balance:</strong> Ksh <?php echo number_format($order['wallet_balance'],2); ?></p>
    <p><strong>Status:</strong> <?php echo ucfirst($order['status']); ?></p>
    <p><strong>Pickup:</strong> <?php echo htmlspecialchars($order['pickup_location']); ?></p>
    <p><strong>Delivery:</strong> <?php echo htmlspecialchars($order['delivery_location']); ?></p>

    <h3>Items in Order</h3>
    <table>
        <tr>
            <th>Item ID</th>
            <th>Name</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>
        <?php foreach($order_items as $item): ?>
        <tr>
            <td><?php echo $item['item_id']; ?></td>
            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
            <td>Ksh <?php echo number_format($item['item_price'],2); ?></td>
            <td><?php echo $item['quantity']; ?></td>
            <td>Ksh <?php echo number_format($item['quantity']*$item['item_price'],2); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h3>Totals</h3>
    <p><strong>Sub Total:</strong> Ksh <?php echo number_format($sub_total,2); ?></p>
    <p><strong>Grand Total (including wallet):</strong> Ksh <?php echo number_format($grand_total,2); ?></p>

    <?php if($order['status'] === 'pending' && !$order['payment_notified']): ?>
    <form method="POST">
        <button type="submit" name="accept_order">Accept Order</button>
    </form>
    <?php endif; ?>

</div>

</body>
</html>