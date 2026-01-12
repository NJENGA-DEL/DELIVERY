<?php
session_start();
include '../config/db.php';

header('Content-Type: application/json');

// Check login & role
if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'rider'){
    echo json_encode(['status'=>'error','message'=>'Unauthorized']);
    exit;
}

$rider_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? null;
$new_status = $_POST['status'] ?? null;

if(!$order_id || !$new_status){
    echo json_encode(['status'=>'error','message'=>'Order ID or status missing']);
    exit;
}

// Check if order belongs to this rider
$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND rider_id=?");
$stmt->execute([$order_id, $rider_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$order){
    echo json_encode(['status'=>'error','message'=>'Invalid order']);
    exit;
}

// Update order status
$stmt = $conn->prepare("UPDATE orders SET status=? WHERE id=? AND rider_id=?");
$updated = $stmt->execute([$new_status, $order_id, $rider_id]);

if($updated){
    echo json_encode(['status'=>'success','message'=>"Order #$order_id updated to $new_status"]);
} else {
    echo json_encode(['status'=>'error','message'=>"Failed to update order #$order_id"]);
}