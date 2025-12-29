<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

$riders = $conn->query("SELECT * FROM users WHERE role='rider' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<h3>Riders List</h3>
<table border="1" cellpadding="10" cellspacing="0">
<tr><th>ID</th><th>Name</th><th>Email</th><th>Actions</th></tr>
<?php foreach($riders as $r): ?>
<tr>
    <td><?php echo $r['id']; ?></td>
    <td><?php echo htmlspecialchars($r['f_name'].' '.$r['l_name']); ?></td>
    <td><?php echo $r['email']; ?></td>
    <td><?php echo $r['phone']; ?></td>
    <td>
        <a href="admin_rider_edit.php?id=<?php echo $r['id']; ?>">Edit</a> |
        <a href="admin_riders.php?delete=<?php echo $r['id']; ?>" onclick="return confirm('Delete this rider?')">Delete</a>
    </td>
</tr>
<?php endforeach; ?>
</table>

<?php
// Delete rider
if(isset($_GET['delete'])){
    $del_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=:id AND role='rider'");
    $stmt->bindParam(':id', $del_id);
    if($stmt->execute()){
        echo "<script>alert('Rider deleted'); window.location.href='admin_riders.php';</script>";
    }
}
?>