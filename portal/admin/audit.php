<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('audit_logs.view');

$db = Database::getInstance();

// ============================================================
// GET AUDIT LOGS DATA
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$module = sanitize($_GET['module'] ?? '');
$action = sanitize($_GET['action'] ?? '');
$date_from = sanitize($_GET['date_from'] ?? '');
$date_to = sanitize($_GET['date_to'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 30;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(al.action LIKE ? OR al.module LIKE ? OR al.ip_address LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
    $types .= 'sss';
}

if ($module) {
    $where_conditions[] = "al.module = ?";
    $params[] = $module;
    $types .= 's';
}

if ($action) {
    $where_conditions[] = "al.action = ?";
    $params[] = $action;
    $types .= 's';
}

if ($date_from) {
    $where_conditions[] = "DATE(al.created_at) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if ($date_to) {
    $where_conditions[] = "DATE(al.created_at) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM audit_logs al $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total_result = $count_stmt->get_result();
$total = $total_result->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get audit logs
$sql = "SELECT al.*, 
               CONCAT(u.first_name, ' ', u.last_name) as user_name,
               u.username
        FROM audit_logs al
        LEFT JOIN users u ON al.user_id = u.id
        $where
        ORDER BY al.created_at DESC
        LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$logs = $stmt->get_result();

// Get modules and actions for filters
$modules = $db->query("SELECT DISTINCT module FROM audit_logs ORDER BY module");
$actions = $db->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");

// Stats
$total_logs = getCount('audit_logs');
$today_logs = getCount('audit_logs', "DATE(created_at) = CURDATE()");
$last_week = getCount('audit_logs', "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

// Handle delete action
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM audit_logs WHERE id = ?");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) {
        $_SESSION['flash_message'] = "Audit log deleted successfully.";
        $_SESSION['flash_type'] = 'success';
    } else {
        $_SESSION['flash_message'] = "Error deleting audit log.";
        $_SESSION['flash_type'] = 'error';
    }
    header('Location: ' . BASE_URL . '/admin/audit.php');
    exit;
}

// Handle export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="audit_logs_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF"); // BOM for Excel
    
    // Headers
    fputcsv($output, ['Date', 'User', 'Action', 'Module', 'IP Address', 'Details']);
    
    // Data
    $export_sql = "SELECT al.*, CONCAT(u.first_name, ' ', u.last_name) as user_name 
                   FROM audit_logs al 
                   LEFT JOIN users u ON al.user_id = u.id 
                   ORDER BY al.created_at DESC";
    $export_result = $db->query($export_sql);
    while ($row = $export_result->fetch_assoc()) {
        fputcsv($output, [
            $row['created_at'],
            $row['user_name'] ?? 'System',
            $row['action'],
            $row['module'],
            $row['ip_address'] ?? '',
            $row['new_values'] ?? ''
        ]);
    }
    fclose($output);
    exit;
}

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-clipboard"></i> Audit Logs</h1>
            <p class="text-gray-500 text-sm">View system activity logs</p>
        </div>
        <div>
            <a href="<?php echo BASE_URL; ?>/admin/audit.php?export=csv" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-file-export"></i> Export CSV
            </a>
        </div>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Logs</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_logs); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Today</p>
        <p class="text-2xl font-bold text-green-600"><?php echo number_format($today_logs); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Last 7 Days</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo number_format($last_week); ?></p>
    </div>
</div>

