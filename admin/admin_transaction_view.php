<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

if(!isset($_GET['id'])) die("Transaction ID required");

$id = $_GET['id'];
$stmt = $conn->prepare("
    SELECT ct.*, u.f_name, u.l_name, u.email
    FROM customer_transaction ct
    JOIN users u ON ct.customer_id = u.id
    WHERE ct.id=:id
");
$stmt->execute([':id'=>$id]);
$txn = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$txn) die("Transaction not found");
?>

<h2>Transaction Details #<?php echo $txn['id']; ?></h2>
<p><strong>Customer:</strong> <?php echo htmlspecialchars($txn['f_name']." ".$txn['l_name']); ?></p>
<p><strong>Email:</strong> <?php echo htmlspecialchars($txn['email']); ?></p>
<p><strong>Order #:</strong> <?php echo $txn['order_id']; ?></p>
<p><strong>Type:</strong> <?php echo ucfirst($txn['type']); ?></p>
<p><strong>Amount:</strong> Ksh <?php echo number_format($txn['amount'],2); ?></p>
<p><strong>Date:</strong> <?php echo $txn['created_at']; ?></p>