<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';
isAdmin();

$stmt = $conn->query("SELECT * FROM items ORDER BY id DESC");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>All Items</h2>
<table border="1" cellpadding="5">
    <tr>
        <th>ID</th><th>Name</th><th>Price</th><th>Description</th><th>Actions</th>
    </tr>
    <?php foreach($items as $item): ?>
    <tr>
        <td><?php echo $item['id']; ?></td>
        <td><?php echo htmlspecialchars($item['name']); ?></td>
        <td>Ksh <?php echo number_format($item['price'],2); ?></td>
        <td><?php echo htmlspecialchars($item['description']); ?></td>
        <td>
            <a href="admin_edit_item.php?id=<?php echo $item['id']; ?>">Edit</a> |
            <a href="admin_delete_item.php?id=<?php echo $item['id']; ?>" onclick="return confirm('Delete this item?')">Delete</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>