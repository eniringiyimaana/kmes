<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requireLogin();

$db = Database::getInstance();
$certificate_number = sanitize($_GET['number'] ?? '');
$certificate = null;
$error = '';

if ($certificate_number) {
    $sql = "SELECT c.*, 
                   CONCAT(m.first_name, ' ', m.last_name) as member_name,
                   m.member_number,
                   COALESCE(tc.course_name, tp.title) as course_name
            FROM certificates c
            LEFT JOIN members m ON c.member_id = m.id
            LEFT JOIN training_registrations tr ON c.training_registration_id = tr.id
            LEFT JOIN training_sessions ts ON tr.session_id = ts.id
            LEFT JOIN training_courses tc ON ts.course_id = tc.id
            LEFT JOIN training_programs tp ON c.program_id = tp.id
            WHERE c.certificate_number = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param("s", $certificate_number);
    $stmt->execute();
    $certificate = $stmt->get_result()->fetch_assoc();
    
    if (!$certificate) {
        $error = 'Certificate not found. Please check the certificate number.';
    }
}

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/certificates/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-check-circle"></i> Verify Certificate</h1>
            <p class="text-gray-500 text-sm">Verify the authenticity of a certificate</p>
        </div>
    </div>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[300px]">
            <input type="text" name="number" class="form-control" 
                   placeholder="Enter Certificate Number (e.g., CERT-2026-00001)"
                   value="<?php echo htmlspecialchars($certificate_number); ?>">
        </div>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-search"></i> Verify
        </button>
    </form>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($certificate): ?>
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="flex items-center gap-3 mb-4">
        <div class="text-4xl">
            <?php echo $certificate['status'] === 'issued' ? '✅' : ($certificate['status'] === 'revoked' ? '❌' : '📄'); ?>
        </div>
        <div>
            <h2 class="text-xl font-bold text-gray-800">Certificate Verification Result</h2>
            <p class="text-sm text-gray-500">Certificate #<?php echo htmlspecialchars($certificate['certificate_number']); ?></p>
        </div>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($certificate['status']); ?></span></div>
        <div class="info-row"><span class="info-label">Certificate Type</span><span class="info-value"><?php echo ucfirst($certificate['certificate_type']); ?></span></div>
        <div class="info-row"><span class="info-label">Member</span><span class="info-value"><?php echo htmlspecialchars($certificate['member_name'] ?? 'N/A'); ?></span></div>
        <div class="info-row"><span class="info-label">Member Number</span><span class="info-value">#<?php echo htmlspecialchars($certificate['member_number'] ?? ''); ?></span></div>
        <div class="info-row"><span class="info-label">Course</span><span class="info-value"><?php echo htmlspecialchars($certificate['course_name'] ?? 'N/A'); ?></span></div>
        <div class="info-row"><span class="info-label">Issue Date</span><span class="info-value"><?php echo formatDate($certificate['issue_date']); ?></span></div>
        <?php if ($certificate['expiry_date']): ?>
        <div class="info-row"><span class="info-label">Expiry Date</span><span class="info-value"><?php echo formatDate($certificate['expiry_date']); ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span class="info-label">Issued By</span><span class="info-value"><?php echo htmlspecialchars($certificate['issued_by_name'] ?? 'System'); ?></span></div>
    </div>
    
    <div class="mt-4 p-4 bg-<?php echo $certificate['status'] === 'issued' ? 'green' : ($certificate['status'] === 'revoked' ? 'red' : 'yellow'); ?>-50 border border-<?php echo $certificate['status'] === 'issued' ? 'green' : ($certificate['status'] === 'revoked' ? 'red' : 'yellow'); ?>-200 rounded-lg">
        <p class="text-<?php echo $certificate['status'] === 'issued' ? 'green' : ($certificate['status'] === 'revoked' ? 'red' : 'yellow'); ?>-700">
            <?php if ($certificate['status'] === 'issued'): ?>
            <i class="fa-solid fa-check-circle"></i> This certificate is <strong>VALID</strong> and has been officially issued.
            <?php elseif ($certificate['status'] === 'revoked'): ?>
            <i class="fa-solid fa-exclamation-circle"></i> This certificate has been <strong>REVOKED</strong> and is no longer valid.
            <?php else: ?>
            <i class="fa-solid fa-clock"></i> This certificate is in <strong>DRAFT</strong> status and has not been officially issued.
            <?php endif; ?>
        </p>
    </div>
</div>
<?php endif; ?>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('Verify Certificate', 'Verify the authenticity of a certificate', $content);
?>