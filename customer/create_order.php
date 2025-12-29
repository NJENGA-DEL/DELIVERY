<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isCustomer();

$customer_id = $_SESSION['user_id'];
$message = "";

// Fetch available items
$stmt = $conn->query("SELECT id, name, price, quantity_in_stock FROM items WHERE quantity_in_stock > 0 ORDER BY name ASC");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch current wallet balance
$stmt_wallet = $conn->prepare("SELECT wallet_balance FROM users WHERE id=:customer_id");
$stmt_wallet->execute([':customer_id' => $customer_id]);
$wallet_balance = $stmt_wallet->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup = trim($_POST['pickup_location']);
    $delivery = trim($_POST['delivery_location']);
    $selected_items = $_POST['items'] ?? [];

    if(empty($pickup) || empty($delivery) || empty(array_filter($selected_items))) {
        $message = "<div class='error'>Pickup, delivery, and at least one item are required.</div>";
    } else {
        try {
            $conn->beginTransaction();
            $total = 0;
            $order_items = [];

            foreach($selected_items as $item_id => $quantity){
                $quantity = intval($quantity);
                if($quantity <= 0) continue;

                $stmt_item = $conn->prepare("SELECT name, price, quantity_in_stock FROM items WHERE id=:id FOR UPDATE");
                $stmt_item->execute([':id'=>$item_id]);
                $item = $stmt_item->fetch(PDO::FETCH_ASSOC);

                if(!$item) throw new Exception("Item not found.");
                if($quantity > $item['quantity_in_stock']) throw new Exception("Not enough stock for {$item['name']}.");

                $total += $item['price'] * $quantity;

                $order_items[] = [
                    'id' => $item_id,
                    'quantity' => $quantity,
                    'price' => $item['price']
                ];
            }

            if($total <= 0) throw new Exception("Select at least one item.");

            // Check wallet balance
            if($wallet_balance < $total) throw new Exception("Insufficient wallet balance.");

            // Create order
            $stmt_order = $conn->prepare("INSERT INTO orders (customer_id, pickup_location, delivery_location, package_description, status, total, created_at) VALUES (:customer_id, :pickup, :delivery, 'Multiple items order', 'pending', :total, NOW())");
            $stmt_order->execute([
                ':customer_id' => $customer_id,
                ':pickup' => $pickup,
                ':delivery' => $delivery,
                ':total' => $total
            ]);
            $order_id = $conn->lastInsertId();

            // Insert order items and reduce stock
            foreach($order_items as $oi){
                $conn->prepare("INSERT INTO order_items (order_id, item_id, quantity, price) VALUES (:order_id,:item_id,:quantity,:price)")
                    ->execute([':order_id'=>$order_id, ':item_id'=>$oi['id'], ':quantity'=>$oi['quantity'], ':price'=>$oi['price']]);

                $conn->prepare("UPDATE items SET quantity_in_stock = quantity_in_stock - :qty WHERE id=:id")
                    ->execute([':qty'=>$oi['quantity'], ':id'=>$oi['id']]);
            }

            // Update wallet
            $new_balance = $wallet_balance - $total;
            $conn->prepare("UPDATE users SET wallet_balance=:new_balance WHERE id=:customer_id")
                ->execute([':new_balance'=>$new_balance, ':customer_id'=>$customer_id]);

            // Record transaction
            $conn->prepare("INSERT INTO customer_transaction (customer_id, order_id, type, amount, description, created_at) VALUES (:customer_id,:order_id,'debit',:amount,:desc,NOW())")
                ->execute([':customer_id'=>$customer_id, ':order_id'=>$order_id, ':amount'=>$total, ':desc'=>"Order #$order_id placed"]);

            $conn->commit();

            $message = "<div class='success'>Order #$order_id created successfully! Total: KES ".number_format($total,2).". Wallet: KES ".number_format($new_balance,2)."</div>";

            // Update wallet_balance variable for live total calculation
            $wallet_balance = $new_balance;

        } catch(Exception $e){
            $conn->rollBack();
            $message = "<div class='error'>Error: ".$e->getMessage()."</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Create Order</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:80%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{margin-bottom:15px;color:#4b2aad;}
.input-group{margin-bottom:15px;}
label{font-weight:bold;}
input,select{width:100%;padding:10px;margin-top:5px;border:1px solid #ddd;border-radius:5px;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th,table td{border:1px solid #ddd;padding:8px;text-align:left;}
table th{background:#f0f0f0;}
input[type=number]{width:60px;}
button{background:#4b2aad;color:white;border:none;padding:12px 18px;border-radius:8px;cursor:pointer;font-size:16px;}
button:hover{background:#3a1e82;}
.success{background:#c8ffcb;padding:10px;border-radius:5px;margin-bottom:10px;}
.error{background:#ffd3d3;padding:10px;border-radius:5px;margin-bottom:10px;}
.total-box{margin-top:15px;font-weight:bold;font-size:18px;}
</style>
</head>
<body>

<div class="container">
<h2>Create Order</h2>
<?= $message ?>

<form method="POST" id="orderForm">
    <div class="input-group">
        <label>Pickup Location</label>
        <input type="text" name="pickup_location" required>
    </div>

    <div class="input-group">
        <label>Delivery Location</label>
        <input type="text" name="delivery_location" required>
    </div>

    <h3>Select Items</h3>
    <?php if(empty($items)): ?>
        <p>No items available.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Item Name</th><th>Price (KES)</th><th>Quantity</th></tr>
            </thead>
            <tbody>
            <?php foreach($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['name']) ?></td>
                    <td><?= number_format($item['price'],2) ?></td>
                    <td><input type="number" name="items[<?= $item['id'] ?>]" min="0" max="<?= $item['quantity_in_stock'] ?>" placeholder="0" class="qty" data-price="<?= $item['price'] ?>"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="total-box">Total: KES <span id="totalAmount">0.00</span></div>
    <?php endif; ?>

    <button type="submit">Place Order</button>
</form>
</div>

<script>
// Live total calculation
const qtyInputs = document.querySelectorAll('.qty');
const totalSpan = document.getElementById('totalAmount');

function updateTotal() {
    let total = 0;
    qtyInputs.forEach(input => {
        let qty = parseInt(input.value) || 0;
        let price = parseFloat(input.dataset.price);
        total += qty * price;
    });
    totalSpan.textContent = total.toFixed(2);
}

qtyInputs.forEach(input => input.addEventListener('input', updateTotal));
</script>

</body>
</html>