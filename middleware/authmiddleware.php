<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

function isAuthenticated() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../authentication/auth.html");
        exit();
    }
}

function isAdmin() {
    isAuthenticated();
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: ../authentication/auth.html");
        exit();
    }
}

function isRider() {
    isAuthenticated();
    if ($_SESSION['role'] !== 'rider') {
        header("Location: ../authentication/auth.html");
        exit();
    }
}

function isCustomer() {
    isAuthenticated();
    if ($_SESSION['role'] !== 'customer') {
        header("Location: ../authentication/auth.html");
        exit();
    }
}