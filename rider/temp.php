<?php
// Plaintext password you want to use for the new rider
$password = "12345678"; // replace with your chosen password

// Hash the password using bcrypt
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

echo "Hashed Password: " . $hashedPassword;