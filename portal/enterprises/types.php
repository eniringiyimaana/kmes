<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$error = '';
$success = '';

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'project_types'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (!$table_exists) {
    // Create table if not exists
    $db->query("
        CREATE TABLE IF NOT EXISTS project_types (
            id INT(11) NOT NULL AUTO_INCREMENT,
            type_key VARCHAR(50) NOT NULL,
            type_name VARCHAR(100) NOT NULL,
            icon VARCHAR(50) DEFAULT 'fa-folder',
            category VARCHAR(50) DEFAULT 'general',
            description TEXT,
            is_active TINYINT(1) DEFAULT 1,
            sort_order INT(11) DEFAULT 0,
            created_by INT(11) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_type_key (type_key),
            UNIQUE KEY idx_type_name (type_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Insert defaults
    $defaults = [
        ['agriculture', 'Agriculture', 'fa-tractor', 'agriculture', 1],
        ['poultry', 'Poultry', 'fa-egg', 'agriculture', 2],
        ['handcrafts', 'Handcrafts', 'fa-scissors', 'manufacturing', 3],
        ['digital', 'Digital Services', 'fa-laptop', 'services', 4],
        ['construction', 'Construction', 'fa-hard-hat', 'construction', 5],
        ['bricklaying', 'Bricklaying', 'fa-brick', 'construction', 6],
        ['small_business', 'Small Business', 'fa-store', 'business', 7],
        ['joint_enterprise', 'Joint Enterprise', 'fa-handshake', 'collective', 8],
        ['other', 'Other', 'fa-box', 'general', 99]
    ];
    
    foreach ($defaults as $d) {
        $stmt = $db->prepare("INSERT INTO project_types (type_key, type_name, icon, category, sort_order) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssi", $d[0], $d[1], $d[2], $d[3], $d[4]);
        $stmt->execute();
    }
    
    $table_exists = true;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if ($csrf_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $type_key = sanitize($_POST['type_key'] ?? '');
        $type_name = sanitize($_POST['type_name'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-folder');
        $category = sanitize($_POST['category'] ?? 'general');
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $errors = [];
        if (empty($type_key)) $errors[] = 'Type key is required';
        if (empty($type_name)) $errors[] = 'Type name is required';
        
        // Check for duplicates
        if ($type_key) {
            $check_sql = "SELECT id FROM project_types WHERE type_key = ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("s", $type_key);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Type key already exists';
            }
        }
        if ($type_name) {
            $check_sql = "SELECT id FROM project_types WHERE type_name = ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("s", $type_name);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Type name already exists';
            }
        }
        
        if (empty($errors)) {
            $sql = "INSERT INTO project_types (type_key, type_name, icon, category, description, is_active, sort_order, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sssssiii", $type_key, $type_name, $icon, $category, $description, $is_active, $sort_order, $auth->getUserId());
            
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Project type <strong>$type_name</strong> created successfully!";
                $_SESSION['flash_type'] = 'success';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/types.php');
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $type_key = sanitize($_POST['type_key'] ?? '');
        $type_name = sanitize($_POST['type_name'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-folder');
        $category = sanitize($_POST['category'] ?? 'general');
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $errors = [];
        if (empty($type_key)) $errors[] = 'Type key is required';
        if (empty($type_name)) $errors[] = 'Type name is required';
        
        if (empty($errors)) {
            $sql = "UPDATE project_types SET 
                    type_key = ?, type_name = ?, icon = ?, category = ?, 
                    description = ?, is_active = ?, sort_order = ?
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sssssiii", $type_key, $type_name, $icon, $category, $description, $is_active, $sort_order, $id);
            
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Project type <strong>$type_name</strong> updated successfully!";
                $_SESSION['flash_type'] = 'success';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/types.php');
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $sql = "DELETE FROM project_types WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Project type deleted successfully!";
                $_SESSION['flash_type'] = 'success';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/types.php');
                exit;
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $current = (int)($_POST['current'] ?? 0);
        $new = $current ? 0 : 1;
        
        $sql = "UPDATE project_types SET is_active = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ii", $new, $id);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . '/enterprises/types.php');
            exit;
        }
    }
}

// Get categories for dropdown
$categories_sql = "SELECT category_key, category_name FROM enterprise_categories WHERE is_active = 1 ORDER BY sort_order";
$categories_result = $db->query($categories_sql);

// Get all project types
$types_sql = "SELECT pt.*, ec.category_name as category_display 
              FROM project_types pt
              LEFT JOIN enterprise_categories ec ON pt.category = ec.category_key
              ORDER BY pt.sort_order ASC, pt.type_name ASC";
$types = $db->query($types_sql);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-tags"></i> Project Types</h1>
            <p class="text-gray-500 text-sm">Manage project types that appear in the dropdown</p>
        </div>
        <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Add Type
        </button>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (isset($_SESSION['flash_message'])): ?>
<div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4">
    <?php echo $_SESSION['flash_message']; unset($_SESSION['flash_message']); ?>
</div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div id="typeForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 id="formTitle" class="text-lg font-semibold text-gray-800 mb-4">Add New Project Type</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="id" id="formId" value="0">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Type Key *</label>
                <input type="text" name="type_key" id="formTypeKey" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Unique identifier (e.g., "catering", "transport")</p>
            </div>
            <div class="form-group">
                <label class="form-label">Type Name *</label>
                <input type="text" name="type_name" id="formTypeName" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Display name (e.g., "Catering", "Transport")</p>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Icon (Font Awesome)</label>
                <input type="text" name="icon" id="formIcon" class="form-control" value="fa-folder">
                <p class="text-xs text-gray-500 mt-1">e.g., fa-tractor, fa-egg, fa-laptop</p>
            </div>
            <div class="form-group">
                <label class="form-label">Category</label>
                <select name="category" id="formCategory" class="form-control">
                    <option value="general">General</option>
                    <?php 
                    $categories_result->data_seek(0);
                    while ($cat = $categories_result->fetch_assoc()): 
                    ?>
                    <option value="<?php echo $cat['category_key']; ?>">
                        <?php echo htmlspecialchars($cat['category_name']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
                <p class="text-xs text-gray-500 mt-1">
                    <a href="<?php echo BASE_URL; ?>/enterprises/categories.php" class="text-blue-600 hover:underline">Manage categories</a>
                </p>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Sort Order</label>
                <input type="number" name="sort_order" id="formSortOrder" class="form-control" value="0">
                <p class="text-xs text-gray-500 mt-1">Lower numbers appear first</p>
            </div>
            <div class="form-group flex items-end">
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="is_active" id="formIsActive" value="1" checked>
                    <span class="text-sm text-gray-700">Active</span>
                </label>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" id="formDescription" rows="2" class="form-control"></textarea>
        </div>
        
        <div class="flex gap-3 mt-4 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> <span id="formSubmitText">Save Type</span>
            </button>
            <button type="button" onclick="hideForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Types List -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Key</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Icon</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Sort</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($types->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-tags text-4xl block mb-2 text-gray-300"></i>
                        No project types found. Create your first type above!
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($type = $types->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <i class="fa-solid <?php echo htmlspecialchars($type['icon'] ?? 'fa-folder'); ?>"></i>
                        <?php echo htmlspecialchars($type['type_name']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($type['type_key']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <?php echo htmlspecialchars($type['category_display'] ?? ucfirst($type['category'])); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($type['icon']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $type['sort_order']; ?></td>
                    <td class="px-4 py-3">
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                            <input type="hidden" name="current" value="<?php echo $type['is_active']; ?>">
                            <button type="submit" class="text-sm <?php echo $type['is_active'] ? 'text-green-600' : 'text-red-600'; ?> hover:underline">
                                <?php echo $type['is_active'] ? '✅ Active' : '❌ Inactive'; ?>
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <button onclick="editType(<?php echo htmlspecialchars(json_encode($type)); ?>)" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i> Edit
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this project type?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i> Delete
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function showAddForm() {
    document.getElementById('typeForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Add New Project Type';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formId').value = '0';
    document.getElementById('formTypeKey').value = '';
    document.getElementById('formTypeName').value = '';
    document.getElementById('formIcon').value = 'fa-folder';
    document.getElementById('formCategory').value = 'general';
    document.getElementById('formSortOrder').value = '0';
    document.getElementById('formIsActive').checked = true;
    document.getElementById('formDescription').value = '';
    document.getElementById('formSubmitText').textContent = 'Save Type';
    document.getElementById('typeForm').scrollIntoView({ behavior: 'smooth' });
}

function hideForm() {
    document.getElementById('typeForm').style.display = 'none';
}

function editType(type) {
    document.getElementById('typeForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Edit Project Type';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value = type.id;
    document.getElementById('formTypeKey').value = type.type_key;
    document.getElementById('formTypeName').value = type.type_name;
    document.getElementById('formIcon').value = type.icon || 'fa-folder';
    document.getElementById('formCategory').value = type.category || 'general';
    document.getElementById('formSortOrder').value = type.sort_order || 0;
    document.getElementById('formIsActive').checked = type.is_active == 1;
    document.getElementById('formDescription').value = type.description || '';
    document.getElementById('formSubmitText').textContent = 'Update Type';
    document.getElementById('typeForm').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php
$content = ob_get_clean();
renderPage('Project Types', 'Manage project types for the system', $content);
?>