<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('certificates.view');

$db = Database::getInstance();
$certificate_id = (int)($_GET['id'] ?? 0);

if (!$certificate_id) {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

// Get certificate details
$sql = "SELECT c.*, 
               COALESCE(CONCAT(m.first_name, ' ', m.last_name), NULLIF(c2.organization_name, ''), CONCAT_WS(' ', NULLIF(c2.contact_first_name, ''), NULLIF(c2.contact_last_name, ''))) as member_name,
               COALESCE(m.member_number, c2.contact_code) as member_number,
               COALESCE(m.phone, c2.phone) as phone, COALESCE(m.email, c2.email) as email,
               CONCAT(u.first_name, ' ', u.last_name) as issued_by_name,
               COALESCE(tc.course_name, tp.title) as course_name, ts.session_code
        FROM certificates c
        LEFT JOIN members m ON c.member_id = m.id
        LEFT JOIN contacts c2 ON c.contact_id = c2.id
        LEFT JOIN users u ON c.issued_by = u.id
        LEFT JOIN training_registrations tr ON c.training_registration_id = tr.id
        LEFT JOIN training_sessions ts ON tr.session_id = ts.id
        LEFT JOIN training_courses tc ON ts.course_id = tc.id
        LEFT JOIN training_programs tp ON c.program_id = tp.id
        WHERE c.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $certificate_id);
$stmt->execute();
$certificate = $stmt->get_result()->fetch_assoc();

if (!$certificate) {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_edit = $auth->hasPermission('certificates.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('certificates.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/certificates/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Certificates
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Certificate Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($certificate['certificate_number']); ?></span>
                <?php echo getStatusBadge($certificate['status']); ?>
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo ucfirst($certificate['certificate_type']); ?>
                </span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Certificate for <?php echo htmlspecialchars($certificate['member_name'] ?? 'N/A'); ?></h1>
            <?php if ($certificate['course_name']): ?>
            <p class="text-gray-600"><?php echo htmlspecialchars($certificate['course_name']); ?></p>
            <?php endif; ?>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-regular fa-calendar"></i> Issued: <?php echo formatDate($certificate['issue_date']); ?></span>
                <?php if ($certificate['expiry_date']): ?>
                <span><i class="fa-regular fa-calendar-check"></i> Expires: <?php echo formatDate($certificate['expiry_date']); ?></span>
                <?php else: ?>
                <span><i class="fa-regular fa-calendar-check"></i> No expiry</span>
                <?php endif; ?>
                <?php if ($certificate['issued_by_name']): ?>
                <span><i class="fa-regular fa-user"></i> Issued by: <?php echo htmlspecialchars($certificate['issued_by_name']); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/certificates/download.php?id=<?php echo $certificate['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-download"></i> Download
            </a>
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/certificates/edit.php?id=<?php echo $certificate['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="#" onclick="confirmDelete(<?php echo $certificate['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Certificate Details -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3">Certificate Information</h3>
        <div class="info-row"><span class="info-label">Certificate Number</span><span class="info-value font-mono"><?php echo htmlspecialchars($certificate['certificate_number']); ?></span></div>
        <div class="info-row"><span class="info-label">Type</span><span class="info-value"><?php echo ucfirst($certificate['certificate_type']); ?></span></div>
        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($certificate['status']); ?></span></div>
        <div class="info-row"><span class="info-label">Issue Date</span><span class="info-value"><?php echo formatDate($certificate['issue_date']); ?></span></div>
        <?php if ($certificate['expiry_date']): ?>
        <div class="info-row"><span class="info-label">Expiry Date</span><span class="info-value"><?php echo formatDate($certificate['expiry_date']); ?></span></div>
        <?php endif; ?>
        <?php if ($certificate['issued_by_name']): ?>
        <div class="info-row"><span class="info-label">Issued By</span><span class="info-value"><?php echo htmlspecialchars($certificate['issued_by_name']); ?></span></div>
        <?php endif; ?>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3">Member Information</h3>
        <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($certificate['member_name'] ?? 'N/A'); ?></span></div>
        <div class="info-row"><span class="info-label">Member Number</span><span class="info-value">#<?php echo htmlspecialchars($certificate['member_number'] ?? ''); ?></span></div>
        <?php if ($certificate['phone']): ?>
        <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($certificate['phone']); ?></span></div>
        <?php endif; ?>
        <?php if ($certificate['email']): ?>
        <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($certificate['email']); ?></span></div>
        <?php endif; ?>
        <?php if ($certificate['course_name']): ?>
        <div class="info-row"><span class="info-label">Course</span><span class="info-value"><?php echo htmlspecialchars($certificate['course_name']); ?></span></div>
        <?php endif; ?>
        <?php if ($certificate['session_code']): ?>
        <div class="info-row"><span class="info-label">Session</span><span class="info-value"><?php echo htmlspecialchars($certificate['session_code']); ?></span></div>
        <?php endif; ?>
        <?php if ($certificate['notes']): ?>
        <div class="info-row"><span class="info-label">Notes</span><span class="info-value"><?php echo nl2br(htmlspecialchars($certificate['notes'])); ?></span></div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this certificate? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/certificates/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="certificate_id" id="deleteCertificateId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<script>
function confirmDelete(id) {
    document.getElementById('deleteCertificateId').value = id;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});
</script>

<?php
$content = ob_get_clean();
renderPage('Certificate Details', 'View certificate details', $content);
?>