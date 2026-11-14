<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('activities.edit');
$db = Database::getInstance();
$activity_id = (int)($_GET['activity_id'] ?? 0);
if (!$activity_id) { header('Location: ' . BASE_URL . '/activities/index.php'); exit; }
$act_stmt = $db->prepare("SELECT id, title, activity_code FROM activities WHERE id = ?");
$act_stmt->bind_param("i", $activity_id);
$act_stmt->execute();
$activity = $act_stmt->get_result()->fetch_assoc();
if (!$activity) { header('Location: ' . BASE_URL . '/activities/index.php'); exit; }
$allowed_roles = ['attendee','speaker','facilitator','organizer','observer','vip'];
$allowed_types = ['document','photo','video','equipment','material','other'];
// POST handlers appended in parts below.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');
    if ($action === 'add_participant') {
        $cid_raw = (int)($_POST['contact_id'] ?? 0);
        $contact_id = $cid_raw > 0 ? $cid_raw : null;
        $p_name = sanitize($_POST['participant_name'] ?? '');
        $p_email = sanitize($_POST['participant_email'] ?? '');
        $p_phone = sanitize($_POST['participant_phone'] ?? '');
        $p_org = sanitize($_POST['organization'] ?? '');
        $p_role = sanitize($_POST['role'] ?? 'attendee');
        if (!in_array($p_role, $allowed_roles, true)) $p_role = 'attendee';
        $p_attended = isset($_POST['attended']) ? 1 : 0;
        $nr = sanitize($_POST['notes'] ?? '');
        $p_notes = ($nr !== '') ? $nr : null;
        if ($contact_id !== null) {
            $cs = $db->prepare("SELECT organization_name, contact_first_name, contact_last_name, email, phone FROM contacts WHERE id = ?");
            $cs->bind_param("i", $contact_id);
            $cs->execute();
            $cr = $cs->get_result()->fetch_assoc();
            $cs->close();
            if ($cr) {
                if ($p_name === '') $p_name = trim(($cr['contact_first_name'] ?? '') . ' ' . ($cr['contact_last_name'] ?? '')) ?: ($cr['organization_name'] ?? '');
                if ($p_email === '') $p_email = $cr['email'] ?? '';
                if ($p_phone === '') $p_phone = $cr['phone'] ?? '';
                if ($p_org === '') $p_org = $cr['organization_name'] ?? '';
            }
        }
        $p_name = ($p_name !== '') ? $p_name : null;
        $p_email = ($p_email !== '' && filter_var($p_email, FILTER_VALIDATE_EMAIL)) ? $p_email : null;
        $p_phone = ($p_phone !== '') ? $p_phone : null;
        $p_org = ($p_org !== '') ? $p_org : null;
        if ($p_name === null && $contact_id === null) {
            $_SESSION['flash_message'] = 'Participant name (or a contact) is required.';
            $_SESSION['flash_type'] = 'error';
        } else {
            $st = $db->prepare("INSERT INTO activity_participants (activity_id, contact_id, participant_name, participant_email, participant_phone, organization, role, attended, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($st === false) { $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error; $_SESSION['flash_type'] = 'error'; }
            else {
                $st->bind_param("iisssssis", $activity_id, $contact_id, $p_name, $p_email, $p_phone, $p_org, $p_role, $p_attended, $p_notes);
                try { $st->execute(); logActivityAudit($db, $auth, 'added_activity_participant', $activity_id, ['participant' => $p_name, 'role' => $p_role]); $_SESSION['flash_message'] = 'Participant added.'; $_SESSION['flash_type'] = 'success'; }
                catch (mysqli_sql_exception $e) { error_log("act participants add: " . $e->getMessage()); $_SESSION['flash_message'] = 'Error: ' . $e->getMessage(); $_SESSION['flash_type'] = 'error'; }
                $st->close();
            }
        }
    } elseif ($action === 'remove_participant') {
        $rid = (int)($_POST['row_id'] ?? 0);
        if ($rid > 0) { $st = $db->prepare("DELETE FROM activity_participants WHERE id = ? AND activity_id = ?"); $st->bind_param("ii", $rid, $activity_id); $st->execute(); $st->close(); logActivityAudit($db, $auth, 'removed_activity_participant', $activity_id, ['participant_id' => $rid]); $_SESSION['flash_message'] = 'Participant removed.'; $_SESSION['flash_type'] = 'success'; }
    } elseif ($action === 'toggle_attended') {
        $rid = (int)($_POST['row_id'] ?? 0);
        if ($rid > 0) { $st = $db->prepare("UPDATE activity_participants SET attended = 1 - COALESCE(attended,0) WHERE id = ? AND activity_id = ?"); $st->bind_param("ii", $rid, $activity_id); $st->execute(); $st->close(); logActivityAudit($db, $auth, 'updated_activity_participant', $activity_id, ['participant_id' => $rid]); $_SESSION['flash_message'] = 'Attendance updated.'; $_SESSION['flash_type'] = 'success'; }
    } elseif ($action === 'add_item') {
        $item = sanitize($_POST['item'] ?? '');
        if ($item === '') { $_SESSION['flash_message'] = 'Checklist item text is required.'; $_SESSION['flash_type'] = 'error'; }
        else {
            $st = $db->prepare("INSERT INTO activity_checklist (activity_id, item, completed) VALUES (?, ?, 0)");
            if ($st === false) { $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error; $_SESSION['flash_type'] = 'error'; }
            else {
                $st->bind_param("is", $activity_id, $item);
                try { $st->execute(); logActivityAudit($db, $auth, 'added_activity_checklist_item', $activity_id, ['item' => $item]); $_SESSION['flash_message'] = 'Checklist item added.'; $_SESSION['flash_type'] = 'success'; }
                catch (mysqli_sql_exception $e) { error_log("act checklist add: " . $e->getMessage()); $_SESSION['flash_message'] = 'Error: ' . $e->getMessage(); $_SESSION['flash_type'] = 'error'; }
                $st->close();
            }
        }
    } elseif ($action === 'toggle_item') {
        $rid = (int)($_POST['row_id'] ?? 0);
        if ($rid > 0) { $uid = $auth->getUserId(); $st = $db->prepare("UPDATE activity_checklist SET completed = 1 - COALESCE(completed,0), completed_by = CASE WHEN COALESCE(completed,0)=0 THEN ? ELSE completed_by END, completed_at = CASE WHEN COALESCE(completed,0)=0 THEN NOW() ELSE NULL END WHERE id = ? AND activity_id = ?"); $st->bind_param("iii", $uid, $rid, $activity_id); $st->execute(); $st->close(); logActivityAudit($db, $auth, 'updated_activity_checklist_item', $activity_id, ['item_id' => $rid]); $_SESSION['flash_message'] = 'Checklist updated.'; $_SESSION['flash_type'] = 'success'; }
    } elseif ($action === 'remove_item') {
        $rid = (int)($_POST['row_id'] ?? 0);
        if ($rid > 0) { $st = $db->prepare("DELETE FROM activity_checklist WHERE id = ? AND activity_id = ?"); $st->bind_param("ii", $rid, $activity_id); $st->execute(); $st->close(); logActivityAudit($db, $auth, 'removed_activity_checklist_item', $activity_id, ['item_id' => $rid]); $_SESSION['flash_message'] = 'Checklist item removed.'; $_SESSION['flash_type'] = 'success'; }
    } elseif ($action === 'add_resource') {
        $rn = sanitize($_POST['resource_name'] ?? '');
        $rt = sanitize($_POST['resource_type'] ?? 'document');
        if (!in_array($rt, $allowed_types, true)) $rt = 'document';
        $dr = sanitize($_POST['description'] ?? '');
        $rd = ($dr !== '') ? $dr : null;
        $fp = null;
        if (isset($_FILES['resource_file']) && ($_FILES['resource_file']['error'] ?? 4) !== 4) {
            $up = uploadFile($_FILES['resource_file'], 'uploads/documents', null);
            if (!$up['success']) { $_SESSION['flash_message'] = 'Upload failed: ' . ($up['message'] ?? 'error'); $_SESSION['flash_type'] = 'error'; header('Location: ' . BASE_URL . '/activities/manage.php?activity_id=' . $activity_id); exit; }
            $fp = $up['path'];
        }
        if ($rn === '') { $_SESSION['flash_message'] = 'Resource name is required.'; $_SESSION['flash_type'] = 'error'; }
        else {
            $st = $db->prepare("INSERT INTO activity_resources (activity_id, resource_name, resource_type, file_path, description) VALUES (?, ?, ?, ?, ?)");
            if ($st === false) { $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error; $_SESSION['flash_type'] = 'error'; }
            else {
                $st->bind_param("issss", $activity_id, $rn, $rt, $fp, $rd);
                try {
                    $st->execute();
                    $resource_id = (int)$db->lastInsertId();

                    // Mirror file-backed resources into the Documents module so
                    // they are visible and manageable there too. Falls back to
                    // NULL when the Documents schema cannot accept the row.
                    $document_id = null;
                    if ($fp !== null) {
                        $document_id = mirrorActivityResourceToDocuments(
                            $db, $auth, $activity_id, $rn, $rd, $fp,
                            is_file(BASE_PATH . '/' . $fp) ? (int)filesize(BASE_PATH . '/' . $fp) : 0
                        );
                        if ($document_id && dbColumnExists('activity_resources', 'document_id')) {
                            $lnk = $db->prepare("UPDATE activity_resources SET document_id = ? WHERE id = ?");
                            if ($lnk) { $lnk->bind_param("ii", $document_id, $resource_id); $lnk->execute(); }
                        }
                    }

                    logActivityAudit($db, $auth, 'added_activity_resource', $activity_id, ['resource' => $rn, 'file' => $fp]);
                    $_SESSION['flash_message'] = 'Resource added.'; $_SESSION['flash_type'] = 'success';
                }
                catch (mysqli_sql_exception $e) { error_log("act resource add: " . $e->getMessage()); $_SESSION['flash_message'] = 'Error: ' . $e->getMessage(); $_SESSION['flash_type'] = 'error'; }
                $st->close();
            }
        }
    } elseif ($action === 'remove_resource') {
        $rid = (int)($_POST['row_id'] ?? 0);
        if ($rid > 0) {
            $has_doc = dbColumnExists('activity_resources', 'document_id');
            $fs = $db->prepare("SELECT file_path" . ($has_doc ? ", document_id" : "") . " FROM activity_resources WHERE id = ? AND activity_id = ?");
            $fs->bind_param("ii", $rid, $activity_id); $fs->execute();
            $fr = $fs->get_result()->fetch_assoc(); $fs->close();
            if ($fr && !empty($fr['file_path'])) { $full = BASE_PATH . '/' . $fr['file_path']; if (is_file($full)) @unlink($full); }
            // Remove the mirrored Documents row (it shares the same file).
            if (!empty($fr['document_id'])) {
                $dd = $db->prepare("DELETE FROM documents WHERE id = ?");
                if ($dd) { $dd->bind_param("i", $fr['document_id']); $dd->execute(); }
            }
            $st = $db->prepare("DELETE FROM activity_resources WHERE id = ? AND activity_id = ?");
            $st->bind_param("ii", $rid, $activity_id); $st->execute(); $st->close();
            logActivityAudit($db, $auth, 'removed_activity_resource', $activity_id, ['resource_id' => $rid]);
            $_SESSION['flash_message'] = 'Resource removed.'; $_SESSION['flash_type'] = 'success';
        }
    }
    header('Location: ' . BASE_URL . '/activities/manage.php?activity_id=' . $activity_id);
    exit;
}
// Lists
$participants = [];
$ps = $db->prepare("SELECT ap.*, c.organization_name AS c_org, c.contact_first_name, c.contact_last_name FROM activity_participants ap LEFT JOIN contacts c ON ap.contact_id = c.id WHERE ap.activity_id = ? ORDER BY ap.role, ap.participant_name");
$ps->bind_param("i", $activity_id); $ps->execute();
$pr = $ps->get_result(); while ($row = $pr->fetch_assoc()) $participants[] = $row; $ps->close();
$checklist = [];
$qs = $db->prepare("SELECT ac.*, CONCAT(u.first_name,' ',u.last_name) AS done_by FROM activity_checklist ac LEFT JOIN users u ON ac.completed_by = u.id WHERE ac.activity_id = ? ORDER BY ac.id");
$qs->bind_param("i", $activity_id); $qs->execute();
$qr = $qs->get_result(); while ($row = $qr->fetch_assoc()) $checklist[] = $row; $qs->close();
$resources = [];
$rs = $db->prepare("SELECT * FROM activity_resources WHERE activity_id = ? ORDER BY id");
$rs->bind_param("i", $activity_id); $rs->execute();
$rr = $rs->get_result(); while ($row = $rr->fetch_assoc()) $resources[] = $row; $rs->close();
$contacts = $db->query("SELECT id, organization_name, contact_first_name, contact_last_name FROM contacts WHERE status='active' ORDER BY organization_name, contact_first_name LIMIT 500");
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);
ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo $activity_id; ?>" class="text-gray-600 hover:text-gray-800"><i class="fa-solid fa-arrow-left text-xl"></i></a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-gears"></i> Manage Activity</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($activity['activity_code']); ?> - <?php echo htmlspecialchars($activity['title']); ?></p>
        </div>
    </div>
