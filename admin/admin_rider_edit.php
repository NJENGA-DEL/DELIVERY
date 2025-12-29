<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

$error = $success = "";

if(!isset($_GET['id'])){
    die("Rider ID missing");
}

$id = intval($_GET['id']);

// Fetch rider
$stmt = $conn->prepare("SELECT * FROM users WHERE id=:id AND role='rider'");
$stmt->bindParam(':id', $id);
$stmt->execute();
$rider = $stmt->fetch(PDO::FETCH_ASSOC);
if(!$rider) die("Rider not found");

// Update rider
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $fname = trim($_POST['f_name']);
    $lname = trim($_POST['l_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    if(empty($fname) || empty($lname) || empty($email) || empty($phone)){
        $error = "All fields required";
    } else {
        $stmt = $conn->prepare("UPDATE users SET f_name=:f, l_name=:l, email=:e, phone=:p WHERE id=:id");
        $stmt->bindParam(':f', $fname);
        $stmt->bindParam(':l', $lname);
        $stmt->bindParam(':e', $email);
        $stmt->bindParam(':p', $phone);
        $stmt->bindParam(':id', $id);
        if($stmt->execute()){
            $success = "Rider updated successfully!";
        } else {
            $error = "Failed to update";
        }
    }
}
?>

<h3>Edit Rider</h3>
<?php if($error) echo "<p style='color:red;'>$error</p>"; ?>
<?php if($success) echo "<p style='color:green;'>$success</p>"; ?>
<form method="POST">
    <input type="text" name="f_name" placeholder="First Name" value="<?php echo htmlspecialchars($rider['f_name']); ?>" required><br><br>
    <input type="text" name="l_name" placeholder="Last Name" value="<?php echo htmlspecialchars($rider['l_name']); ?>" required><br><br>
    <input type="email" name="email" placeholder="Email" value="<?php echo htmlspecialchars($rider['email']); ?>" required><br><br>
    <input type="text" name="phone" placeholder="Phone" value="<?php echo htmlspecialchars($rider['phone']); ?>" required><br><br>
    <button type="submit">Update Rider</button>
</form>