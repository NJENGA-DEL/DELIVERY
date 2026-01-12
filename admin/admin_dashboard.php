<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';

isAdmin(); // Restrict access

$admin_name = $_SESSION['name'] ?? "Admin";

/* ===== DASHBOARD STATS ===== */
$total_orders     = $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders   = $conn->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$delivered_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn();
$cancelled_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='cancelled'")->fetchColumn();
$total_customers  = $conn->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$total_riders     = $conn->query("SELECT COUNT(*) FROM users WHERE role='rider'")->fetchColumn();
$total_revenue    = $conn->query("SELECT SUM(total) FROM orders WHERE status='delivered'")->fetchColumn() ?? 0;

/* Get current page filename to highlight active menu */
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<style>
body{margin:0;font-family:Arial,sans-serif;background:#f5f5f5;}
.dashboard{display:flex;min-height:100vh;}
.sidebar{width:220px;background:#6a0dad;color:#fff;flex-shrink:0;display:flex;flex-direction:column;}
.sidebar h2.logo{text-align:center;padding:20px 0;font-size:22px;border-bottom:1px solid rgba(255,255,255,0.2);}
.sidebar ul.menu{list-style:none;padding:0;margin:0;flex-grow:1;}
.sidebar ul.menu li{padding:15px 20px;cursor:pointer;border-bottom:1px solid rgba(255,255,255,0.1);}
.sidebar ul.menu li.active, .sidebar ul.menu li:hover{background: rgba(255,255,255,0.1);}
.sidebar ul.menu li a{color:inherit;text-decoration:none;display:block;}
.sidebar .logout{padding:15px 20px;border-top:1px solid rgba(255,255,255,0.2);}
.sidebar .logout a{color:#fff;text-decoration:none;}
.main{flex-grow:1;overflow-y:auto;padding:20px;background:#fff;}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:20px;margin-bottom:30px;}
.card{background:#fdf1e6;border-radius:12px;padding:20px;box-shadow:0 3px 6px rgba(0,0,0,0.1);text-align:center;}
.card h4{margin:0;font-size:16px;color:#333;}
.card p{margin-top:10px;font-size:22px;font-weight:bold;color:#6a0dad;}
.content .box{background:#fff;padding:20px;margin-bottom:20px;border-radius:10px;box-shadow:0 3px 6px rgba(0,0,0,0.05);}
.content h3{margin-top:0;margin-bottom:15px;color:#6a0dad;}
</style>
</head>
<body>

<div class="dashboard">
    <!-- Sidebar -->
    <aside class="sidebar">
        <h2 class="logo">Delivery Admin</h2>
        <ul class="menu">
            <li class="<?php if($current_page=='admin_dashboard.php') echo 'active'; ?>"><a href="admin_dashboard.php">Dashboard</a></li>
            <li class="<?php if($current_page=='admin_orders.php') echo 'active'; ?>"><a href="admin_orders.php">Orders</a></li>
            <li class="<?php if($current_page=='admin_customer.php') echo 'active'; ?>"><a href="admin_customer.php">Customers</a></li>
            <li class="<?php if($current_page=='admin_riders.php') echo 'active'; ?>"><a href="admin_riders.php">Riders</a></li>
            <li class="<?php if($current_page=='admin_payments.php') echo 'active'; ?>"><a href="admin_payments.php">Payments</a></li>
            <li class="<?php if($current_page=='admin_reports.php') echo 'active'; ?>"><a href="admin_reports.php">Reports</a></li>
            <li class="<?php if($current_page=='admin_list_items.php') echo 'active'; ?>"><a href="admin_list_items.php">List Items</a></li>
        </ul>
        <div class="logout"><a href="../authentication/logout.php">Logout</a></div>
    </aside>

    <!-- Main Content -->
    <main class="main">
        <header class="topbar">
            <h3>Welcome, <?php echo htmlspecialchars($admin_name); ?></h3>
        </header>

        <!-- Dashboard Stats Cards -->
        <section class="stats">
            <div class="card"><h4>Total Orders</h4><p><?php echo $total_orders; ?></p></div>
            <div class="card"><h4>Pending Orders</h4><p><?php echo $pending_orders; ?></p></div>
            <div class="card"><h4>Delivered Orders</h4><p><?php echo $delivered_orders; ?></p></div>
            <div class="card"><h4>Cancelled Orders</h4><p><?php echo $cancelled_orders; ?></p></div>
            <div class="card"><h4>Total Customers</h4><p><?php echo $total_customers; ?></p></div>
            <div class="card"><h4>Total Riders</h4><p><?php echo $total_riders; ?></p></div>
            <div class="card"><h4>Total Revenue</h4><p>Ksh <?php echo number_format($total_revenue,2); ?></p></div>
        </section>

        <!-- Example Content Box -->
        <section class="content">
            <div class="box">
                <h3>Quick Info</h3>
                <p>Use the sidebar to navigate through orders, customers, riders, payments, reports, and items.</p>
            </div>
        </section>
    </main>
</div>

</body>
</html>