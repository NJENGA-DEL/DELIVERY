<?php
session_start();
include '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'rider') {
    header("Location: ../authentication/login.php");
    exit;
}

$rider_id = $_SESSION['user_id'];
$name     = $_SESSION['name'] ?? "Rider";

/* ===== DASHBOARD STATS ===== */

// Total assigned orders
$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE rider_id=?");
$stmt->execute([$rider_id]);
$total_orders = $stmt->fetchColumn();

// Delivered
$stmt = $conn->prepare("SELECT COUNT(*) FROM orders WHERE rider_id=? AND status='delivered'");
$stmt->execute([$rider_id]);
$delivered_orders = $stmt->fetchColumn();

// Active (accepted / in-progress)
$stmt = $conn->prepare("
    SELECT COUNT(*) FROM orders 
    WHERE rider_id=? AND status IN ('accepted','in-progress')
");
$stmt->execute([$rider_id]);
$active_orders = $stmt->fetchColumn();

/* ===== RECENT ORDERS ===== */
$stmt = $conn->prepare("
    SELECT id, status, created_at 
    FROM orders 
    WHERE rider_id=? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute([$rider_id]);
$recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== NOTIFICATIONS ===== */
$stmt = $conn->prepare("
    SELECT id, message 
    FROM rider_notifications 
    WHERE rider_id=? AND is_seen=0 
    ORDER BY created_at DESC
");
$stmt->execute([$rider_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
$notif_count = count($notifications);

// Mark notifications as seen
if (isset($_GET['seen']) && $_GET['seen'] == 1) {
    $stmt = $conn->prepare("UPDATE rider_notifications SET is_seen=1 WHERE rider_id=?");
    $stmt->execute([$rider_id]);
    header("Location: rider_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rider Dashboard</title>
<link rel="stylesheet" href="dashboard_rider.css">
</head>
<body>

<div class="dashboard">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <h2 class="logo">Rider Panel</h2>

        <ul class="menu">
            <li class="active"><a href="rider_dashboard.php">Dashboard</a></li>
            <li><a href="my_order.php">My Orders</a></li>
            <li><a href="rider_tracking.php">Tracking</a></li>
        </ul>

        <div class="logout">
            <a href="../authentication/logout.php">Logout</a>
        </div>
    </aside>

    <!-- MAIN -->
    <main class="main">

        <!-- TOP BAR -->
        <header class="topbar">
            <h3>Welcome, <?= htmlspecialchars($name) ?> 👋</h3>

            <div class="notification-wrapper">
                <a href="?seen=1" class="bell">
                    🔔
                    <?php if ($notif_count > 0): ?>
                        <span class="badge"><?= $notif_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </header>

        <!-- STATS -->
        <section class="stats">
            <div class="card">
                <h4>Total Orders</h4>
                <p><?= $total_orders ?></p>
            </div>

            <div class="card">
                <h4>Active Orders</h4>
                <p><?= $active_orders ?></p>
            </div>

            <div class="card">
                <h4>Delivered</h4>
                <p><?= $delivered_orders ?></p>
            </div>
        </section>

        <!-- CONTENT -->
        <section class="content">

            <div class="box">
                <h3>Recent Activities</h3>

                <?php if (empty($recent_orders)): ?>
                    <p>No recent orders assigned.</p>
                <?php else: ?>
                    <ul class="activity-list">
                        <?php foreach ($recent_orders as $o): ?>
                            <li>
                                Order #<?= $o['id'] ?> —
                                <strong><?= ucfirst($o['status']) ?></strong>
                                <span><?= date('d M Y', strtotime($o['created_at'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="box">
                <h3>Quick Tips</h3>
                <ul>
                    <li>✔ Update order status during delivery</li>
                    <li>✔ Confirm delivery immediately after completion</li>
                    <li>✔ Check notifications for new assignments</li>
                </ul>
            </div>

        </section>

    </main>
</div>

</body>
</html>