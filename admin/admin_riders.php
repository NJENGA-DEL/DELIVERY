<?php
session_start();
include '../config/db.php';
include '../middleware/authmiddleware.php';

isAdmin(); // Only admin access

// Fetch all riders
$stmt = $conn->query("
    SELECT id, f_name, l_name, email, created_at
    FROM users
    WHERE role='rider'
    ORDER BY created_at DESC
");
$riders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin - Riders</title>
<link rel="stylesheet" href="dashboard.css">
<style>
body{font-family:Arial,sans-serif;background:#f4f6fb;margin:0;padding:0;}
.container{width:90%;margin:30px auto;background:white;padding:25px;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,0.08);}
h2,h3{color:#4b2aad;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
table th, table td{border:1px solid #ddd;padding:10px;text-align:left;}
table th{background:#f0f0f0;}
.button{padding:6px 12px;background:#4b2aad;color:white;border-radius:5px;text-decoration:none;}
.button:hover{background:#3a1e82;}
</style>
</head>
<body>

<div class="container">
    <h2>Riders</h2>

    <?php if(empty($riders)): ?>
        <p>No riders found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Rider ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Joined At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($riders as $r): ?>
                <tr>
                    <td><?= $r['id'] ?></td>
                    <td><?= htmlspecialchars($r['f_name'].' '.$r['l_name']) ?></td>
                    <td><?= htmlspecialchars($r['email']) ?></td>
                    <td><?= $r['created_at'] ?></td>
                    <td>
                        <a href="admin_rider_view.php?id=<?= $r['id'] ?>" class="button">View Orders</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

</body>
</html>