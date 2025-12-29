<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isCustomer();

$customer_id = $_SESSION['user_id'];

try {
    // Total orders
    $stmt = $conn->prepare("SELECT COUNT(*) as total_orders FROM orders WHERE customer_id = :customer_id");
    $stmt->execute([':customer_id' => $customer_id]);
    $total_orders = $stmt->fetch(PDO::FETCH_ASSOC)['total_orders'];

    // Delivered orders
    $stmt = $conn->prepare("SELECT COUNT(*) as delivered_orders FROM orders WHERE customer_id = :customer_id AND status = 'delivered'");
    $stmt->execute([':customer_id' => $customer_id]);
    $delivered_orders = $stmt->fetch(PDO::FETCH_ASSOC)['delivered_orders'];

    // Active orders (not delivered)
    $stmt = $conn->prepare("SELECT COUNT(*) as active_orders FROM orders WHERE customer_id = :customer_id AND status != 'delivered'");
    $stmt->execute([':customer_id' => $customer_id]);
    $active_orders = $stmt->fetch(PDO::FETCH_ASSOC)['active_orders'];

    // Wallet balance
    $stmt = $conn->prepare("SELECT wallet_balance FROM users WHERE id = :customer_id");
    $stmt->execute([':customer_id' => $customer_id]);
    $wallet_balance = $stmt->fetch(PDO::FETCH_ASSOC)['wallet_balance'];

    echo json_encode([
        'total_orders' => $total_orders,
        'delivered_orders' => $delivered_orders,
        'active_orders' => $active_orders,
        'wallet_balance' => $wallet_balance
    ]);
} catch(Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}