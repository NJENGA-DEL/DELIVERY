<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

if(!isset($_GET['id'])) die("Order ID required");

$id = $_GET['id'];
$stmt = $conn->prepare("
    SELECT o.*, u.f_name, u.l_name, u.email
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.id=:id
");
$stmt->execute([':id'=>$id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$order) die("Order not found");
?>

<h2>Order Details #<?php echo $order['id']; ?></h2>
<p><strong>Customer:</strong> <?php echo htmlspecialchars($order['f_name']." ".$order['l_name']); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
<p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
<p><strong>Total:</strong> Ksh <?php echo number_format($order['total'],2); ?></p>
<p><strong>Created At:</strong> <?php echo $order['created_at']; ?></p>

<h3>Items in Order</h3>
<?php
$stmt_items = $conn->prepare("
    SELECT oi.*, i.name
    FROM order_items oi
    JOIN items i ON oi.item_id = i.id
    WHERE oi.order_id=:order_id
");
$stmt_items->execute([':order_id'=>$id]);
$items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
?>
<?php if($items): ?>
<table border="1" cellpadding="5">
<tr><th>Item</th><th>Qty</th><th>Price</th></tr>
<?php foreach($items as $it): ?>
<tr>
    <td><?php echo htmlspecialchars($it['name']); ?></td>
    <td><?php echo $it['quantity']; ?></td>
    <td>Ksh <?php echo number_format($it['price'],2); ?></td>
</tr>
<?php endforeach; ?>
</table>
<?php else: ?>
<p>No items in this order.</p>
<?php endif; ?>