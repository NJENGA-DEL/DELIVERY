<?php
session_start();
include '../config/db.php';

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT id, message, created_at 
    FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));