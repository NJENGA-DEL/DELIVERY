<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer();
$customer_id = $_SESSION['user_id'];
$message = "";

// Fetch all available items for selection
$stmt_items = $conn->query("SELECT id, name, price, quantity_in_stock FROM items");
$available_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $pickup = trim($_POST['pickup_location']);
    $delivery = trim($_POST['delivery_location']);
    $items = $_POST['items'] ?? []; // items[0][id], items[0][qty], etc.

    // Validate form
    if(empty($pickup) || empty($delivery) || empty($items)) {
        $message = "<div class='error'>Pickup, delivery, and at least one item are required.</div>";
    } else {
        try {
            $conn->beginTransaction();

            // Insert order first
            $stmt_order = $conn->prepare("
                INSERT INTO orders (customer_id, pickup_location, delivery_location, status, created_at)
                VALUES (:customer_id, :pickup, :delivery, 'pending', NOW())
            ");
            $stmt_order->execute([
                ':customer_id' => $customer_id,
                ':pickup' => $pickup,
                ':delivery' => $delivery
            ]);
            $order_id = $conn->lastInsertId();

            // Insert each item into order_items & calculate total
            $grand_total = 0;
            foreach($items as $itm) {
                $item_id = $itm['id'];
                $qty = $itm['quantity'];

                // Fetch item price from DB
                $stmt_price = $conn->prepare("SELECT price, quantity_in_stock FROM items WHERE id=:id");
                $stmt_price->execute([':id'=>$item_id]);
                $item_data = $stmt_price->fetch(PDO::FETCH_ASSOC);

                if(!$item_data) continue; // skip if item not found

                $price = $item_data['price'];
                $subtotal = $price * $qty;
                $grand_total += $subtotal;

                // Insert into order_items
                $stmt_item = $conn->prepare("
                    INSERT INTO order_items (order_id, item_id, quantity, price)
                    VALUES (:order_id, :item_id, :quantity, :price)
                ");
                $stmt_item->execute([
                    ':order_id' => $order_id,
                    ':item_id' => $item_id,
                    ':quantity' => $qty,
                    ':price' => $price
                ]);
            }

            // ✅ Save grand total in orders table
            $stmt_update_total = $conn->prepare("UPDATE orders SET total=:total WHERE id=:order_id");
            $stmt_update_total->execute([
                ':total' => $grand_total,
                ':order_id' => $order_id
            ]);

            $conn->commit();

            $message = "<div class='success'>Order #$order_id placed successfully! Grand Total: Ksh ".number_format($grand_total,2)."<br>
                        <button onclick='goDashboard()'>Go to Dashboard</button></div>
                        <script>
                        function goDashboard(){ window.location.href='customer_dashboard.php'; }
                        setTimeout(()=>{ window.location.href='customer_dashboard.php'; }, 5000);
                        </script>";

        } catch(Exception $e) {
            $conn->rollBack();
            $message = "<div class='error'>Error: ".$e->getMessage()."</div>";
        }
    }
}
?>

<!-- HTML Form -->
<div class="container">
    <h2>Create Order</h2>
    <div id="message"><?= $message ?></div>

    <form id="orderForm" method="POST">
        <div class="input-group">
            <label>Pickup Location</label>
            <input type="text" name="pickup_location" required>
        </div>

        <div class="input-group">
            <label>Delivery Location</label>
            <input type="text" name="delivery_location" required>
        </div>

        <h3>Items</h3>
        <table id="itemsTable">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Price per Unit</th>
                    <th>Available Stock</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <select name="items[0][id]" class="item-select" required>
                            <option value="">--Select Item--</option>
                            <?php foreach($available_items as $itm): ?>
                                <option value="<?= $itm['id'] ?>" data-price="<?= $itm['price'] ?>" data-stock="<?= $itm['quantity_in_stock'] ?>">
                                    <?= htmlspecialchars($itm['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input type="number" name="items[0][quantity]" min="1" value="1" required></td>
                    <td class="price-cell">0</td>
                    <td class="stock-cell">0</td>
                </tr>
            </tbody>
        </table>
        <button type="button" id="addItemBtn">Add Item</button>
        <br><br>
        <button type="submit">Place Order</button>
    </form>
</div>

<script>
// JS: update price/stock on item select
function updateRow(row){
    const select = row.querySelector('.item-select');
    const priceCell = row.querySelector('.price-cell');
    const stockCell = row.querySelector('.stock-cell');

    const selected = select.options[select.selectedIndex];
    priceCell.textContent = selected.dataset.price || 0;
    stockCell.textContent = selected.dataset.stock || 0;
}

// Add row dynamically
let itemIndex = 1;
document.getElementById('addItemBtn').addEventListener('click', ()=>{
    const table = document.getElementById('itemsTable').getElementsByTagName('tbody')[0];
    const row = table.insertRow();
    row.innerHTML = `
        <td>
            <select name="items[${itemIndex}][id]" class="item-select" required>
                <option value="">--Select Item--</option>
                <?php foreach($available_items as $itm): ?>
                    <option value="<?= $itm['id'] ?>" data-price="<?= $itm['price'] ?>" data-stock="<?= $itm['quantity_in_stock'] ?>">
                        <?= htmlspecialchars($itm['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" name="items[${itemIndex}][quantity]" min="1" value="1" required></td>
        <td class="price-cell">0</td>
        <td class="stock-cell">0</td>
    `;
    const select = row.querySelector('.item-select');
    select.addEventListener('change', ()=>updateRow(row));
    itemIndex++;
});

// Initial row event
document.querySelectorAll('.item-select').forEach(sel=>{
    sel.addEventListener('change', e=>{
        const row = e.target.closest('tr');
        updateRow(row);
    });
});
</script>

<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:80%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2{margin-bottom:15px;color:#4b2aad;}
.input-group{margin-bottom:15px;}
label{font-weight:bold;}
input, select, button{width:100%;padding:10px;margin-top:5px;border:1px solid #ddd;border-radius:5px;}
button{background:#4b2aad;color:white;border:none;padding:12px 18px;border-radius:8px;cursor:pointer;font-size:16px;}
button:hover{background:#3a1e82;}
.success{background:#c8ffcb;padding:10px;border-radius:5px;margin-bottom:10px;text-align:center;}
.error{background:#ffd3d3;padding:10px;border-radius:5px;margin-bottom:10px;text-align:center;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:8px;text-align:left;}
table th{background:#f0f0f0;}
input[type=number]{width:60px;}
.price-cell, .stock-cell{text-align:center;}
</style>