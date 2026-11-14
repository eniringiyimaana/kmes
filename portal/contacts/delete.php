<?php
/**
 * Delete a contact.
 *
 * Mirrors members/delete.php: POST only, CSRF protected and permission checked.
 * The old implementation deleted on a GET request (contacts/index.php?delete=N)
 * with no permission check and no CSRF token, so any signed-in user - or a
 * crafted link - could destroy a contact.
 */
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Same rule as the Delete buttons in index.php / view.php
if (!$auth->hasAnyPermission(['contacts.delete', 'manage_contacts', 'members.delete'])) {
    $auth->requirePermission('contacts.delete');
}

// Never mutate data on GET
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/contacts/index.php');
    exit;
}

CSRF::validateRequest();

$contact_id = (int)($_POST['contact_id'] ?? 0);

if (!$contact_id) {
    $_SESSION['flash_message'] = "No contact selected.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/contacts/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM contacts WHERE id = ?");
$stmt->bind_param("i", $contact_id);
$stmt->execute();
$contact = $stmt->get_result()->fetch_assoc();

if (!$contact) {
    $_SESSION['flash_message'] = "Contact not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/contacts/index.php');
    exit;
}

$name = $contact['organization_name'] ?: trim($contact['contact_first_name'] . ' ' . $contact['contact_last_name']);

// Delete (contact_activities / contact_relationships / tag + skill links cascade)
$delete = $db->prepare("DELETE FROM contacts WHERE id = ?");
$delete->bind_param("i", $contact_id);
$delete->execute();

// Log audit
$audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, ip_address)
              VALUES (?, 'deleted_contact', 'contacts', ?, ?, ?)";
$audit = $db->prepare($audit_sql);
$old_values = json_encode($contact);
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$audit->bind_param("iiss", $auth->getUserId(), $contact_id, $old_values, $ip);
$audit->execute();

$_SESSION['flash_message'] = "Contact <strong>" . htmlspecialchars($name) . "</strong> has been deleted.";
$_SESSION['flash_type'] = 'success';

header('Location: ' . BASE_URL . '/contacts/index.php');
exit;
?>