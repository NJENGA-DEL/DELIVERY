<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'rider') {
    header("Location: ../authentication/login.php");
    exit;
}

$rider_id = $_SESSION['user_id'];
$name     = $_SESSION['name'] ?? "Rider";

/* ===== NOTIFICATIONS ===== */
$stmt = $conn->prepare("SELECT * FROM rider_notifications WHERE rider_id=? AND is_seen=0 ORDER BY created_at DESC");
$stmt->execute([$rider_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
$unseen_count = count($notifications);

/* ===== FETCH ORDERS ===== */
$stmt = $conn->prepare("
    SELECT o.id, o.status, o.total, o.created_at,
           u.f_name, u.l_name
    FROM orders o
    JOIN users u ON o.customer_id = u.id
    WHERE o.rider_id = ?
    ORDER BY o.created_at DESC
");
$stmt->execute([$rider_id]);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Orders</title>
<link rel="stylesheet" href="dashboard_rider.css">
<style>
/* Table styles */
table {width:100%; border-collapse:collapse; margin-top:20px;}
th, td {padding:12px; border:1px solid #ddd; text-align:left;}
th {background:#f0f0f0;}
.status {font-weight:bold;}

/* Buttons */
button {padding:6px 12px; border:none; border-radius:5px; cursor:pointer;}
.view-btn {background:#4b2aad; color:white;}
.view-btn:hover {background:#3a1e82;}
.update-btn {background:#6a0dad; color:white;}
.update-btn:hover {background:#520c8a;}

/* Inline form */
.inline-form {display:flex; gap:5px; align-items:center; margin:0;}
</style>
</head>
<body>

<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <h2 class="logo">Rider Panel</h2>
        <ul class="menu">
            <li><a href="rider_dashboard.php">Dashboard</a></li>
            <li class="active"><a href="my_order.php">My Orders</a></li>
            <li><a href="rider_tracking.php">Tracking</a></li>
        </ul>
        <div class="logout"><a href="../authentication/logout.php">Logout</a></div>
    </aside>

    <!-- Main content -->
    <main class="main">
        <header class="topbar" style="display:flex;align-items:center;gap:15px;">
            <h3>Welcome, <?= htmlspecialchars($name) ?> 👋</h3>
            <div style="margin-left:auto; position:relative;">
                <div id="notification-icon" class="notification-icon" onclick="toggleNotifications()">🔔
                    <?php if($unseen_count>0): ?><span id="notification-badge" class="badge"><?= $unseen_count ?></span><?php endif; ?>
                </div>
                <div id="notification-dropdown" class="notification-dropdown">
                    <?php if($unseen_count>0): ?>
                        <?php foreach($notifications as $n): ?><p>🟢 <?= htmlspecialchars($n['message']) ?></p><?php endforeach; ?>
                    <?php else: ?><p>No new notifications.</p><?php endif; ?>
                </div>
            </div>
        </header>

        <div class="container">
            <h2>My Assigned Orders</h2>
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
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($orders as $o): ?>
                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['f_name'].' '.$o['l_name']) ?></td>
                        <td class="status"><?= ucfirst($o['status']) ?></td>
                        <td>KES <?= number_format($o['total'],2) ?></td>
                        <td><?= $o['created_at'] ?></td>
                        <td>
                            <div class="inline-form">
                                <!-- VIEW BUTTON -->
                                <button class="view-btn" onclick="location.href='rider_view_order.php?id=<?= $o['id'] ?>'">View</button>

                                <?php if($o['status'] !== 'delivered'): ?>
                                <form method="POST" action="update_order_status.php" style="margin:0;">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" required>
                                        <option value="in-progress">In Progress</option>
                                        <option value="delivered">Delivered</option>
                                    </select>
                                    <button type="submit" class="update-btn">Save</button>
                                </form>
                                <?php else: ?>
                                    <span style="color:green;font-weight:bold;">✔ Completed</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
function toggleNotifications() {
    const dropdown = document.getElementById('notification-dropdown');
    dropdown.style.display = dropdown.style.display==='block'?'none':'block';
    if(dropdown.style.display==='block'){
        const badge = document.getElementById('notification-badge'); if(badge) badge.style.display='none';
        window.location.href="?mark_seen=1";
    }
}
document.addEventListener('click', function(event){
    const icon = document.getElementById('notification-icon');
    const dropdown = document.getElementById('notification-dropdown');
    if(!icon.contains(event.target) && !dropdown.contains(event.target)){
        dropdown.style.display='none';
    }
});
</script>

</body>
</html>