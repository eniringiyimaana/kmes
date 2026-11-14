<?php
/**
 * Delete an activity.
 *
 * POST + CSRF + activities.delete only - mirrors announcements/delete.php.
 * Sub-records (participants, checklist, resources + their files) cascade from
 * the activities foreign keys; mirrored document rows are cleaned up here.
 */
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('activities.delete');

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/activities/index.php');
    exit;
}

CSRF::validateRequest();

$activity_id = (int)($_POST['activity_id'] ?? 0);

if (!$activity_id) {
    header('Location: ' . BASE_URL . '/activities/index.php');
    exit;
}

// Snapshot the activity for the audit trail before it disappears.
$stmt = $db->prepare("SELECT * FROM activities WHERE id = ?");
$stmt->bind_param("i", $activity_id);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();

if ($activity) {
    // Resource files are not cascade-deleted by the FK, and activity resources
    // are mirrored into the Documents module (source_module = 'activities'),
    // so remove both together.
    $has_document_id = dbColumnExists('activity_resources', 'document_id');
    $res_stmt = $db->prepare("SELECT id, file_path" . ($has_document_id ? ", document_id" : "") . " FROM activity_resources WHERE activity_id = ?");
    $res_stmt->bind_param("i", $activity_id);
    $res_stmt->execute();
    $res = $res_stmt->get_result();

    $doc_ids = [];
    while ($r = $res->fetch_assoc()) {
        if (!empty($r['file_path'])) {
            $full = BASE_PATH . '/' . $r['file_path'];
            if (is_file($full)) { @unlink($full); }
        }
        if (!empty($r['document_id'])) { $doc_ids[] = (int)$r['document_id']; }
    }
    $res_stmt->close();

    // Remove the mirrored Documents rows (they share the resource's file).
    foreach ($doc_ids as $doc_id) {
        $del = $db->prepare("DELETE FROM documents WHERE id = ?");
        if ($del) { $del->bind_param("i", $doc_id); $del->execute(); }
    }

    $del_stmt = $db->prepare("DELETE FROM activities WHERE id = ?");
    $del_stmt->bind_param("i", $activity_id);
    $del_stmt->execute();

    logActivityAudit($db, $auth, 'deleted_activity', $activity_id, null, [
        'activity_code' => $activity['activity_code'] ?? null,
        'title'         => $activity['title'] ?? null,
        'activity_type' => $activity['activity_type'] ?? null,
        'status'        => $activity['status'] ?? null,
    ]);

    $_SESSION['flash_message'] = "Activity '" . ($activity['title'] ?? '') . "' deleted successfully.";
    $_SESSION['flash_type'] = 'success';
} else {
    $_SESSION['flash_message'] = "Activity not found.";
    $_SESSION['flash_type'] = 'error';
}

header('Location: ' . BASE_URL . '/activities/index.php');
exit;
