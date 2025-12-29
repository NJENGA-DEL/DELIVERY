<?php
session_start();
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer'){
    header("Location: ../authentication/login.php");
    exit;
}

$name = $_SESSION['name'] ?? "Customer";
$wallet = $_SESSION['wallet_balance'] ?? "0.00";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Customer Dashboard</title>
<link rel="stylesheet" href="dashboard.css">
<style>
/* Extra styling to override cards text color */
.card.purple, .card.blue, .card.green, .card.orange {
    color: white;
    text-align: center;
}
.menu li.active {
    background: white;
    color: #4b0082;
}
</style>
</head>
<body>

<div class="dashboard">

    <!-- Sidebar -->
    <aside class="sidebar">
        <h2 class="logo">Delivery</h2>

        <ul class="menu">
            <li class="active" onclick="selectMenu(this); loadDashboard()">Dashboard</li>
            <li onclick="selectMenu(this); loadPage('create_order.php')">Create Order</li>
            <li onclick="selectMenu(this); loadPage('my_orders.php')">My Orders</li>
            <li onclick="selectMenu(this); loadPage('payment_confirm.php')">Payments</li>
            <li onclick="selectMenu(this); loadPage('tracking.php')">Tracking</li>
            <li onclick="selectMenu(this); loadPage('customer_report.php')">Reports</li>
        </ul>

        <div class="logout">
            <a href="../authentication/logout.php">Logout</a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main">
        <header class="topbar">
            <h3>Welcome, <?php echo htmlspecialchars($name); ?></h3>
            <div class="search">
                <input type="text" placeholder="Search...">
            </div>
        </header>

        <div id="content-area">

            <!-- Dashboard Stats -->
            <section class="stats">
                <div class="card purple">
                    <h4>Total Orders</h4>
                    <p id="total-orders">0</p>
                </div>

                <div class="card blue">
                    <h4>Delivered Orders</h4>
                    <p id="delivered-orders">0</p>
                </div>

                <div class="card green">
                    <h4>Active Orders</h4>
                    <p id="active-orders">0</p>
                </div>

                <div class="card orange">
                    <h4>Wallet Balance</h4>
                    <p id="wallet-balance">KES <?php echo $wallet; ?></p>
                </div>
            </section>

            <!-- Content Boxes -->
            <section class="content">
                <div class="box">
                    <h3>Recent Activities</h3>
                    <p>No activities yet.</p>
                </div>

                <div class="box">
                    <h3>Recommended Actions</h3>
                    <ul>
                        <li>Create a delivery order</li>
                        <li>Track your packages</li>
                        <li>View payment history</li>
                    </ul>
                </div>
            </section>

        </div>
    </main>
</div>

<script>
// Highlight selected menu
function selectMenu(el){
    document.querySelectorAll('.menu li').forEach(li => li.classList.remove('active'));
    el.classList.add('active');
}

// Load other pages inside content-area
function loadPage(page){
    fetch(page)
        .then(res => res.text())
        .then(html => {
            document.getElementById('content-area').innerHTML = html;
        });
}

// Load Dashboard stats and landing page
function loadDashboard(){
    fetch('dashboard_stats.php')
        .then(res => res.json())
        .then(data => {
            document.getElementById('total-orders').textContent = data.total_orders;
            document.getElementById('delivered-orders').textContent = data.delivered_orders;
            document.getElementById('active-orders').textContent = data.active_orders;
            document.getElementById('wallet-balance').textContent = 'KES ' + parseFloat(data.wallet_balance).toFixed(2);
        });

    // Re-add landing content boxes
    document.getElementById('content-area').innerHTML = `
        <section class="stats">
            <div class="card purple">
                <h4>Total Orders</h4>
                <p id="total-orders">0</p>
            </div>
            <div class="card blue">
                <h4>Delivered Orders</h4>
                <p id="delivered-orders">0</p>
            </div>
            <div class="card green">
                <h4>Active Orders</h4>
                <p id="active-orders">0</p>
            </div>
            <div class="card orange">
                <h4>Wallet Balance</h4>
                <p id="wallet-balance">KES <?php echo $wallet; ?></p>
            </div>
        </section>

        <section class="content">
            <div class="box">
                <h3>Recent Activities</h3>
                <p>No activities yet.</p>
            </div>

            <div class="box">
                <h3>Recommended Actions</h3>
                <ul>
                    <li>Create a delivery order</li>
                    <li>Track your packages</li>
                    <li>View payment history</li>
                </ul>
            </div>
        </section>
    `;
}

// Initial load
loadDashboard();
</script>

</body>
</html>