</div>
<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>"><?php echo htmlspecialchars($flash_message); ?></div>
<?php endif; ?>
<!-- Participants -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Participants (<?php echo count($participants); ?>)</h3>
    <?php if ($participants): ?>
    <div class="overflow-x-auto mb-4"><table class="w-full text-sm"><thead><tr class="text-left text-xs text-gray-500 uppercase">
        <th class="py-2">Name</th><th class="py-2">Role</th><th class="py-2">Contact</th><th class="py-2">Attended</th><th class="py-2">Actions</th>
    </tr></thead><tbody>
        <?php foreach ($participants as $p): ?>
        <tr class="border-t border-gray-100">
            <td class="py-2 font-medium text-gray-800"><?php echo htmlspecialchars($p['participant_name'] ?: 'Unknown'); ?>
                <?php if (!empty($p['organization'])): ?><span class="block text-xs font-normal text-gray-500"><?php echo htmlspecialchars($p['organization']); ?></span><?php endif; ?>
            </td>
            <td class="py-2 text-gray-600"><?php echo ucfirst(htmlspecialchars($p['role'] ?? 'attendee')); ?></td>
            <td class="py-2 text-gray-500 text-xs"><?php echo htmlspecialchars($p['participant_email'] ?? ''); ?></td>
            <td class="py-2"><?php if (!empty($p['attended'])): ?><span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-600">Yes</span><?php else: ?><span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">No</span><?php endif; ?></td>
            <td class="py-2"><div class="flex gap-2">
                <form method="POST" class="inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_attended"><input type="hidden" name="row_id" value="<?php echo (int)$p['id']; ?>"><button class="text-xs text-blue-600 hover:underline">Toggle</button></form>
                <form method="POST" class="inline" onsubmit="return confirm('Remove?')"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="remove_participant"><input type="hidden" name="row_id" value="<?php echo (int)$p['id']; ?>"><button class="text-xs text-red-600 hover:underline">Remove</button></form>
            </div></td>
        </tr>
        <?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="text-sm text-gray-500 mb-4">No participants yet.</p><?php endif; ?>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="add_participant">
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Link contact (optional)</label>
            <select name="contact_id" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"><option value="0">Manual entry...</option>
            <?php if ($contacts): while ($c = $contacts->fetch_assoc()): ?>
            <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars(($c['organization_name'] ? $c['organization_name'] . ' - ' : '') . ($c['contact_first_name'] ?? '') . ' ' . ($c['contact_last_name'] ?? '')); ?></option>
            <?php endwhile; endif; ?></select></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Name *</label><input type="text" name="participant_name" placeholder="Full name" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Role</label><select name="role" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"><?php foreach ($allowed_roles as $r): ?><option value="<?php echo $r; ?>"><?php echo ucfirst($r); ?></option><?php endforeach; ?></select></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Email</label><input type="email" name="participant_email" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Phone</label><input type="text" name="participant_phone" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Organization</label><input type="text" name="organization" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div class="md:col-span-2"><label class="block text-xs font-medium text-gray-600 mb-1">Notes</label><input type="text" name="notes" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div class="flex items-end gap-3"><label class="text-sm text-gray-600 flex items-center gap-1 pb-2"><input type="checkbox" name="attended" value="1"> Attended</label>
        <button class="bg-green-600 hover:bg-green-700 text-white px-4 py-1.5 rounded-lg text-sm font-medium"><i class="fa-solid fa-plus"></i> Add Participant</button></div>
    </form>
