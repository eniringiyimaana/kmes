<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Ensure the finance.delete permission exists (auto-provision, same pattern as budget_delete.php)
if (!$auth->hasPermission('finance.delete')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'finance.delete'");
    if ($perm_check && $perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('finance.delete', 'Delete Budgets', 'finance')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id)");
        $auth = new Auth(); // reload permissions
    }
}
$auth->requirePermission('finance.delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/finance/index.php');
    exit;
}

CSRF::validateRequest();

$txn_id = (int)($_POST['txn_id'] ?? 0);

// Safe redirect: only in-app relative paths
$redirect = '/finance/index.php';
if (!empty($_POST['redirect']) && is_string($_POST['redirect'])
    && $_POST['redirect'][0] === '/' && (strlen($_POST['redirect']) < 2 || $_POST['redirect'][1] !== '/')) {
    $redirect = $_POST['redirect'];
}

if (!$txn_id) {
    header('Location: ' . BASE_URL . $redirect);
    exit;
}

// Load the transaction (for the audit trail + budget reversal)
$stmt = $db->prepare("SELECT * FROM financial_transactions WHERE id = ?");
$stmt->bind_param("i", $txn_id);
$stmt->execute();
$txn = $stmt->get_result()->fetch_assoc();

if (!$txn) {
    $_SESSION['flash_message'] = 'Transaction not found (it may have already been deleted).';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . $redirect);
    exit;
}

$db->beginTransaction();
try {
    $stmt = $db->prepare("DELETE FROM financial_transactions WHERE id = ?");
    $stmt->bind_param("i", $txn_id);
    $stmt->execute();

    $extra_note = '';
    $item_note = '';

    // If this transaction was spending recorded on a budget, reverse its effect
    if ($txn['source_type'] === 'budget' && !empty($txn['source_id']) && $txn['transaction_type'] === 'expense') {
        $budget_id = (int)$txn['source_id'];
        $amount = (float)$txn['amount'];

        $stmt = $db->prepare("UPDATE budgets SET actual_spent = GREATEST(actual_spent - ?, 0) WHERE id = ?");
        $stmt->bind_param("di", $amount, $budget_id);
        $stmt->execute();

        // Cascade: parent project's actual_spent = spending of its remaining linked budgets
        $b = $db->prepare("SELECT budget_type, source_id FROM budgets WHERE id = ?");
        $b->bind_param("i", $budget_id);
        $b->execute();
        $brow = $b->get_result()->fetch_assoc();
        if ($brow && $brow['budget_type'] === 'project' && !empty($brow['source_id'])) {
            $pid = (int)$brow['source_id'];
            $psum = $db->prepare("SELECT COALESCE(SUM(actual_spent), 0) AS total
                                  FROM budgets
                                  WHERE budget_type = 'project' AND source_id = ?");
            $psum->bind_param("i", $pid);
            $psum->execute();
            $project_spent = (float)$psum->get_result()->fetch_assoc()['total'];
            $stmt = $db->prepare("UPDATE projects SET actual_spent = ? WHERE id = ?");
            $stmt->bind_param("di", $project_spent, $pid);
            $stmt->execute();
        }

        $extra_note = ' The linked budget\'s spent total was reduced accordingly.';
        $item_note = ' If this spend was allocated to a line item, adjust that item\'s Actual Amount via its Edit page.';
    }

    $db->commit();

    $_SESSION['flash_message'] = "Transaction <strong>{$txn['transaction_ref']}</strong> deleted successfully." . $extra_note . $item_note;
    $_SESSION['flash_type'] = 'success';
    $audit_action = 'deleted_transaction';
} catch (Exception $e) {
    $db->rollback();
    $_SESSION['flash_message'] = 'Could not delete the transaction: ' . htmlspecialchars($e->getMessage());
    $_SESSION['flash_type'] = 'error';
    $audit_action = null;
}

if (!empty($audit_action)) {
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address)
                  VALUES (?, ?, 'finance', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("isiss", $auth->getUserId(), $audit_action, $txn_id, json_encode($txn), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . $redirect);
exit;