<!-- Quick Links to Other Admin Modules -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <a href="<?php echo BASE_URL; ?>/admin/users.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-user-gear text-2xl text-blue-600 mb-2 block"></i>
        <span class="text-sm font-medium">Users</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/admin/roles.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-shield-halved text-2xl text-purple-600 mb-2 block"></i>
        <span class="text-sm font-medium">Roles</span>
    </a>
    <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-gear text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Settings</span>
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by action, module, IP..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <select name="module" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Modules</option>
            <?php while ($m = $modules->fetch_assoc()): ?>
            <option value="<?php echo htmlspecialchars($m['module']); ?>" <?php echo $module === $m['module'] ? 'selected' : ''; ?>>
                <?php echo ucfirst(htmlspecialchars($m['module'])); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <select name="action" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
            <option value="">All Actions</option>
            <?php while ($a = $actions->fetch_assoc()): ?>
            <option value="<?php echo htmlspecialchars($a['action']); ?>" <?php echo $action === $a['action'] ? 'selected' : ''; ?>>
                <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($a['action']))); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <input type="date" name="date_from" class="px-3 py-2 border border-gray-300 rounded-lg" value="<?php echo htmlspecialchars($date_from); ?>" placeholder="From">
        <input type="date" name="date_to" class="px-3 py-2 border border-gray-300 rounded-lg" value="<?php echo htmlspecialchars($date_to); ?>" placeholder="To">
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Audit Logs Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date/Time</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Module</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">IP Address</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Details</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($logs->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-clipboard-list text-4xl block mb-2 text-gray-300"></i>
                        No audit logs found matching your criteria.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($log = $logs->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                        <?php echo formatDate($log['created_at'], 'M j, Y g:i A'); ?>
                    </td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?></p>
                            <?php if ($log['username']): ?>
                            <p class="text-xs text-gray-400">@<?php echo htmlspecialchars($log['username']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <?php
                        $badge_class = 'bg-gray-100 text-gray-600';
                        if (strpos($log['action'], 'delete') !== false || strpos($log['action'], 'deleted') !== false) {
                            $badge_class = 'bg-red-100 text-red-600';
                        } elseif (strpos($log['action'], 'create') !== false || strpos($log['action'], 'created') !== false) {
                            $badge_class = 'bg-green-100 text-green-600';
                        } elseif (strpos($log['action'], 'update') !== false || strpos($log['action'], 'edit') !== false || strpos($log['action'], 'updated') !== false) {
                            $badge_class = 'bg-blue-100 text-blue-600';
                        } elseif (strpos($log['action'], 'login') !== false) {
                            $badge_class = 'bg-purple-100 text-purple-600';
                        } elseif (strpos($log['action'], 'failed') !== false) {
                            $badge_class = 'bg-red-100 text-red-600';
                        }
                        ?>
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $badge_class; ?>">
                            <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($log['action']))); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-600">
                            <?php echo ucfirst(htmlspecialchars($log['module'])); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 font-mono text-sm text-gray-600">
                        <?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <?php if ($log['new_values'] || $log['old_values']): ?>
                        <button onclick="showDetails(<?php echo htmlspecialchars(json_encode($log)); ?>)" class="text-blue-600 hover:text-blue-800 flex items-center gap-1">
                            <i class="fa-regular fa-eye"></i> View
                        </button>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <a href="<?php echo BASE_URL; ?>/admin/audit.php?delete=<?php echo $log['id']; ?>" 
                           class="text-red-600 hover:text-red-800 hover:bg-red-50 p-2 rounded transition" 
                           title="Delete log"
                           onclick="return confirm('Delete this audit log? This cannot be undone.');">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo number_format($total); ?></p>
        <div class="flex gap-1 flex-wrap">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $module ? '&module=' . urlencode($module) : ''; ?><?php echo $action ? '&action=' . urlencode($action) : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                <i class="fa-solid fa-chevron-left text-sm"></i>
            </a>
            <?php endif; ?>
            
            <?php 
            $start_page = max(1, $page - 2);
            $end_page = min($total_pages, $page + 2);
            for ($i = $start_page; $i <= $end_page; $i++): 
            ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $module ? '&module=' . urlencode($module) : ''; ?><?php echo $action ? '&action=' . urlencode($action) : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $module ? '&module=' . urlencode($module) : ''; ?><?php echo $action ? '&action=' . urlencode($action) : ''; ?><?php echo $date_from ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo $date_to ? '&date_to=' . urlencode($date_to) : ''; ?>" 
               class="px-3 py-1 rounded bg-gray-200 text-gray-700 hover:bg-gray-300 transition">
                <i class="fa-solid fa-chevron-right text-sm"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Details Modal -->