</div>


<!-- Checklist -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-list-check"></i> Checklist (<?php echo count($checklist); ?>)</h3>
    <?php if ($checklist): ?><div class="space-y-2 mb-4">
        <?php foreach ($checklist as $c): ?>
        <div class="flex items-center gap-3 p-2 rounded <?php echo !empty($c['completed']) ? 'bg-green-50' : 'bg-gray-50'; ?>">
            <form method="POST"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_item"><input type="hidden" name="row_id" value="<?php echo (int)$c['id']; ?>"><button title="Toggle" class="text-lg"><?php echo !empty($c['completed']) ? '✅' : '⬜'; ?></button></form>
            <span class="flex-1 text-sm <?php echo !empty($c['completed']) ? 'line-through text-gray-400' : 'text-gray-800'; ?>"><?php echo htmlspecialchars($c['item']); ?></span>
            <?php if (!empty($c['done_by'])): ?><span class="text-xs text-gray-400">by <?php echo htmlspecialchars($c['done_by']); ?></span><?php endif; ?>
            <form method="POST" onsubmit="return confirm('Remove?')"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="remove_item"><input type="hidden" name="row_id" value="<?php echo (int)$c['id']; ?>"><button class="text-xs text-red-600 hover:underline">Remove</button></form>
        </div>
        <?php endforeach; ?>
    </div><?php else: ?><p class="text-sm text-gray-500 mb-4">No checklist items yet.</p><?php endif; ?>
    <form method="POST" class="flex gap-2"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="add_item">
        <input type="text" name="item" required maxlength="200" placeholder="New checklist item..." class="flex-1 text-sm border border-gray-300 rounded px-3 py-2">
        <button class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fa-solid fa-plus"></i> Add</button>
    </form>
