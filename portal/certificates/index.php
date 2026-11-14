<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('certificates.view');

$db = Database::getInstance();

// ============================================================
// PERMISSION CHECK
// ============================================================
if (!$auth->hasPermission('certificates.view')) {
    $perm_check = $db->query("SELECT id FROM permissions WHERE permission_key = 'certificates.view'");
    if ($perm_check->num_rows === 0) {
        $db->query("INSERT INTO permissions (permission_key, permission_name, module) VALUES ('certificates.view', 'View Certificates', 'certificates')");
        $perm_id = $db->lastInsertId();
        $db->query("INSERT INTO role_permissions (role_id, permission_id) VALUES (1, $perm_id) ON DUPLICATE KEY UPDATE role_id = 1");
        $auth = new Auth();
        $auth->requireLogin();
        $user = $auth->getCurrentUser();
        
        if (!$auth->hasPermission('certificates.view')) {
            ob_start(); ?>
            <div class="bg-yellow-50 border border-yellow-200 p-6 rounded-lg text-center">
                <div class="text-4xl text-yellow-600 mb-3">⚠️</div>
                <h2 class="text-lg font-semibold text-yellow-800">Permission Issue</h2>
                <p class="text-yellow-700 mt-2">The certificates.view permission was not found. Please contact your administrator.</p>
                <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                    <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
                </a>
            </div>
            <?php
            $content = ob_get_clean();
            renderPage('Certificates', 'Manage member certificates.', $content);
            exit;
        }
    } else {
        ob_start(); ?>
        <div class="bg-red-50 border border-red-200 p-6 rounded-lg text-center">
            <div class="text-4xl text-red-500 mb-3">🔒</div>
            <h2 class="text-lg font-semibold text-red-800">Access Denied</h2>
            <p class="text-red-700 mt-2">You don't have permission to view certificates. Please contact your administrator.</p>
            <a href="<?php echo BASE_URL; ?>/dashboard.php" class="inline-block mt-4 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-arrow-left"></i> Return to Dashboard
            </a>
        </div>
        <?php
        $content = ob_get_clean();
        renderPage('Certificates', 'Manage member certificates.', $content);
        exit;
    }
}

