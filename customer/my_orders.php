<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer(); // Ensure only customers access this page
$customer_id = $_SESSION['user_id'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Orders</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{margin-bottom:20px;color:#4b0082;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f0f0f0;}
.status-badge{padding:5px 10px;border-radius:5px;color:white;font-weight:bold;}
.status-pending{background:#f0ad4e;}
.status-accepted{background:#5bc0de;}
.status-delivered{background:#5cb85c;}
.status-cancelled{background:#d9534f;}
.item-table{width:90%;margin:10px 0 20px 0;}
.item-table th, .item-table td{border:1px solid #ddd;padding:6px;text-align:left;font-size:14px;}
.item-table th{background:#e8e8e8;}
</style>
</head>
<body>

<div class="container">
<h2>My Orders</h2>

<?php
// Fetch all customer orders
$stmt_orders = $conn->prepare("SELECT * FROM orders WHERE customer_id=:cid ORDER BY created_at DESC");
$stmt_orders->execute([':cid'=>$customer_id]);
$orders = $stmt_orders->fetchAll(PDO::FETCH_ASSOC);

if(empty($orders)){
    echo "<p>No orders found.</p>";
} else {
    foreach($orders as $order){
        // Status badge
        $statusClass = match($order['status']){
            'pending' => 'status-pending',
            'accepted' => 'status-accepted',
            'delivered' => 'status-delivered',
            'cancelled' => 'status-cancelled',
            default => ''
        };

        echo "<div style='margin-bottom:30px;'>";
        echo "<h3>Order #{$order['id']} <span class='status-badge {$statusClass}'>".ucfirst($order['status'])."</span></h3>";
        echo "<p><strong>Pickup:</strong> {$order['pickup_location']} | <strong>Delivery:</strong> {$order['delivery_location']}</p>";
        echo "<p><strong>Created at:</strong> {$order['created_at']} | <strong>Grand Total:</strong> Ksh ".number_format($order['total'],2)."</p>";

        // Fetch order items
        $stmt_items = $conn->prepare("
            SELECT oi.quantity, oi.price, i.name AS item_name
            FROM order_items oi
            JOIN items i ON oi.item_id=i.id
            WHERE oi.order_id=:oid
        ");
        $stmt_items->execute([':oid'=>$order['id']]);
        $items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

        if($items){
            echo "<table class='item-table'>";
            echo "<thead><tr><th>Item Name</th><th>Quantity</th><th>Unit Price</th><th>Subtotal</th></tr></thead>";
            echo "<tbody>";
            foreach($items as $itm){
                $subtotal = $itm['quantity'] * $itm['price'];
                echo "<tr>";
                echo "<td>".htmlspecialchars($itm['item_name'])."</td>";
                echo "<td>{$itm['quantity']}</td>";
                echo "<td>Ksh ".number_format($itm['price'],2)."</td>";
                echo "<td>Ksh ".number_format($subtotal,2)."</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p>No items found for this order.</p>";
        }

        echo "</div><hr>";
    }
}
?>

</div>

</body>
</html>