<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('certificates.create');

$db = Database::getInstance();
$error = '';

// Get members for dropdown
$members = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number FROM members WHERE status = 'active' ORDER BY first_name");

// Get training registrations for dropdown
$registrations = $db->query("
    SELECT tr.id, 
           CONCAT(m.first_name, ' ', m.last_name) as member_name,
           tc.course_name,
           ts.session_code
    FROM training_registrations tr
    JOIN members m ON tr.member_id = m.id
    JOIN training_sessions ts ON tr.session_id = ts.id
    JOIN training_courses tc ON ts.course_id = tc.id
    WHERE tr.attendance_status = 'completed' AND tr.certificate_issued = 0
    ORDER BY tr.created_at DESC
");

// Capacity building participants who completed a program but have no
// certificate yet. These come from the unified capacity building module
// (program_participants) rather than the legacy training_registrations chain.
$completions = $db->query("
    SELECT pp.id as participant_id, pp.registration_date, pp.contact_id,
           COALESCE(NULLIF(c.organization_name, ''), CONCAT_WS(' ', NULLIF(c.contact_first_name, ''), NULLIF(c.contact_last_name, ''))) as contact_name,
           c.contact_code,
           tp.id as program_id, tp.program_code, tp.title as program_title, tp.program_type,
           m.id as member_id
    FROM program_participants pp
    JOIN training_programs tp ON pp.program_id = tp.id
    LEFT JOIN contacts c ON pp.contact_id = c.id
    LEFT JOIN members m ON m.contact_id = c.id
    WHERE pp.status = 'completed' AND pp.contact_id IS NOT NULL AND pp.certificate_issued = 0
    ORDER BY tp.title, c.contact_first_name, c.contact_last_name
");

$certificate_types = ['training', 'apprenticeship', 'skill', 'other'];

function generateCertificateNumber() {
    $year = date('Y');
    $db = Database::getInstance();
    $result = $db->query("SELECT COUNT(*) as count FROM certificates WHERE certificate_number LIKE 'CERT-$year%'");
    $row = $result->fetch_assoc();
    $number = ($row['count'] ?? 0) + 1;

    // Skip numbers that already exist - the column is UNIQUE, so a collision
    // would otherwise abort the INSERT.
    do {
        $candidate = 'CERT-' . $year . '-' . str_pad($number, 5, '0', STR_PAD_LEFT);
        $check = $db->prepare("SELECT id FROM certificates WHERE certificate_number = ?");
        $check->bind_param("s", $candidate);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $number++;
    } while ($exists);

    return $candidate;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    // The read-only Certificate Number field is submitted with the form, so an
    // empty value means "generate one" - using ?? alone stored a blank number.
    $posted_certificate_number = sanitize($_POST['certificate_number'] ?? '');
    $certificate_number = ($posted_certificate_number !== '') ? $posted_certificate_number : generateCertificateNumber();
    $member_id = (int)($_POST['member_id'] ?? 0);
    $training_registration_id = (int)($_POST['training_registration_id'] ?? 0) ?: null;
    $program_participant_id = (int)($_POST['program_participant_id'] ?? 0) ?: null;
    $certificate_type = sanitize($_POST['certificate_type'] ?? 'training');
    $issue_date = sanitize($_POST['issue_date'] ?? date('Y-m-d'));
    $expiry_date = sanitize($_POST['expiry_date'] ?? '');
    $status = sanitize($_POST['status'] ?? 'issued');
    $notes = sanitize($_POST['notes'] ?? '');

    $errors = [];

    // Resolve the capacity building completion (program, contact and the member
    // record when the participant is also a registered member).
    $contact_id = null;
    $program_id = null;
    if ($program_participant_id) {
        $completion_stmt = $db->prepare("SELECT pp.id, pp.contact_id, tp.id as program_id, tp.program_type, m.id as member_id
                                         FROM program_participants pp
                                         JOIN training_programs tp ON pp.program_id = tp.id
                                         LEFT JOIN members m ON m.contact_id = pp.contact_id
                                         WHERE pp.id = ?");
        $completion_stmt->bind_param("i", $program_participant_id);
        $completion_stmt->execute();
        $completion = $completion_stmt->get_result()->fetch_assoc();
        if (!$completion) {
            $errors[] = 'The selected capacity building completion no longer exists';
            $program_participant_id = null;
        } else {
            $contact_id = (int)$completion['contact_id'];
            $program_id = (int)$completion['program_id'];
            if (!$member_id && $completion['member_id']) {
                $member_id = (int)$completion['member_id'];
            }
            // Certificates only distinguish training / apprenticeship / skill / other.
            if (!isset($_POST['certificate_type'])) {
                $certificate_type = ($completion['program_type'] === 'apprenticeship') ? 'apprenticeship' : 'training';
            }
        }
    }

    if (!$member_id && !$contact_id) $errors[] = 'Please select a member or a capacity building completion';
    if (empty($issue_date)) $errors[] = 'Issue date is required';
    
    if (empty($errors)) {
        $sql = "INSERT INTO certificates (
            certificate_number, member_id, contact_id, program_id, program_participant_id,
            training_registration_id, certificate_type,
            issue_date, expiry_date, status, notes, issued_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $member_param = $member_id ?: null;
        // MySQL STRICT mode rejects '' for DATE columns ("Incorrect date value"),
        // so an empty expiry date has to be sent as NULL.
        $expiry_param = ($expiry_date !== '') ? $expiry_date : null;
        $issued_by = $auth->getUserId() ?: null;
        $stmt->bind_param(
            "siiiiisssssi",
            $certificate_number, $member_param, $contact_id, $program_id, $program_participant_id,
            $training_registration_id, $certificate_type,
            $issue_date, $expiry_param, $status, $notes,
            $issued_by
        );
        
        if ($stmt->execute()) {
            $certificate_id = $db->lastInsertId();
            
            // Update training registration if linked
            if ($training_registration_id) {
                $update = $db->prepare("UPDATE training_registrations SET certificate_issued = 1, certificate_number = ? WHERE id = ?");
                $update->bind_param("si", $certificate_number, $training_registration_id);
                $update->execute();
            }

            // Mark the capacity building participant as certified. Once every
            // completed participant has a certificate, flag the program too so
            // the Capacity Building module reflects it.
            if ($program_participant_id) {
                $mark = $db->prepare("UPDATE program_participants SET certificate_issued = 1 WHERE id = ?");
                $mark->bind_param("i", $program_participant_id);
                $mark->execute();

                $flag = $db->prepare("UPDATE training_programs tp
                                      SET tp.certificate_issued = 1
                                      WHERE tp.id = ?
                                        AND NOT EXISTS (SELECT 1 FROM program_participants pp
                                                        WHERE pp.program_id = tp.id
                                                          AND pp.status = 'completed'
                                                          AND pp.certificate_issued = 0)");
                $flag->bind_param("i", $program_id);
                $flag->execute();
            }
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'issued_certificate', 'certificates', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_user_id = $auth->getUserId() ?: null;
            $audit_values = json_encode(['number' => $certificate_number]);
            $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_stmt->bind_param("iiss", $audit_user_id, $certificate_id, $audit_values, $audit_ip);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Certificate <strong>$certificate_number</strong> issued successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/certificates/view.php?id=' . $certificate_id);
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Pre-fill the read-only Certificate Number field on a fresh form. It used to
// render empty, and submitting that empty value stored a blank number.
if (!isset($certificate_number)) {
    $certificate_number = generateCertificateNumber();
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/certificates/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-certificate"></i> Issue Certificate</h1>
            <p class="text-gray-500 text-sm">Issue a new certificate to a member</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Certificate Number</label>
            <input type="text" name="certificate_number" class="form-control" 
                   value="<?php echo htmlspecialchars($certificate_number ?? ''); ?>" readonly>
        </div>
        <div class="form-group">
            <label class="form-label">Certificate Type</label>
            <select name="certificate_type" class="form-control">
                <?php foreach ($certificate_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo ($_POST['certificate_type'] ?? '') === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst($type); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Member *</label>
            <select name="member_id" class="form-control" required>
                <option value="">Select Member</option>
                <?php while ($m = $members->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['member_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Capacity Building Completion (Optional)</label>
            <select name="program_participant_id" class="form-control">
                <option value="0">Select Capacity Building Completion</option>
                <?php while ($comp = $completions->fetch_assoc()): ?>
                <option value="<?php echo (int)$comp['participant_id']; ?>" <?php echo ((int)($_POST['program_participant_id'] ?? 0)) === (int)$comp['participant_id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars(($comp['contact_name'] ?: $comp['contact_code']) . ' - ' . $comp['program_code'] . ' (' . $comp['program_title'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">Completing a capacity building program and selecting it here issues the certificate against that program and marks the participant as certified.</p>
        </div>
        <div class="form-group">
            <label class="form-label">Training Registration (Optional)</label>
            <select name="training_registration_id" class="form-control">
                <option value="0">Select Registration</option>
                <?php while ($reg = $registrations->fetch_assoc()): ?>
                <option value="<?php echo $reg['id']; ?>" <?php echo ((int)($_POST['training_registration_id'] ?? 0)) === $reg['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($reg['member_name'] . ' - ' . $reg['course_name'] . ' (' . $reg['session_code'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Issue Date *</label>
            <input type="date" name="issue_date" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['issue_date'] ?? date('Y-m-d')); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Expiry Date</label>
            <input type="date" name="expiry_date" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['expiry_date'] ?? ''); ?>">
            <p class="text-xs text-gray-500 mt-1">Leave empty for no expiry</p>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="issued" <?php echo ($_POST['status'] ?? '') === 'issued' ? 'selected' : ''; ?>>Issued</option>
                <option value="draft" <?php echo ($_POST['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Notes</label>
        <textarea name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-certificate"></i> Issue Certificate
        </button>
        <a href="<?php echo BASE_URL; ?>/certificates/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Issue Certificate', 'Issue a new certificate to a member', $content);
?>