<div id="detailsModal" class="modal">
    <div class="modal-content">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fa-regular fa-file-lines"></i> Audit Log Details</h3>
            <button onclick="closeDetails()" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
        </div>
        <div id="detailsContent" class="space-y-1">
            <div class="info-row"><span class="info-label">Action</span><span id="detailAction" class="info-value"></span></div>
            <div class="info-row"><span class="info-label">Module</span><span id="detailModule" class="info-value"></span></div>
            <div class="info-row"><span class="info-label">User</span><span id="detailUser" class="info-value"></span></div>
            <div class="info-row"><span class="info-label">IP Address</span><span id="detailIP" class="info-value"></span></div>
            <div class="info-row"><span class="info-label">Date/Time</span><span id="detailDate" class="info-value"></span></div>
            <div class="info-row"><span class="info-label">Old Values</span><span id="detailOld" class="info-value"></span></div>
            <div class="info-row"><span class="info-label">New Values</span><span id="detailNew" class="info-value"></span></div>
        </div>
    </div>
</div>

<script>
function showDetails(log) {
    try {
        document.getElementById('detailAction').textContent = log.action || '-';
        document.getElementById('detailModule').textContent = log.module || '-';
        document.getElementById('detailUser').textContent = log.user_name || 'System';
        document.getElementById('detailIP').textContent = log.ip_address || '-';
        document.getElementById('detailDate').textContent = log.created_at || '-';
        
        // Handle JSON data safely
        let oldValues = '-';
        if (log.old_values) {
            try {
                oldValues = JSON.stringify(JSON.parse(log.old_values), null, 2);
            } catch (e) {
                oldValues = log.old_values;
            }
        }
        document.getElementById('detailOld').textContent = oldValues;
        
        let newValues = '-';
        if (log.new_values) {
            try {
                newValues = JSON.stringify(JSON.parse(log.new_values), null, 2);
            } catch (e) {
                newValues = log.new_values;
            }
        }
        document.getElementById('detailNew').textContent = newValues;
        
        document.getElementById('detailsModal').classList.add('active');
        document.body.style.overflow = 'hidden';
    } catch (e) {
        console.error('Error showing details:', e);
        alert('Error displaying log details. Please try again.');
    }
}

function closeDetails() {
    document.getElementById('detailsModal').classList.remove('active');
    document.body.style.overflow = '';
}

document.getElementById('detailsModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDetails();
});

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeDetails();
});

// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('.flash-success, .flash-error, .flash-warning, .flash-info');
    flashMessages.forEach(function(msg) {
        setTimeout(function() {
            msg.style.transition = 'opacity 0.5s';
            msg.style.opacity = '0';
            setTimeout(function() { 
                if (msg.parentNode) msg.remove(); 
            }, 500);
        }, 5000);
    });
});
</script>

<style>
.modal { 
    position: fixed; 
    inset: 0; 
    background: rgba(0,0,0,0.5); 
    z-index: 999; 
    display: none; 
    align-items: center; 
    justify-content: center; 
    padding: 20px;
}
.modal.active { display: flex; }
.modal-content { 
    background: white; 
    border-radius: 12px; 
    padding: 24px; 
    max-width: 700px; 
    width: 100%; 
    max-height: 90vh; 
    overflow-y: auto; 
    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    animation: modalFadeIn 0.3s ease;
}
@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}
.info-row { 
    display: flex; 
    padding: 8px 0; 
    border-bottom: 1px solid #f1f5f9; 
    gap: 8px;
}
.info-label { 
    width: 120px; 
    color: #6b7280; 
    font-size: 0.875rem; 
    flex-shrink: 0; 
    font-weight: 500; 
}
.info-value { 
    color: #1f2937; 
    font-size: 0.875rem; 
    white-space: pre-wrap; 
    word-break: break-all; 
    font-family: 'Courier New', monospace;
    background: #f8fafc;
    padding: 4px 8px;
    border-radius: 4px;
    flex: 1;
}
.stat-card { 
    background: white; 
    border-radius: 12px; 
    padding: 16px; 
    border: 1px solid #e2e8f0; 
    transition: all 0.2s;
}
.stat-card:hover { 
    box-shadow: 0 4px 12px rgba(0,0,0,0.06); 
}
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Audit Logs', 'View system activity logs', $content);
?>