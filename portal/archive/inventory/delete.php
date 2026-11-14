<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/inventory/index.php');
    exit;
}

CSRF::validateRequest();

$item_id = (int)($_POST['item_id'] ?? 0);

if (!$item_id) {
    $_SESSION['flash_message'] = 'Invalid inventory item.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/inventory/index.php');
    exit;
}

// Get item info for audit
$item = $db->query("SELECT item_code, item_name FROM inventory_items WHERE id = $item_id")->fetch_assoc();

if ($item) {
    // Log audit before delete
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address)
                  VALUES (?, 'deleted_inventory_item', 'inventory', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("iiss", $auth->getUserId(), $item_id, json_encode(['item_code' => $item['item_code'], 'item_name' => $item['item_name']]), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();

    // Delete item (cascade deletes will handle transactions via FK)
    $stmt = $db->prepare("DELETE FROM inventory_items WHERE id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();

    $_SESSION['flash_message'] = "Inventory item '<strong>" . htmlspecialchars($item['item_name']) . "</strong>' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = 'Inventory item not found.';
    $_SESSION['flash_type'] = 'error';
}

header('Location: ' . BASE_URL . '/inventory/index.php');
exit;
?>