</div>
<!-- Resources -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-paperclip"></i> Resources (<?php echo count($resources); ?>)</h3>
    <?php if ($resources): ?><div class="space-y-2 mb-4">
        <?php foreach ($resources as $r): ?>
        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
            <div><p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($r['resource_name']); ?></p>
            <p class="text-xs text-gray-500"><?php echo ucfirst(htmlspecialchars($r['resource_type'] ?? 'document')); ?><?php if (!empty($r['description'])): ?> - <?php echo htmlspecialchars($r['description']); ?><?php endif; ?></p></div>
            <div class="flex items-center gap-3">
                <?php if (!empty($r['file_path'])): ?><a class="text-xs text-blue-600 hover:underline" href="<?php echo BASE_URL . '/' . htmlspecialchars($r['file_path']); ?>" target="_blank"><i class="fa-solid fa-download"></i> File</a><?php endif; ?>
                <?php if (!empty($r['document_id'])): ?><a class="text-xs text-gray-500 hover:underline" href="<?php echo BASE_URL; ?>/documents/view.php?id=<?php echo (int)$r['document_id']; ?>"><i class="fa-solid fa-folder-open"></i> In Documents</a><?php endif; ?>
                <form method="POST" onsubmit="return confirm('Remove?')"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="remove_resource"><input type="hidden" name="row_id" value="<?php echo (int)$r['id']; ?>"><button class="text-xs text-red-600 hover:underline">Remove</button></form>
            </div>
        </div>
        <?php endforeach; ?>
    </div><?php else: ?><p class="text-sm text-gray-500 mb-4">No resources yet.</p><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-4 gap-3">
        <?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="add_resource">
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Name *</label><input type="text" name="resource_name" required maxlength="100" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Type</label><select name="resource_type" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"><?php foreach ($allowed_types as $t): ?><option value="<?php echo $t; ?>"><?php echo ucfirst($t); ?></option><?php endforeach; ?></select></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">File (optional)</label><input type="file" name="resource_file" class="w-full text-xs border border-gray-300 rounded px-2 py-1.5"></div>
        <div><label class="block text-xs font-medium text-gray-600 mb-1">Description</label><input type="text" name="description" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5"></div>
        <div class="md:col-span-4"><button class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-1.5 rounded-lg text-sm font-medium"><i class="fa-solid fa-plus"></i> Add Resource</button></div>
    </form>
</div>
<?php $content = ob_get_clean(); renderPage('Manage Activity', 'Participants, checklist and resources', $content); ?>