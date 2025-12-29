<?php
session_start();
include __DIR__ . '/../config/db.php';
include __DIR__ . '/../middleware/authmiddleware.php';

isAdmin(); // Only admin can access

// Handle delete
if(isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM items WHERE id = :id");
    $stmt->bindParam(':id', $delete_id);
    $stmt->execute();
    header("Location: admin_list_items.php");
    exit;
}

// Fetch all items
$stmt = $conn->query("SELECT * FROM items ORDER BY created_at DESC");
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>All Items</h2>
<table border="1" cellpadding="5" cellspacing="0">
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Price</th>
        <th>Stock</th>
        <th>Actions</th>
    </tr>
    <?php foreach($items as $item): ?>
        <tr>
            <td><?php echo $item['id']; ?></td>
            <td><?php echo htmlspecialchars($item['name']); ?></td>
            <td>Ksh <?php echo number_format($item['price'], 2); ?></td>
            <td><?php echo $item['quantity_in_stock']; ?></td>
            <td>
                <a href="admin_edit_item.php?id=<?php echo $item['id']; ?>">Edit</a> |
                <a href="?delete_id=<?php echo $item['id']; ?>" onclick="return confirm('Delete this item?');">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>