<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Ensure the finance.delete permission exists (auto-provision, same pattern as projects/budgets.php)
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
    header('Location: ' . BASE_URL . '/projects/budgets.php');
    exit;
}

CSRF::validateRequest();

$budget_id = (int)($_POST['budget_id'] ?? 0);

// Safe redirect: only allow in-app relative paths (prevents open redirects)
$redirect = '/projects/budgets.php';
if (!empty($_POST['redirect']) && is_string($_POST['redirect'])
    && $_POST['redirect'][0] === '/' && (strlen($_POST['redirect']) < 2 || $_POST['redirect'][1] !== '/')) {
    $redirect = $_POST['redirect'];
}

if (!$budget_id) {
    header('Location: ' . BASE_URL . $redirect);
    exit;
}

// Load the budget (for the audit trail and the soft/hard delete decision)
$stmt = $db->prepare("SELECT id, budget_ref, title, budget_type, source_id, fiscal_year, total_amount, actual_spent, status
                      FROM budgets WHERE id = ?");
$stmt->bind_param("i", $budget_id);
$stmt->execute();
$budget = $stmt->get_result()->fetch_assoc();

if (!$budget) {
    $_SESSION['flash_message'] = 'Budget not found (it may have already been deleted).';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . $redirect);
    exit;
}

if ((float)$budget['actual_spent'] > 0) {
    // Money has been recorded against this budget - close it instead of deleting,
    // so financial history is preserved (same philosophy as projects/delete.php)
    $stmt = $db->prepare("UPDATE budgets SET status = 'closed' WHERE id = ?");
    $stmt->bind_param("i", $budget_id);
    $stmt->execute();

    $_SESSION['flash_message'] = "Budget <strong>{$budget['budget_ref']}</strong> has recorded spending (UGX " . number_format($budget['actual_spent']) . "). It has been <strong>closed</strong> instead of deleted to preserve financial history.";
    $_SESSION['flash_type'] = 'warning';
    $audit_action = 'closed_budget';
} else {
    // Nothing spent - safe to hard delete (budget items are removed with it)
    $db->beginTransaction();
    try {
        $stmt = $db->prepare("DELETE FROM budget_items WHERE budget_id = ?");
        $stmt->bind_param("i", $budget_id);
        $stmt->execute();

        $stmt = $db->prepare("DELETE FROM budgets WHERE id = ?");
        $stmt->bind_param("i", $budget_id);
        $stmt->execute();

        // Parent project's actual_spent = spending of its remaining linked budgets
        if ($budget['budget_type'] === 'project' && !empty($budget['source_id'])) {
            $pid = (int)$budget['source_id'];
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

        $db->commit();

        $_SESSION['flash_message'] = "Budget <strong>{$budget['budget_ref']} - " . htmlspecialchars($budget['title']) . "</strong> deleted successfully." . ($budget['source_id'] ? " It is no longer linked to its project." : "");
        $_SESSION['flash_type'] = 'success';
        $audit_action = 'deleted_budget';
    } catch (Exception $e) {
        $db->rollback();
        $_SESSION['flash_message'] = 'Could not delete the budget: ' . htmlspecialchars($e->getMessage());
        $_SESSION['flash_type'] = 'error';
        $audit_action = null;
    }
}

if (!empty($audit_action)) {
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address)
                  VALUES (?, ?, 'finance', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $audit_stmt->bind_param("isiss", $auth->getUserId(), $audit_action, $budget_id, json_encode($budget), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
}

header('Location: ' . BASE_URL . $redirect);
exit;
