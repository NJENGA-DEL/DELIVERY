<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

if(!isset($_GET['id'])) die("Rider ID required");

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM users WHERE id=:id AND role='rider'");
$stmt->execute([':id'=>$id]);
$rider = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$rider) die("Rider not found");
?>

<h2>Rider Profile</h2>
<p><strong>Name:</strong> <?php echo htmlspecialchars($rider['f_name']." ".$rider['l_name']); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($rider['email']); ?></p>
<p><strong>Wallet:</strong> Ksh <?php echo number_format($rider['wallet_balance'],2); ?></p>