// ============================================================
// MAIN CERTIFICATES LISTING
// ============================================================

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$type = sanitize($_GET['type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(c.certificate_number LIKE ?
                            OR CONCAT(m.first_name, ' ', m.last_name) LIKE ?
                            OR c2.contact_code LIKE ?
                            OR CONCAT_WS(' ', c2.contact_first_name, c2.contact_last_name) LIKE ?
                            OR c2.organization_name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if ($status) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($type) {
    $where_conditions[] = "c.certificate_type = ?";
    $params[] = $type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Shared joins: the search filter and the listing both reference member and
// contact columns, so the COUNT query needs the same joins as the listing
// (previously "Unknown column 'm.first_name' in 'WHERE'" when searching).
$from_joins = "FROM certificates c
        LEFT JOIN members m ON c.member_id = m.id
        LEFT JOIN contacts c2 ON c.contact_id = c2.id
        LEFT JOIN users u ON c.issued_by = u.id
        LEFT JOIN training_registrations tr ON c.training_registration_id = tr.id
        LEFT JOIN training_sessions ts ON tr.session_id = ts.id
        LEFT JOIN training_courses tc ON ts.course_id = tc.id
        LEFT JOIN training_programs tp ON c.program_id = tp.id";

// Get total count
$count_sql = "SELECT COUNT(*) as total $from_joins $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get certificates
$sql = "SELECT c.*, 
               COALESCE(CONCAT(m.first_name, ' ', m.last_name), NULLIF(c2.organization_name, ''), CONCAT_WS(' ', NULLIF(c2.contact_first_name, ''), NULLIF(c2.contact_last_name, ''))) as member_name,
               COALESCE(m.member_number, c2.contact_code) as member_number,
               CONCAT(u.first_name, ' ', u.last_name) as issued_by_name,
               COALESCE(tc.course_name, tp.title) as course_name
        $from_joins
        $where
        ORDER BY c.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$certificates = $stmt->get_result();

// Stats
$total_certificates = getCount('certificates');
$issued_certificates = getCount('certificates', "status = 'issued'");
$draft_certificates = getCount('certificates', "status = 'draft'");

// Types for filter
$certificate_types = ['training', 'apprenticeship', 'skill', 'other'];
$statuses = ['draft', 'issued', 'revoked'];

// Flash messages
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasPermission('certificates.create') || $auth->hasPermission('members.create');
$can_edit = $auth->hasPermission('certificates.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('certificates.delete') || $auth->hasPermission('members.delete');

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<!-- Page Header -->
<div class="flex flex-wrap items-center justify-between mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-certificate"></i> Certificates</h1>
        <p class="text-gray-500 text-sm">Manage member certificates.</p>
    </div>
    <div class="flex gap-2 flex-wrap">
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/certificates/issue.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-plus-circle"></i> Issue Certificate
        </a>
        <?php endif; ?>
        <a href="<?php echo BASE_URL; ?>/certificates/verify.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition">
            <i class="fa-solid fa-check-circle"></i> Verify Certificate
        </a>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Total Certificates</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_certificates); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Issued</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($issued_certificates); ?></p>
    </div>
    <div class="stat-card">
        <p class="text-gray-500 text-sm">Draft</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo number_format($draft_certificates); ?></p>
    </div>
</div>

<!-- Quick Links to Related Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/capacity-building/index.php?program_type=training" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-graduation-cap text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">Training</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-lightbulb text-2xl text-yellow-600 mb-2 block"></i>
        <span class="text-sm font-medium">Skills</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/capacity-building/index.php?program_type=apprenticeship" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-user-graduate text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Apprenticeships</span>
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by certificate number or member name..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Status</option>
            <?php foreach ($statuses as $s): ?>
            <option value="<?php echo $s; ?>" <?php echo $status === $s ? 'selected' : ''; ?>>
                <?php echo ucfirst($s); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <select name="type" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Types</option>
            <?php foreach ($certificate_types as $t): ?>
            <option value="<?php echo $t; ?>" <?php echo $type === $t ? 'selected' : ''; ?>>
                <?php echo ucfirst($t); ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/certificates/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Certificates Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Certificate</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Issue Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($certificates->num_rows === 0): ?>
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-certificate text-4xl block mb-2 text-gray-300"></i>
                        No certificates found.
                        <?php if ($can_create): ?>
                        <div class="mt-4">
                            <a href="<?php echo BASE_URL; ?>/certificates/issue.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                                <i class="fa-solid fa-plus-circle"></i> Issue First Certificate
                            </a>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($cert = $certificates->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3 font-mono text-sm text-blue-600">
                        <a href="<?php echo BASE_URL; ?>/certificates/view.php?id=<?php echo $cert['id']; ?>" class="hover:underline">
                            <?php echo htmlspecialchars($cert['certificate_number']); ?>
                        </a>
                    </td>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <?php echo htmlspecialchars($cert['member_name'] ?? 'N/A'); ?>
                        <p class="text-xs text-gray-400">#<?php echo htmlspecialchars($cert['member_number'] ?? ''); ?></p>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <?php if ($cert['course_name']): ?>
                        <span class="text-xs bg-blue-100 text-blue-600 px-2 py-0.5 rounded">
                            <?php echo htmlspecialchars($cert['course_name']); ?>
                        </span>
                        <?php endif; ?>
                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded">
                            <?php echo ucfirst($cert['certificate_type']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($cert['issue_date']); ?></td>
                    <td class="px-4 py-3"><?php echo getStatusBadge($cert['status']); ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <a href="<?php echo BASE_URL; ?>/certificates/view.php?id=<?php echo $cert['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-regular fa-eye"></i>
                            </a>
                            <a href="<?php echo BASE_URL; ?>/certificates/download.php?id=<?php echo $cert['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                                <i class="fa-solid fa-download"></i>
                            </a>
                            <?php if ($can_edit): ?>
                            <a href="<?php echo BASE_URL; ?>/certificates/edit.php?id=<?php echo $cert['id']; ?>" class="text-green-600 hover:text-green-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </a>
                            <?php endif; ?>
                            <?php if ($can_delete): ?>
                            <a href="#" onclick="confirmDelete(<?php echo $cert['id']; ?>)" class="text-red-600 hover:text-red-800 text-sm">
                                <i class="fa-solid fa-trash-can"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex items-center justify-between">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $status ? '&status=' . urlencode($status) : ''; ?><?php echo $type ? '&type=' . urlencode($type) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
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

document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { msg.remove(); }, 500);
        }, 5000);
    });
});
</script>

<style>
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Certificates', 'Manage member certificates.', $content);
?>