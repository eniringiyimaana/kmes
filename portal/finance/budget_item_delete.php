<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('finance.edit');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/finance/budgets.php');
    exit;
}

CSRF::validateRequest();

$item_id = (int)($_POST['id'] ?? 0);

if (!$item_id) {
    header('Location: ' . BASE_URL . '/finance/budgets.php');
    exit;
}

// Get budget_id for redirect
$item = $db->query("SELECT budget_id FROM budget_items WHERE id = $item_id")->fetch_assoc();

if ($item) {
    $budget_id = $item['budget_id'];
    
    // Delete item
    $stmt = $db->prepare("DELETE FROM budget_items WHERE id = ?");
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    
    // Update budget actual_spent (and cascade to the parent project)
    recalcBudgetSpending($budget_id);
    
    $_SESSION['flash_message'] = "Budget item deleted successfully!";
    $_SESSION['flash_type'] = 'success';
    
    header('Location: ' . BASE_URL . '/finance/budget_items.php?budget_id=' . $budget_id);
    exit;
}

header('Location: ' . BASE_URL . '/finance/budgets.php');
exit;
?>