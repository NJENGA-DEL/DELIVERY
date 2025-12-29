<?php
session_start();
include '../config/db.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if(empty($email) || empty($password)){
        $error = "Email and password required.";
    } else {
        $stmt = $conn->prepare("SELECT id, f_name, l_name, password, role, wallet_balance FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if($stmt->rowCount() == 1){
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if(password_verify($password, $user['password'])){
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['f_name'] . " " . $user['l_name'];
                $_SESSION['wallet_balance'] = $user['wallet_balance'];

                if($user['role'] === 'customer'){
                    header("Location: ../customer/customer_dashboard.php");
                } elseif($user['role'] === 'admin'){
                    header("Location: ../admin/admin_dashboard.php");
                } elseif($user['role'] === 'rider'){
                    header("Location: ../rider/rider_dashboard.php");
                }
                exit;
            } else {
                $error = "Wrong credentials!";
            }
        } else {
            $error = "Wrong credentials!";
        }
    }

    // Redirect back to auth.html with error message
    if(!empty($error)){
        $_SESSION['login_error'] = $error;
        header("Location: auth.html");
        exit;
    }
}
?>