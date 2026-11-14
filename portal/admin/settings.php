<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

// ============================================================
// HANDLE POST ACTIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    $setting_id = (int)($_POST['setting_id'] ?? 0);
    $setting_key = sanitize($_POST['setting_key'] ?? '');
    $setting_value = sanitize($_POST['setting_value'] ?? '');
    $setting_group = sanitize($_POST['setting_group'] ?? 'general');
    
    if ($action === 'add') {
        $errors = [];
        if (empty($setting_key)) $errors[] = 'Setting key is required';
        
        $check = $db->prepare("SELECT id FROM settings WHERE setting_key = ?");
        $check->bind_param("s", $setting_key);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Setting key already exists';
        }
        
        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value, setting_group) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $setting_key, $setting_value, $setting_group);
            $stmt->execute();
            $_SESSION['flash_message'] = "Setting created successfully!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    } elseif ($action === 'edit') {
        $errors = [];
        if (empty($setting_key)) $errors[] = 'Setting key is required';
        
        $check = $db->prepare("SELECT id FROM settings WHERE setting_key = ? AND id != ?");
        $check->bind_param("si", $setting_key, $setting_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Setting key already exists';
        }
        
        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE settings SET setting_key = ?, setting_value = ?, setting_group = ? WHERE id = ?");
            $stmt->bind_param("sssi", $setting_key, $setting_value, $setting_group, $setting_id);
            $stmt->execute();
            $_SESSION['flash_message'] = "Setting updated successfully!";
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = implode('<br>', $errors);
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    } elseif ($action === 'delete') {
        $setting_id = (int)($_POST['setting_id'] ?? 0);
        // Prevent deletion of important settings
        $important_settings = ['org_name', 'org_abbreviation', 'org_email', 'org_phone', 'currency', 'timezone'];
        $check = $db->prepare("SELECT setting_key FROM settings WHERE id = ?");
        $check->bind_param("i", $setting_id);
        $check->execute();
        $setting = $check->get_result()->fetch_assoc();
        
        if ($setting && in_array($setting['setting_key'], $important_settings)) {
            $_SESSION['flash_message'] = "Cannot delete important system setting: <strong>" . htmlspecialchars($setting['setting_key']) . "</strong>";
            $_SESSION['flash_type'] = 'warning';
        } else {
            $stmt = $db->prepare("DELETE FROM settings WHERE id = ?");
            $stmt->bind_param("i", $setting_id);
            $stmt->execute();
            $_SESSION['flash_message'] = "Setting deleted successfully!";
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
}

// ============================================================
// GET SETTINGS DATA
// ============================================================
$search = sanitize($_GET['search'] ?? '');
$group = sanitize($_GET['group'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(setting_key LIKE ? OR setting_value LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param]);
    $types .= 'ss';
}

if ($group) {
    $where_conditions[] = "setting_group = ?";
    $params[] = $group;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM settings $where";
$count_stmt = $db->prepare($count_sql);
if ($params) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

// Get settings
$sql = "SELECT * FROM settings $where ORDER BY setting_group ASC, setting_key ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$settings = $stmt->get_result();

// Get groups for filter
$groups = $db->query("SELECT DISTINCT setting_group FROM settings ORDER BY setting_group");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-gear text-blue-600"></i> System Settings
            </h1>
            <p class="text-gray-500 text-sm mt-1">Configure and manage system-wide settings</p>
        </div>
        <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg flex items-center gap-2 transition shadow-sm hover:shadow-md">
            <i class="fa-solid fa-plus-circle"></i> Add Setting
        </button>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> px-4 py-3 rounded-lg mb-4 flex items-center gap-3">
    <i class="fa-solid <?php echo $flash_type === 'success' ? 'fa-check-circle text-green-500' : ($flash_type === 'error' ? 'fa-exclamation-circle text-red-500' : ($flash_type === 'warning' ? 'fa-triangle-exclamation text-yellow-500' : 'fa-info-circle text-blue-500')); ?>"></i>
    <span><?php echo $flash_message; ?></span>
</div>
<?php endif; ?>

<!-- Stats Row -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center">
                <i class="fa-solid fa-sliders text-blue-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Total Settings</p>
                <p class="text-xl font-bold text-gray-800"><?php echo number_format($total); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-purple-100 flex items-center justify-center">
                <i class="fa-solid fa-layer-group text-purple-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Groups</p>
                <p class="text-xl font-bold text-gray-800"><?php echo number_format($groups->num_rows); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fa-solid fa-check-circle text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Active Settings</p>
                <p class="text-xl font-bold text-gray-800"><?php echo number_format($total); ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-orange-100 flex items-center justify-center">
                <i class="fa-solid fa-clock text-orange-600"></i>
            </div>
            <div>
                <p class="text-sm text-gray-500">Last Updated</p>
                <p class="text-xl font-bold text-gray-800"><?php echo date('M j'); ?></p>
            </div>
        </div>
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
    <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition">
        <i class="fa-solid fa-clipboard text-2xl text-green-600 mb-2 block"></i>
        <span class="text-sm font-medium">Audit Logs</span>
    </a>
</div>

<!-- Add/Edit Form -->
<div id="settingForm" class="bg-white rounded-xl border border-gray-200 p-6 mb-6 shadow-sm" style="display: none;">
    <div class="flex items-center justify-between mb-4">
        <h2 id="formTitle" class="text-lg font-semibold text-gray-800 flex items-center gap-2">
            <i class="fa-solid fa-plus-circle text-blue-600"></i> Add New Setting
        </h2>
        <button onclick="hideForm()" class="text-gray-400 hover:text-gray-600">
            <i class="fa-solid fa-times text-xl"></i>
        </button>
    </div>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="setting_id" id="formSettingId" value="0">
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Setting Key *</label>
            <input type="text" name="setting_key" id="formSettingKey" class="form-control" required>
            <p class="text-xs text-gray-500 mt-1">Unique identifier (e.g., "org_name", "currency", "date_format")</p>
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Setting Value *</label>
            <input type="text" name="setting_value" id="formSettingValue" class="form-control" required>
            <p class="text-xs text-gray-500 mt-1">The actual value for this setting</p>
        </div>
        
        <div class="form-group md:col-span-2">
            <label class="form-label">Setting Group</label>
            <input type="text" name="setting_group" id="formSettingGroup" class="form-control" value="general">
            <p class="text-xs text-gray-500 mt-1">Group name (e.g., "general", "finance", "notifications", "appearance")</p>
        </div>
        
        <div class="md:col-span-2 flex gap-3 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition">
                <i class="fa-solid fa-save"></i> <span id="formSubmitText">Save Setting</span>
            </button>
            <button type="button" onclick="hideForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium transition">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Filters -->
<div class="bg-white rounded-xl border border-gray-200 p-4 mb-6 shadow-sm">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <div class="relative">
                <i class="fa-solid fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" name="search" placeholder="Search by key or value..." 
                       value="<?php echo htmlspecialchars($search); ?>"
                       class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
        </div>
        <select name="group" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
            <option value="">All Groups</option>
            <?php while ($g = $groups->fetch_assoc()): ?>
            <option value="<?php echo htmlspecialchars($g['setting_group']); ?>" <?php echo $group === $g['setting_group'] ? 'selected' : ''; ?>>
                <?php echo ucfirst(htmlspecialchars($g['setting_group'])); ?>
            </option>
            <?php endwhile; ?>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-filter"></i> Filter
        </button>
        <a href="<?php echo BASE_URL; ?>/admin/settings.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Settings Table -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Key</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Value</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Group</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if ($settings->num_rows === 0): ?>
                <tr>
                    <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                        <i class="fa-solid fa-sliders text-4xl block mb-3 text-gray-300"></i>
                        <p class="text-lg font-medium text-gray-400">No settings found</p>
                        <p class="text-sm text-gray-400 mt-1">Try adjusting your search or create a new setting</p>
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($setting = $settings->fetch_assoc()): 
                    $group_colors = [
                        'general' => 'bg-blue-100 text-blue-700',
                        'finance' => 'bg-green-100 text-green-700',
                        'notifications' => 'bg-purple-100 text-purple-700',
                        'appearance' => 'bg-pink-100 text-pink-700',
                        'security' => 'bg-red-100 text-red-700',
                        'email' => 'bg-orange-100 text-orange-700'
                    ];
                    $group_color = $group_colors[$setting['setting_group']] ?? 'bg-gray-100 text-gray-700';
                    $is_important = in_array($setting['setting_key'], ['org_name', 'org_abbreviation', 'org_email', 'org_phone', 'currency', 'timezone']);
                ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-6 py-3">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-sm font-medium text-gray-800"><?php echo htmlspecialchars($setting['setting_key']); ?></span>
                            <?php if ($is_important): ?>
                            <span class="text-xs px-1.5 py-0.5 rounded bg-yellow-100 text-yellow-700 font-medium">System</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-6 py-3">
                        <span class="text-sm text-gray-700 font-mono bg-gray-50 px-3 py-1 rounded border border-gray-200">
                            <?php echo htmlspecialchars($setting['setting_value'] ?? '-'); ?>
                        </span>
                    </td>
                    <td class="px-6 py-3">
                        <span class="inline-flex px-3 py-1 text-xs font-medium rounded-full <?php echo $group_color; ?>">
                            <?php echo ucfirst(htmlspecialchars($setting['setting_group'] ?? 'general')); ?>
                        </span>
                    </td>
                    <td class="px-6 py-3">
                        <div class="flex gap-2">
                            <button onclick="editSetting(<?php echo htmlspecialchars(json_encode($setting)); ?>)" 
                                    class="text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 p-2 rounded-lg transition" 
                                    title="Edit Setting">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this setting?')">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="setting_id" value="<?php echo $setting['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 bg-red-50 hover:bg-red-100 p-2 rounded-lg transition" title="Delete Setting">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="px-6 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2 bg-gray-50">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?> settings</p>
        <div class="flex gap-1">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?><?php echo $group ? '&group=' . urlencode($group) : ''; ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> transition">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function showAddForm() {
    document.getElementById('settingForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Add New Setting';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formSettingId').value = '0';
    document.getElementById('formSettingKey').value = '';
    document.getElementById('formSettingValue').value = '';
    document.getElementById('formSettingGroup').value = 'general';
    document.getElementById('formSubmitText').textContent = 'Save Setting';
    document.getElementById('settingForm').scrollIntoView({ behavior: 'smooth' });
}

function hideForm() {
    document.getElementById('settingForm').style.display = 'none';
}

function editSetting(setting) {
    document.getElementById('settingForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Edit Setting';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formSettingId').value = setting.id;
    document.getElementById('formSettingKey').value = setting.setting_key;
    document.getElementById('formSettingValue').value = setting.setting_value || '';
    document.getElementById('formSettingGroup').value = setting.setting_group || 'general';
    document.getElementById('formSubmitText').textContent = 'Update Setting';
    document.getElementById('settingForm').scrollIntoView({ behavior: 'smooth' });
}

// Auto-hide flash messages
document.addEventListener('DOMContentLoaded', function() {
    const flashMessages = document.querySelectorAll('[class^="flash-"]');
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
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
</style>

<?php
$content = ob_get_clean();
renderPage('System Settings', 'Configure and manage system-wide settings', $content);
?>