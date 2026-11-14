<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$error = '';
$success = '';

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'enterprise_categories'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (!$table_exists) {
    // Create table if not exists
    $db->query("
        CREATE TABLE IF NOT EXISTS enterprise_categories (
            id INT(11) NOT NULL AUTO_INCREMENT,
            category_key VARCHAR(50) NOT NULL,
            category_name VARCHAR(100) NOT NULL,
            icon VARCHAR(50) DEFAULT 'fa-folder',
            color VARCHAR(20) DEFAULT 'blue',
            description TEXT,
            is_active TINYINT(1) DEFAULT 1,
            sort_order INT(11) DEFAULT 0,
            created_by INT(11) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_category_key (category_key),
            UNIQUE KEY idx_category_name (category_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Insert defaults
    $defaults = [
        ['agriculture', 'Agriculture', 'fa-tractor', 'green', 1],
        ['construction', 'Construction', 'fa-hard-hat', 'orange', 2],
        ['services', 'Services', 'fa-server', 'blue', 3],
        ['manufacturing', 'Manufacturing', 'fa-industry', 'purple', 4],
        ['business', 'Business', 'fa-store', 'yellow', 5],
        ['collective', 'Collective', 'fa-handshake', 'red', 6],
        ['general', 'General', 'fa-folder', 'gray', 99]
    ];
    
    foreach ($defaults as $d) {
        $stmt = $db->prepare("INSERT INTO enterprise_categories (category_key, category_name, icon, color, sort_order) VALUES (?, ?, ?, ?, ?)");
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
        $category_key = sanitize($_POST['category_key'] ?? '');
        $category_name = sanitize($_POST['category_name'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-folder');
        $color = sanitize($_POST['color'] ?? 'blue');
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $errors = [];
        if (empty($category_key)) $errors[] = 'Category key is required';
        if (empty($category_name)) $errors[] = 'Category name is required';
        
        // Check for duplicates
        if ($category_key) {
            $check_sql = "SELECT id FROM enterprise_categories WHERE category_key = ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("s", $category_key);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Category key already exists';
            }
        }
        if ($category_name) {
            $check_sql = "SELECT id FROM enterprise_categories WHERE category_name = ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("s", $category_name);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Category name already exists';
            }
        }
        
        if (empty($errors)) {
            $sql = "INSERT INTO enterprise_categories (category_key, category_name, icon, color, description, is_active, sort_order, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sssssiii", $category_key, $category_name, $icon, $color, $description, $is_active, $sort_order, $auth->getUserId());
            
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Enterprise category <strong>$category_name</strong> created successfully!";
                $_SESSION['flash_type'] = 'success';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/categories.php');
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $category_key = sanitize($_POST['category_key'] ?? '');
        $category_name = sanitize($_POST['category_name'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-folder');
        $color = sanitize($_POST['color'] ?? 'blue');
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $errors = [];
        if (empty($category_key)) $errors[] = 'Category key is required';
        if (empty($category_name)) $errors[] = 'Category name is required';
        
        if (empty($errors)) {
            $sql = "UPDATE enterprise_categories SET 
                    category_key = ?, category_name = ?, icon = ?, color = ?, 
                    description = ?, is_active = ?, sort_order = ?
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("sssssiii", $category_key, $category_name, $icon, $color, $description, $is_active, $sort_order, $id);
            
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Enterprise category <strong>$category_name</strong> updated successfully!";
                $_SESSION['flash_type'] = 'success';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/categories.php');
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
            $sql = "DELETE FROM enterprise_categories WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Enterprise category deleted successfully!";
                $_SESSION['flash_type'] = 'success';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . BASE_URL . '/enterprises/categories.php');
                exit;
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $current = (int)($_POST['current'] ?? 0);
        $new = $current ? 0 : 1;
        
        $sql = "UPDATE enterprise_categories SET is_active = ? WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->bind_param("ii", $new, $id);
        if ($stmt->execute()) {
            header('Location: ' . BASE_URL . '/enterprises/categories.php');
            exit;
        }
    }
}

// Get all categories
$categories_sql = "SELECT * FROM enterprise_categories ORDER BY sort_order ASC, category_name ASC";
$categories = $db->query($categories_sql);

// Color options for dropdown
$colors = [
    'blue' => '🔵 Blue',
    'green' => '🟢 Green',
    'yellow' => '🟡 Yellow',
    'orange' => '🟠 Orange',
    'red' => '🔴 Red',
    'purple' => '🟣 Purple',
    'pink' => '🩷 Pink',
    'gray' => '⚪ Gray',
    'black' => '⚫ Black',
    'teal' => '🩵 Teal',
    'indigo' => '💜 Indigo'
];

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-layer-group"></i> Enterprise Categories</h1>
            <p class="text-gray-500 text-sm">Manage categories for enterprise types and projects</p>
        </div>
        <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Add Category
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
<div id="categoryForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 id="formTitle" class="text-lg font-semibold text-gray-800 mb-4">Add New Enterprise Category</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="id" id="formId" value="0">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Category Key *</label>
                <input type="text" name="category_key" id="formCategoryKey" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Unique identifier (e.g., "agriculture", "services")</p>
            </div>
            <div class="form-group">
                <label class="form-label">Category Name *</label>
                <input type="text" name="category_name" id="formCategoryName" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Display name (e.g., "Agriculture", "Services")</p>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Icon (Font Awesome)</label>
                <input type="text" name="icon" id="formIcon" class="form-control" value="fa-folder">
                <p class="text-xs text-gray-500 mt-1">e.g., fa-tractor, fa-egg, fa-laptop</p>
            </div>
            <div class="form-group">
                <label class="form-label">Color</label>
                <select name="color" id="formColor" class="form-control">
                    <?php foreach ($colors as $value => $label): ?>
                    <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                    <?php endforeach; ?>
                </select>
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
                <i class="fa-solid fa-save"></i> <span id="formSubmitText">Save Category</span>
            </button>
            <button type="button" onclick="hideForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Categories List -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Key</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Icon</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Color</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Sort</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($categories->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-layer-group text-4xl block mb-2 text-gray-300"></i>
                        No enterprise categories found. Create your first category above!
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($cat = $categories->fetch_assoc()): 
                    $color_map = [
                        'blue' => 'text-blue-600',
                        'green' => 'text-green-600',
                        'yellow' => 'text-yellow-600',
                        'orange' => 'text-orange-600',
                        'red' => 'text-red-600',
                        'purple' => 'text-purple-600',
                        'pink' => 'text-pink-600',
                        'gray' => 'text-gray-500',
                        'black' => 'text-gray-800',
                        'teal' => 'text-teal-600',
                        'indigo' => 'text-indigo-600'
                    ];
                    $color_class = $color_map[$cat['color']] ?? 'text-gray-600';
                ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <span class="<?php echo $color_class; ?>">●</span>
                        <?php echo htmlspecialchars($cat['category_name']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($cat['category_key']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><i class="fa-solid <?php echo htmlspecialchars($cat['icon']); ?>"></i> <?php echo htmlspecialchars($cat['icon']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="inline-block w-4 h-4 rounded-full" style="background: <?php echo $cat['color']; ?>;"></span>
                        <?php echo ucfirst($cat['color']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $cat['sort_order']; ?></td>
                    <td class="px-4 py-3">
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                            <input type="hidden" name="current" value="<?php echo $cat['is_active']; ?>">
                            <button type="submit" class="text-sm <?php echo $cat['is_active'] ? 'text-green-600' : 'text-red-600'; ?> hover:underline">
                                <?php echo $cat['is_active'] ? '✅ Active' : '❌ Inactive'; ?>
                            </button>
                        </form>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <button onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i> Edit
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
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
    document.getElementById('categoryForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Add New Enterprise Category';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formId').value = '0';
    document.getElementById('formCategoryKey').value = '';
    document.getElementById('formCategoryName').value = '';
    document.getElementById('formIcon').value = 'fa-folder';
    document.getElementById('formColor').value = 'blue';
    document.getElementById('formSortOrder').value = '0';
    document.getElementById('formIsActive').checked = true;
    document.getElementById('formDescription').value = '';
    document.getElementById('formSubmitText').textContent = 'Save Category';
    document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
}

function hideForm() {
    document.getElementById('categoryForm').style.display = 'none';
}

function editCategory(cat) {
    document.getElementById('categoryForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Edit Enterprise Category';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value = cat.id;
    document.getElementById('formCategoryKey').value = cat.category_key;
    document.getElementById('formCategoryName').value = cat.category_name;
    document.getElementById('formIcon').value = cat.icon || 'fa-folder';
    document.getElementById('formColor').value = cat.color || 'blue';
    document.getElementById('formSortOrder').value = cat.sort_order || 0;
    document.getElementById('formIsActive').checked = cat.is_active == 1;
    document.getElementById('formDescription').value = cat.description || '';
    document.getElementById('formSubmitText').textContent = 'Update Category';
    document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
}
</script>

<?php
$content = ob_get_clean();
renderPage('Enterprise Categories', 'Manage categories for enterprises and projects', $content);
?>