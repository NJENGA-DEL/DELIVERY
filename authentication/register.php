<?php
session_start();
include '../config/db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $f_name   = trim($_POST['f_name']);
    $l_name   = trim($_POST['l_name']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];
    $role     = $_POST['role'];

    if(empty($f_name) || empty($l_name) || empty($email) || empty($password) || empty($confirm) || empty($role)) {
        die("All fields are required.");
    }

    if($password !== $confirm) {
        die("Passwords do not match.");
    }

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    if($stmt->rowCount() > 0) die("Email already registered.");

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (f_name, l_name, email, password, role, wallet_balance) 
                            VALUES (:f_name, :l_name, :email, :password, :role, 0)");
    $stmt->bindParam(':f_name', $f_name);
    $stmt->bindParam(':l_name', $l_name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $hashedPassword);
    $stmt->bindParam(':role', $role);

    if($stmt->execute()){
        // Auto-login after registration
        $_SESSION['user_id'] = $conn->lastInsertId();
        $_SESSION['role'] = $role;
        $_SESSION['name'] = $f_name . " " . $l_name;
        $_SESSION['wallet_balance'] = 0;

        header("Location: ../customer/customer_dashboard.php");
        exit;
    } else {
        die("Error registering user.");
    }
} else {
    die("Invalid request method.");
}
?>