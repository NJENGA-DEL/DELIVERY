<?php
session_start();
include '../config/db.php';

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?");
$stmt->execute([$user_id]);