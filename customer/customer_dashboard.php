<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../authentication/login.php");
    exit;
}

$customer_id = $_SESSION['user_id'];
$name   = $_SESSION['name'] ?? "Customer";
$wallet = $_SESSION['wallet_balance'] ?? 0;

/* ===== DASHBOARD STATS ===== */
$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=?");
$stmt->execute([$customer_id]);
$total_orders = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status='delivered'");
$stmt->execute([$customer_id]);
$delivered_orders = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status IN ('pending','accepted')");
$stmt->execute([$customer_id]);
$active_orders = $stmt->fetchColumn();

/* ===== ACCEPTED ORDERS ===== */
$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE customer_id=? AND status='accepted'");
$stmt->execute([$customer_id]);
$accepted_orders = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Dashboard</title>
<link rel="stylesheet" href="dashboard.css">
<style>
/* Cards text styling */
.card.purple, .card.blue, .card.green, .card.orange {
    color: white;
    text-align: center;
}
.menu li.active {
    background: white;
    color: #4b0082;
}

/* Notification dropdown */
.notification-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 36px;
    width: 260px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    padding: 10px;
    z-index: 999;
    font-size: 14px;
    color: #333;
}

/* Notification icon */
.notification-icon {
    position: relative;
    font-size: 24px;
    cursor: pointer;
}

/* Badge */
.badge {
    position: absolute;
    top: -6px;
    right: -8px;
    background: red;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 12px;
}
</style>
</head>
<body>

<div class="dashboard">

    <!-- Sidebar -->
    <aside class="sidebar">
        <h2 class="logo">Delivery</h2>

        <ul class="menu">
            <li class="active"><a href="customer_dashboard.php" style="color:inherit;text-decoration:none;">Dashboard</a></li>
            <li><a href="create_order.php" style="color:inherit;text-decoration:none;">Create Order</a></li>
            <li><a href="my_orders.php" style="color:inherit;text-decoration:none;">My Orders</a></li>
            <li><a href="payment_confirm.php" style="color:inherit;text-decoration:none;">Payments</a></li>
            <li><a href="tracking.php" style="color:inherit;text-decoration:none;">Tracking</a></li>
            <li><a href="customer_report.php" style="color:inherit;text-decoration:none;">Reports</a></li>
        </ul>

        <div class="logout">
            <a href="../authentication/logout.php">Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main">
        <header class="topbar" style="display:flex; align-items:center; gap:15px;">
            <h3>Welcome, <?php echo htmlspecialchars($name); ?> 👋</h3>

            <!-- Notification Icon Rightmost -->
            <div style="margin-left:auto; position:relative;">
                <div id="notification-icon" class="notification-icon" onclick="toggleNotifications()">
                    💬
                    <?php if($accepted_orders > 0): ?>
                        <span id="notification-badge" class="badge"><?php echo $accepted_orders; ?></span>
                    <?php endif; ?>
                </div>

                <!-- Dropdown -->
                <div id="notification-dropdown" class="notification-dropdown">
                    <?php if($accepted_orders > 0): ?>
                        <p>✅ You have <strong><?php echo $accepted_orders; ?></strong> accepted order(s). Please proceed to payment.</p>
                    <?php else: ?>
                        <p>No new notifications.</p>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- STATS -->
        <section class="stats" style="margin-top:20px;">
            <div class="card purple">
                <h4>Total Orders</h4>
                <p><?php echo $total_orders; ?></p>
            </div>

            <div class="card blue">
                <h4>Delivered Orders</h4>
                <p><?php echo $delivered_orders; ?></p>
            </div>

            <div class="card green">
                <h4>Active Orders</h4>
                <p><?php echo $active_orders; ?></p>
            </div>

            <div class="card orange">
                <h4>Accepted Orders</h4>
                <p><?php echo $accepted_orders; ?></p>
            </div>

            <div class="card purple">
                <h4>Wallet Balance</h4>
                <p>KES <?php echo number_format($wallet, 2); ?></p>
            </div>
        </section>

        <!-- CONTENT -->
        <section class="content" style="margin-top:20px;">
            <div class="box">
                <h3>Recent Activities</h3>
                <?php if ($accepted_orders > 0): ?>
                    <p>🟢 Your order has been accepted</p>
                <?php else: ?>
                    <p>No recent activities.</p>
                <?php endif; ?>
            </div>

            <div class="box">
                <h3>Recommended Actions</h3>
                <ul>
                    <li>Create a delivery order</li>
                    <li>Complete payment for accepted orders</li>
                    <li>Track your packages</li>
                </ul>
            </div>
        </section>

    </main>
</div>

<script>
    function toggleNotifications() {
    const dropdown = document.getElementById('notification-dropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';

    if (dropdown.style.display === 'block') {
        // Hide the badge when dropdown is opened
        const badge = document.getElementById('notification-badge');
        if (badge) badge.style.display = 'none';
    }
}


// Close dropdown if clicked outside
document.addEventListener('click', function(event) {
    const icon = document.getElementById('notification-icon');
    const dropdown = document.getElementById('notification-dropdown');
    if (!icon.contains(event.target) && !dropdown.contains(event.target)) {
        dropdown.style.display = 'none';
    }
});
</script>
</body>
</html>