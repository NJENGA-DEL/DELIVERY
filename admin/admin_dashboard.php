<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin(); // Restrict access to admins only

$admin_name = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : "Admin";

try {
    // Stats
    $total_orders = $conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
    $delivered_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='delivered'")->fetchColumn();
    $cancelled_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE status='cancelled'")->fetchColumn();
    $total_customers = $conn->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
    $total_riders = $conn->query("SELECT COUNT(*) FROM users WHERE role='rider'")->fetchColumn();
    $total_revenue = $conn->query("SELECT SUM(total) FROM orders WHERE status='delivered'")->fetchColumn() ?? 0;

    // Recent Orders
    $stmt_recent_orders = $conn->query("
        SELECT o.id, o.status, o.total, u.f_name, u.l_name, o.created_at 
        FROM orders o 
        JOIN users u ON o.customer_id = u.id
        ORDER BY o.created_at DESC LIMIT 10
    ");
    $recent_orders = $stmt_recent_orders->fetchAll(PDO::FETCH_ASSOC);

    // Recent Transactions
    $stmt_recent_txn = $conn->query("
        SELECT ct.id, ct.order_id, ct.type, ct.amount, u.f_name, u.l_name, ct.created_at
        FROM customer_transaction ct
        JOIN users u ON ct.customer_id = u.id
        ORDER BY ct.created_at DESC LIMIT 10
    ");
    $recent_transactions = $stmt_recent_txn->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Database Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="admin_dashboard.css">
<style>
body {
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f5f5f5;
}
.dashboard {
    display: flex;
    height: 100vh;
}
.sidebar {
    width: 220px;
    background: #6a0dad;
    color: #fff;
    flex-shrink: 0;
    display: flex;
    flex-direction: column;
}
.sidebar h2.logo {
    text-align: center;
    padding: 20px 0;
    font-size: 22px;
    border-bottom: 1px solid rgba(255,255,255,0.2);
}
.sidebar ul.menu {
    list-style: none;
    padding: 0;
    margin: 0;
    flex-grow: 1;
}
.sidebar ul.menu li {
    padding: 15px 20px;
    cursor: pointer;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}
.sidebar ul.menu li.active, .sidebar ul.menu li:hover {
    background: rgba(255,255,255,0.1);
}
.sidebar .logout {
    padding: 15px 20px;
    border-top: 1px solid rgba(255,255,255,0.2);
}
.sidebar .logout a {
    color: #fff;
    text-decoration: none;
}

.main {
    flex-grow: 1;
    overflow-y: auto;
    padding: 20px;
    background: #fff;
}
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(180px,1fr));
    gap: 20px;
    margin-bottom: 30px;
}
.card {
    background: #fdf1e6;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
    text-align: center;
}
.card h4 {
    margin: 0;
    font-size: 16px;
    color: #333;
}
.card p {
    margin-top: 10px;
    font-size: 22px;
    font-weight: bold;
    color: #6a0dad;
}
.content .box {
    background: #fff;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 6px rgba(0,0,0,0.05);
}
.content h3 {
    margin-top: 0;
    margin-bottom: 15px;
    color: #6a0dad;
}
table {
    width: 100%;
    border-collapse: collapse;
}
table th, table td {
    padding: 10px;
    border: 1px solid #ddd;
    text-align: left;
}
table th {
    background: #f2f2f2;
}
</style>
</head>
<body>

<div class="dashboard">
    <aside class="sidebar">
        <h2 class="logo">Delivery Admin</h2>
        <ul class="menu">
            <li class="active" onclick="selectMenu(this); loadDashboard()">Dashboard</li>
            <li onclick="selectMenu(this); loadPage('admin_orders.php')">Orders</li>
            <li onclick="selectMenu(this); loadPage('admin_customers.php')">Customers</li>
            <li onclick="selectMenu(this); loadPage('admin_riders.php')">Riders</li>
            <li onclick="selectMenu(this); loadPage('admin_payments.php')">Payments</li>
            <li onclick="selectMenu(this); loadPage('admin_reports.php')">Reports</li>
            <li onclick="selectMenu(this); loadPage('admin_add_admin.php')">Add Admin</li>
            <li onclick="selectMenu(this); loadPage('admin_add_item.php')">Add Item</li>
            <li onclick="selectMenu(this); loadPage('admin_list_items.php')">List Items</li>
            <li onclick="selectMenu(this); loadPage('add_rider.html')">Add Rider</li>
        </ul>
        <div class="logout"><a href="../authentication/logout.php">Logout</a></div>
    </aside>

    <main class="main">
        <header class="topbar">
            <h3>Welcome, <?php echo $admin_name; ?></h3>
        </header>

        <div id="content-area">
            <!-- Stats Cards -->
            <section class="stats">
                <div class="card">
                    <h4>Total Orders</h4>
                    <p><?php echo $total_orders; ?></p>
                </div>
                <div class="card">
                    <h4>Pending Orders</h4>
                    <p><?php echo $pending_orders; ?></p>
                </div>
                <div class="card">
                    <h4>Delivered Orders</h4>
                    <p><?php echo $delivered_orders; ?></p>
                </div>
                <div class="card">
                    <h4>Cancelled Orders</h4>
                    <p><?php echo $cancelled_orders; ?></p>
                </div>
                <div class="card">
                    <h4>Total Customers</h4>
                    <p><?php echo $total_customers; ?></p>
                </div>
                <div class="card">
                    <h4>Total Riders</h4>
                    <p><?php echo $total_riders; ?></p>
                </div>
                <div class="card">
                    <h4>Total Revenue</h4>
                    <p>Ksh <?php echo number_format($total_revenue,2); ?></p>
                </div>
            </section>

            <!-- Recent Orders -->
            <section class="content">
                <div class="box">
                    <h3>Recent Orders</h3>
                    <?php if(empty($recent_orders)): ?>
                        <p>No recent orders</p>
                    <?php else: ?>
                        <table>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Status</th>
                                <th>Total (Ksh)</th>
                                <th>Date</th>
                            </tr>
                            <?php foreach($recent_orders as $o): ?>
                            <tr>
                                <td><?php echo $o['id']; ?></td>
                                <td><?php echo htmlspecialchars($o['f_name'].' '.$o['l_name']); ?></td>
                                <td><?php echo htmlspecialchars($o['status']); ?></td>
                                <td><?php echo number_format($o['total'],2); ?></td>
                                <td><?php echo $o['created_at']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- Recent Transactions -->
                <div class="box">
                    <h3>Recent Transactions</h3>
                    <?php if(empty($recent_transactions)): ?>
                        <p>No recent transactions</p>
                    <?php else: ?>
                        <table>
                            <tr>
                                <th>Transaction #</th>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Date</th>
                            </tr>
                            <?php foreach($recent_transactions as $t): ?>
                            <tr>
                                <td><?php echo $t['id']; ?></td>
                                <td><?php echo $t['order_id']; ?></td>
                                <td><?php echo htmlspecialchars($t['f_name'].' '.$t['l_name']); ?></td>
                                <td><?php echo ucfirst($t['type']); ?></td>
                                <td>Ksh <?php echo number_format($t['amount'],2); ?></td>
                                <td><?php echo $t['created_at']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>
</div>

<script>
function selectMenu(el){
    document.querySelectorAll('.menu li').forEach(li => li.classList.remove('active'));
    el.classList.add('active');
}

function loadPage(page){
    fetch(page)
        .then(res => res.text())
        .then(html => document.getElementById('content-area').innerHTML = html)
        .catch(() => alert("Failed to load page"));
}

function loadDashboard(){
    window.location.href = window.location.href;
}
</script>

</body>
</html>