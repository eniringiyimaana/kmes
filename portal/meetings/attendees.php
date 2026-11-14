<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('meetings.edit');

$db = Database::getInstance();

$meeting_id = (int)($_GET['meeting_id'] ?? 0);
if (!$meeting_id) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$meeting_stmt = $db->prepare("SELECT id, title, meeting_code FROM meetings WHERE id = ?");
$meeting_stmt->bind_param("i", $meeting_id);
$meeting_stmt->execute();
$meeting = $meeting_stmt->get_result()->fetch_assoc();
if (!$meeting) {
    header('Location: ' . BASE_URL . '/meetings/index.php');
    exit;
}

$allowed_roles = ['chairperson','secretary','member','observer','guest'];
$allowed_status = ['present','absent','excused'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'update_attendees') {
        // Bulk save: checkbox list of members + per-member role/status.
        // Live table has BOTH old cols (member_id NOT NULL, status, notes)
        // and new cols (attendee_name, role, attended) — write both so
        // meetings/view.php (new cols) keeps working.
        $del = $db->prepare("DELETE FROM meeting_attendees WHERE meeting_id = ?");
        $del->bind_param("i", $meeting_id);
        $del->execute();
        $del->close();
        
        $attendee_ids = isset($_POST['attendee_ids']) ? (array)$_POST['attendee_ids'] : [];
        $roles = isset($_POST['attendee_role']) ? (array)$_POST['attendee_role'] : [];
        $statuses = isset($_POST['attendee_status']) ? (array)$_POST['attendee_status'] : [];
        $attended_map = isset($_POST['attendee_attended']) ? (array)$_POST['attendee_attended'] : [];
        $notes = isset($_POST['attendee_notes']) ? (array)$_POST['attendee_notes'] : [];
        
        if (!empty($attendee_ids)) {
            $att_sql = "INSERT INTO meeting_attendees (meeting_id, member_id, contact_id, status, notes, attendee_name, role, attended) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $att_stmt = $db->prepare($att_sql);
            if ($att_stmt === false) {
                $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
                $_SESSION['flash_type'] = 'error';
            } else {
                $m_stmt = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) AS name FROM members WHERE id = ?");
                foreach ($attendee_ids as $member_id) {
                    $member_id = (int)$member_id;
                    if (!$member_id) continue;
                    $att_status = $statuses[$member_id] ?? 'present';
                    if (!in_array($att_status, $allowed_status, true)) $att_status = 'present';
                    $att_role = $roles[$member_id] ?? 'member';
                    if (!in_array($att_role, $allowed_roles, true)) $att_role = 'member';
                    $att_flag = isset($attended_map[$member_id]) ? 1 : 0;
                    $att_note_raw = $notes[$member_id] ?? '';
                    $att_note = ($att_note_raw !== '') ? sanitize($att_note_raw) : null;
                    $m_stmt->bind_param("i", $member_id);
                    $m_stmt->execute();
                    $m_row = $m_stmt->get_result()->fetch_assoc();
                    $att_name = $m_row ? $m_row['name'] : null;

                    // Shared identity: point the attendee row at the member's
                    // linked contact so meetings/view.php's contacts JOIN works.
                    $att_contact_id = getMemberContactId($member_id);
                    if ($att_contact_id <= 0) { $att_contact_id = null; }

                    $att_stmt->bind_param("iiissssi", $meeting_id, $member_id, $att_contact_id, $att_status, $att_note, $att_name, $att_role, $att_flag);
                    try { $att_stmt->execute(); }
                    catch (mysqli_sql_exception $e) {
                        error_log("meetings/attendees bulk save failed: " . $e->getMessage());
                        $_SESSION['flash_message'] = 'Error saving attendees: ' . $e->getMessage();
                        $_SESSION['flash_type'] = 'error';
                        break;
                    }
                }
                $att_stmt->close();
                if (!isset($_SESSION['flash_message'])) {
                    $_SESSION['flash_message'] = 'Attendees updated successfully.';
                    $_SESSION['flash_type'] = 'success';
                }
            }
        } else {
            $_SESSION['flash_message'] = 'Attendees updated successfully.';
            $_SESSION['flash_type'] = 'success';
        }
        
    } elseif ($action === 'add_attendee') {
        $member_id = (int)($_POST['member_id'] ?? 0);
        $att_status = sanitize($_POST['status'] ?? 'present');
        if (!in_array($att_status, $allowed_status, true)) $att_status = 'present';
        $att_role = sanitize($_POST['role'] ?? 'member');
        if (!in_array($att_role, $allowed_roles, true)) $att_role = 'member';
        $att_flag = isset($_POST['attended']) ? 1 : 0;

        if ($member_id <= 0) {
            $_SESSION['flash_message'] = 'Please select a member.';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Check if already exists
            $check = $db->prepare("SELECT id FROM meeting_attendees WHERE meeting_id = ? AND member_id = ?");
            $check->bind_param("ii", $meeting_id, $member_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $_SESSION['flash_message'] = 'This member is already an attendee.';
                $_SESSION['flash_type'] = 'warning';
            } else {
                $att_notes_raw = sanitize($_POST['notes'] ?? '');
                $att_notes = ($att_notes_raw !== '') ? $att_notes_raw : null;
                $m_stmt = $db->prepare("SELECT CONCAT(first_name, ' ', last_name) AS name FROM members WHERE id = ?");
                $m_stmt->bind_param("i", $member_id);
                $m_stmt->execute();
                $m_row = $m_stmt->get_result()->fetch_assoc();
                $att_name = $m_row ? $m_row['name'] : null;

                // Link the attendee to the member's shared contact row.
                $att_contact_id = getMemberContactId($member_id);
                if ($att_contact_id <= 0) { $att_contact_id = null; }

                $stmt = $db->prepare("INSERT INTO meeting_attendees (meeting_id, member_id, contact_id, status, notes, attendee_name, role, attended) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt === false) {
                    $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
                    $_SESSION['flash_type'] = 'error';
                } else {
                    $stmt->bind_param("iiissssi", $meeting_id, $member_id, $att_contact_id, $att_status, $att_notes, $att_name, $att_role, $att_flag);
                    try {
                        $stmt->execute();
                        $_SESSION['flash_message'] = 'Attendee added successfully.';
                        $_SESSION['flash_type'] = 'success';
                    } catch (mysqli_sql_exception $e) {
                        error_log("meetings/attendees add failed: " . $e->getMessage());
                        $_SESSION['flash_message'] = 'Error adding attendee: ' . $e->getMessage();
                        $_SESSION['flash_type'] = 'error';
                    }
                    $stmt->close();
                }
            }
            $check->close();
        }
    } elseif ($action === 'add_external') {
        // External guest (no member record): member_id NULL with
        // attendee_name/email filled (FK allows NULL after fix).
        $guest_name = sanitize($_POST['guest_name'] ?? '');
        $guest_email = sanitize($_POST['guest_email'] ?? '');
        // Optional link to an existing contact (guests are contacts, not members)
        $guest_contact_id = (int)($_POST['guest_contact_id'] ?? 0);
        $att_role = sanitize($_POST['role'] ?? 'guest');
        if (!in_array($att_role, $allowed_roles, true)) $att_role = 'guest';
        $att_status = sanitize($_POST['status'] ?? 'present');
        if (!in_array($att_status, $allowed_status, true)) $att_status = 'present';
        if ($guest_email !== '' && !filter_var($guest_email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_message'] = 'Invalid guest email format.';
            $_SESSION['flash_type'] = 'error';
        } elseif ($guest_name === '') {
            $_SESSION['flash_message'] = 'Guest name is required.';
            $_SESSION['flash_type'] = 'error';
        } else {
            $att_notes_raw = sanitize($_POST['notes'] ?? '');
            $att_notes = ($att_notes_raw !== '') ? $att_notes_raw : null;
            $guest_email_val = ($guest_email !== '') ? $guest_email : null;
            $att_flag = isset($_POST['attended']) ? 1 : 0;
            $null_member = null;
            $guest_contact = ($guest_contact_id > 0) ? $guest_contact_id : null;
            $stmt = $db->prepare("INSERT INTO meeting_attendees (meeting_id, member_id, contact_id, status, notes, attendee_name, attendee_email, role, attended) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt === false) {
                $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
                $_SESSION['flash_type'] = 'error';
            } else {
                $stmt->bind_param("iiisssssi", $meeting_id, $null_member, $guest_contact, $att_status, $att_notes, $guest_name, $guest_email_val, $att_role, $att_flag);
                try {
                    $stmt->execute();
                    $_SESSION['flash_message'] = 'Guest added successfully.';
                    $_SESSION['flash_type'] = 'success';
                } catch (mysqli_sql_exception $e) {
                    error_log("meetings/attendees add guest failed: " . $e->getMessage());
                    $_SESSION['flash_message'] = 'Error adding guest: ' . $e->getMessage();
                    $_SESSION['flash_type'] = 'error';
                }
                $stmt->close();
            }
        }
    } elseif ($action === 'remove_attendee') {
        $row_id = (int)($_POST['row_id'] ?? 0);
        if ($row_id > 0) {
            $stmt = $db->prepare("DELETE FROM meeting_attendees WHERE id = ? AND meeting_id = ?");
            $stmt->bind_param("ii", $row_id, $meeting_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['flash_message'] = 'Attendee removed.';
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    header('Location: ' . BASE_URL . '/meetings/attendees.php?meeting_id=' . $meeting_id);
    exit;
}

// Get current attendees with member names
$current_attendees = [];
$attendees_stmt = $db->prepare("SELECT ma.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number, m.phone, m.email, c.contact_code, " . contactNameSql('c') . " as contact_name FROM meeting_attendees ma LEFT JOIN members m ON ma.member_id = m.id AND ma.member_id > 0 LEFT JOIN contacts c ON ma.contact_id = c.id WHERE ma.meeting_id = ? ORDER BY ma.role, ma.attendee_name");
$attendees_stmt->bind_param("i", $meeting_id);
$attendees_stmt->execute();
$attendees_result = $attendees_stmt->get_result();
while ($att = $attendees_result->fetch_assoc()) {
    $current_attendees[$att['id']] = $att;
}

// Get all active members for selection
$members_result = $db->query("SELECT m.id, CONCAT(m.first_name, ' ', m.last_name) as name, m.member_number, m.status FROM members m WHERE m.status = 'active' ORDER BY m.first_name, m.last_name");

// Contacts, for linking an external guest to the shared registry.
$guest_contacts = getContactOptions();
$member_ids_in_meeting = [];
foreach ($current_attendees as $row) {
    if (!empty($row['member_id']) && (int)$row['member_id'] > 0) $member_ids_in_meeting[(int)$row['member_id']] = true;
}

$status_options = ['present', 'absent', 'excused'];
$role_options = ['chairperson','secretary','member','observer','guest'];
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-users"></i> Meeting Attendees
            </h1>
            <p class="text-gray-500 text-sm">
                <?php echo htmlspecialchars($meeting['meeting_code']); ?> - <?php echo htmlspecialchars($meeting['title']); ?>
            </p>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Current Attendees -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Current Attendees (<?php echo count($current_attendees); ?>)</h3>
    
    <?php if (empty($current_attendees)): ?>
    <p class="text-gray-500 text-sm">No attendees assigned to this meeting.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Attendee</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Role</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Notes</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($current_attendees as $row_id => $att_data): ?>
                <?php $display_name = $att_data['attendee_name'] ?: $att_data['member_name'] ?: 'Unknown'; ?>
                <tr class="border-b border-gray-100">
                    <td class="py-2 font-medium text-gray-800">
                        <?php echo htmlspecialchars($display_name); ?>
                        <?php if (!empty($att_data['member_number'])): ?>
                        <span class="block text-xs font-normal text-gray-500">#<?php echo htmlspecialchars($att_data['member_number']); ?></span>
                        <?php elseif (!empty($att_data['attendee_email'])): ?>
                        <span class="block text-xs font-normal text-gray-500"><?php echo htmlspecialchars($att_data['attendee_email']); ?></span>
                        <?php elseif (empty($att_data['member_id'])): ?>
                        <span class="block text-xs font-normal text-gray-500">Guest</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($att_data['role'] ?? 'member')); ?><?php if (!empty($att_data['attended'])): ?> <span class="text-green-600" title="Marked attended"><i class="fa-solid fa-check"></i></span><?php endif; ?></td>
                    <td class="py-2">
                        <?php echo getStatusBadge($att_data['status']); ?>
                    </td>
                    <td class="py-2 text-sm text-gray-500">
                        <?php echo htmlspecialchars($att_data['notes'] ?? ''); ?>
                    </td>
                    <td class="py-2">
                        <form method="POST" onsubmit="return confirm('Remove this attendee?')" class="inline">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="remove_attendee">
                            <input type="hidden" name="row_id" value="<?php echo (int)$row_id; ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fa-solid fa-trash-can"></i> Remove
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- Manage Attendees Form -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Manage Attendees</h3>
    <p class="text-sm text-gray-500 mb-4">Tick members, set role/status, then Save.</p>
    
    <form method="POST" class="space-y-4">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="update_attendees">
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 max-h-96 overflow-y-auto border border-gray-200 rounded-lg p-3">
            <?php 
            $members_result->data_seek(0);
            while ($m = $members_result->fetch_assoc()):
                $mid = (int)$m['id'];
                $existing = null;
                foreach ($current_attendees as $row) {
                    if ((int)($row['member_id'] ?? 0) === $mid) { $existing = $row; break; }
                }
                $is_attendee = $existing !== null;
                $status = $existing['status'] ?? 'present';
                $role = $existing['role'] ?? 'member';
                $attended = !empty($existing['attended']);
                $notes = $existing['notes'] ?? '';
            ?>
            <div class="flex items-start gap-3 p-3 border border-gray-200 rounded-lg <?php echo $is_attendee ? 'bg-blue-50 border-blue-300' : 'hover:bg-gray-50'; ?>">
                <input type="checkbox" name="attendee_ids[]" value="<?php echo $mid; ?>" 
                       <?php echo $is_attendee ? 'checked' : ''; ?>
                       class="mt-1">
                <div class="flex-1 min-w-0">
                    <label class="font-medium text-gray-800 cursor-pointer">
                        <?php echo htmlspecialchars($m['name']); ?>
                    </label>
                    <p class="text-xs text-gray-500">#<?php echo htmlspecialchars($m['member_number']); ?></p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <select name="attendee_role[<?php echo $mid; ?>]" title="Role" class="text-xs border border-gray-300 rounded px-1 py-0.5">
                            <?php foreach ($role_options as $ro): ?>
                            <option value="<?php echo $ro; ?>" <?php echo ($role === $ro) ? 'selected' : ''; ?>><?php echo ucfirst($ro); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="attendee_status[<?php echo $mid; ?>]" title="Status" class="text-xs border border-gray-300 rounded px-1 py-0.5">
                            <?php foreach ($status_options as $so): ?>
                            <option value="<?php echo $so; ?>" <?php echo ($status === $so) ? 'selected' : ''; ?>>
                                <?php echo ucfirst($so); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <label class="text-xs text-gray-600 flex items-center gap-1"><input type="checkbox" name="attendee_attended[<?php echo $mid; ?>]" value="1" <?php echo $attended ? 'checked' : ''; ?>> Attended</label>
                        <input type="text" name="attendee_notes[<?php echo $mid; ?>]" 
                               class="text-xs border border-gray-300 rounded px-1 py-0.5 flex-1 min-w-[60px]"
                               placeholder="Notes" value="<?php echo htmlspecialchars($notes); ?>">
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        
        <div class="flex gap-3 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Save Attendees
            </button>
            <a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo $meeting_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>

<!-- Quick add: single member -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Add Member</h3>
    <form method="POST" class="flex flex-wrap items-end gap-3">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="add_attendee">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Member</label>
            <select name="member_id" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5">
                <option value="0">Select member...</option>
                <?php
                $members_result->data_seek(0);
                while ($mo = $members_result->fetch_assoc()):
                    if (isset($member_ids_in_meeting[(int)$mo['id']])) continue;
                ?>
                <option value="<?php echo (int)$mo['id']; ?>"><?php echo htmlspecialchars($mo['name']); ?> (#<?php echo htmlspecialchars($mo['member_number']); ?>)</option>
                <?php endwhile; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Role</label>
            <select name="role" class="text-sm border border-gray-300 rounded px-2 py-1.5">
                <?php foreach ($role_options as $ro): ?>
                <option value="<?php echo $ro; ?>" <?php echo $ro === 'member' ? 'selected' : ''; ?>><?php echo ucfirst($ro); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select name="status" class="text-sm border border-gray-300 rounded px-2 py-1.5">
                <?php foreach ($status_options as $so): ?>
                <option value="<?php echo $so; ?>"><?php echo ucfirst($so); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <label class="text-sm text-gray-600 flex items-center gap-1 pb-2"><input type="checkbox" name="attended" value="1"> Attended</label>
        <input type="text" name="notes" placeholder="Notes (optional)" class="text-sm border border-gray-300 rounded px-2 py-1.5 flex-1 min-w-[140px]">
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-1.5 rounded-lg text-sm font-medium"><i class="fa-solid fa-plus"></i> Add</button>
    </form>
</div>

<!-- Quick add: external guest -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Add External Guest</h3>
    <form method="POST" class="flex flex-wrap items-end gap-3">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="add_external">
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Guest name *</label>
            <input type="text" name="guest_name" required placeholder="e.g. Jane Doe" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5">
        </div>
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Guest email</label>
            <input type="email" name="guest_email" placeholder="optional" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5">
        </div>
        <div class="flex-1 min-w-[160px]">
            <label class="block text-xs font-medium text-gray-600 mb-1">Or link a contact</label>
            <select name="guest_contact_id" class="w-full text-sm border border-gray-300 rounded px-2 py-1.5">
                <option value="0">- none -</option>
                <?php if ($guest_contacts): while ($gc = $guest_contacts->fetch_assoc()): ?>
                <option value="<?php echo (int)$gc['id']; ?>"><?php echo htmlspecialchars(contactDisplayName($gc) . ' (' . $gc['contact_code'] . ')'); ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Role</label>
            <select name="role" class="text-sm border border-gray-300 rounded px-2 py-1.5">
                <?php foreach ($role_options as $ro): ?>
                <option value="<?php echo $ro; ?>" <?php echo $ro === 'guest' ? 'selected' : ''; ?>><?php echo ucfirst($ro); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Status</label>
            <select name="status" class="text-sm border border-gray-300 rounded px-2 py-1.5">
                <?php foreach ($status_options as $so): ?>
                <option value="<?php echo $so; ?>"><?php echo ucfirst($so); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <label class="text-sm text-gray-600 flex items-center gap-1 pb-2"><input type="checkbox" name="attended" value="1"> Attended</label>
        <input type="text" name="notes" placeholder="Notes (optional)" class="text-sm border border-gray-300 rounded px-2 py-1.5 flex-1 min-w-[140px]">
        <button type="submit" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-1.5 rounded-lg text-sm font-medium"><i class="fa-solid fa-plus"></i> Add Guest</button>
    </form>
</div>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Meeting Attendees', 'Manage attendees for ' . htmlspecialchars($meeting['title']), $content);
?>