<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'rider') {
    header("Location: ../authentication/login.php");
    exit;
}

$rider_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? "Rider";

// Fetch assigned orders
$stmt = $conn->prepare("
    SELECT o.id, o.customer_id, o.status, o.total, o.created_at,
           u.f_name, u.l_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.rider_id=?
    ORDER BY o.created_at DESC
");
$stmt->execute([$rider_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rider Tracking</title>
<style>
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #ddd;padding:10px;text-align:left;}
th{background:#f0f0f0;}
select,button{padding:6px 10px;border-radius:5px;}
button{background:#6a0dad;color:#fff;border:none;cursor:pointer;}
button:hover{background:#4b0082;}
#message{margin-bottom:15px;padding:10px;border-radius:5px;display:none;}
#message.success{background:#c8ffcb;color:#006400;}
#message.error{background:#ffd3d3;color:#800000;}
</style>
</head>
<body>

<h2>Assigned Orders</h2>
<div id="message"></div>

<?php if(empty($orders)): ?>
    <p>No orders assigned yet.</p>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Customer</th>
            <th>Status</th>
            <th>Total</th>
            <th>Created At</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($orders as $o): ?>
        <tr id="order-row-<?= $o['id'] ?>">
            <td><?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['f_name'].' '.$o['l_name']) ?></td>
            <td id="status-<?= $o['id'] ?>"><?= ucfirst($o['status']) ?></td>
            <td>KES <?= number_format($o['total'],2) ?></td>
            <td><?= $o['created_at'] ?></td>
            <td>
                <select data-order="<?= $o['id'] ?>" class="status-select">
                    <option value="">--Update Status--</option>
                    <?php
                    $statuses = ['pending','in-progress','delivered'];
                    foreach($statuses as $s) {
                        $selected = ($s==$o['status']) ? 'selected' : '';
                        echo "<option value='$s' $selected>$s</option>";
                    }
                    ?>
                </select>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<script>
// Listen for changes on any status select
document.querySelectorAll('.status-select').forEach(select => {
    select.addEventListener('change', function(){
        const orderId = this.dataset.order;
        const newStatus = this.value;
        if(!newStatus) return;

        fetch('update_order_status.php', {
            method:'POST',
            headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:`order_id=${orderId}&status=${newStatus}`
        })
        .then(res => res.json())
        .then(data => {
            const msg = document.getElementById('message');
            msg.style.display='block';
            if(data.status==='success'){
                msg.className='success';
                msg.innerText = data.message;
                document.getElementById('status-'+orderId).innerText = newStatus.charAt(0).toUpperCase()+newStatus.slice(1);
            } else {
                msg.className='error';
                msg.innerText = data.message;
            }
            // Hide message after 3s
            setTimeout(()=>{msg.style.display='none'},3000);
        })
        .catch(err=>{
            const msg = document.getElementById('message');
            msg.style.display='block';
            msg.className='error';
            msg.innerText = "AJAX error: "+err;
            setTimeout(()=>{msg.style.display='none'},3000);
        });
    });
});
</script>

</body>
</html>