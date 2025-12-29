<?php

ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

echo "php is working";
print_r($_POST);

session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';
isAdmin();

if($_SERVICE['REQUEST_METHOD'] === 'POST'){
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $f_name = trim($_POST['f_name']);
    $l_name = trim($_POST['l_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = "rider";

    if (!$f_name || !$l_name || !$email || !$password) {
        echo "Please fill all fields.";
        exit;
    }

    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    if ($stmt->rowCount() > 0) {
        echo "Email already registered.";
        exit;
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (f_name, l_name, email, password, role, wallet_balance, created_at) 
                            VALUES (:f_name, :l_name, :email, :password, :role, 0, NOW())");
    $stmt->bindParam(':f_name', $f_name);
    $stmt->bindParam(':l_name', $l_name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $hashedPassword);
    $stmt->bindParam(':role', $role);

    if($stmt->execute()){
        echo "Rider added successfully!";
    } else {
        echo "Failed to add rider.";
    }
} else {
    echo "Invalid request.";
}
?>