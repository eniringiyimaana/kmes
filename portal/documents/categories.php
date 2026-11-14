<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$error = '';

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'document_categories'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (!$table_exists) {
    // Create table if not exists
    $db->query("
        CREATE TABLE IF NOT EXISTS document_categories (
            id INT(11) NOT NULL AUTO_INCREMENT,
            category_name VARCHAR(50) NOT NULL,
            description TEXT,
            access_level VARCHAR(20) DEFAULT 'public',
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY idx_category_name (category_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // Insert defaults
    $defaults = [
        ['Constitution', 'Organizational Constitution', 'protected'],
        ['Policies', 'Organizational Policies', 'protected'],
        ['Minutes', 'Meeting Minutes', 'protected'],
        ['Reports', 'Organizational Reports', 'protected'],
        ['Contracts', 'Contracts and Agreements', 'protected'],
        ['Member Documents', 'Member-related Documents', 'private'],
        ['Project Documents', 'Project-related Documents', 'protected']
    ];
    
    foreach ($defaults as $d) {
        $stmt = $db->prepare("INSERT INTO document_categories (category_name, description, access_level) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $d[0], $d[1], $d[2]);
        $stmt->execute();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $category_name = sanitize($_POST['category_name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $access_level = sanitize($_POST['access_level'] ?? 'public');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    if (empty($category_name)) $errors[] = 'Category name is required';
    
    if ($action === 'add') {
        // Check duplicate
        $check = $db->prepare("SELECT id FROM document_categories WHERE category_name = ?");
        $check->bind_param("s", $category_name);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Category name already exists';
        }
        
        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO document_categories (category_name, description, access_level, is_active) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $category_name, $description, $access_level, $is_active);
            $stmt->execute();
            $_SESSION['flash_message'] = "Document category created successfully!";
            $_SESSION['flash_type'] = 'success';
        }
    } elseif ($action === 'edit' && $id) {
        // Check duplicate (excluding current)
        $check = $db->prepare("SELECT id FROM document_categories WHERE category_name = ? AND id != ?");
        $check->bind_param("si", $category_name, $id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Category name already exists';
        }
        
        if (empty($errors)) {
            $stmt = $db->prepare("UPDATE document_categories SET category_name = ?, description = ?, access_level = ?, is_active = ? WHERE id = ?");
            $stmt->bind_param("sssii", $category_name, $description, $access_level, $is_active, $id);
            $stmt->execute();
            $_SESSION['flash_message'] = "Document category updated successfully!";
            $_SESSION['flash_type'] = 'success';
        }
    } elseif ($action === 'delete' && $id) {
        // Check if category is in use
        $check = $db->prepare("SELECT COUNT(*) as count FROM documents WHERE category_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
        
        if ($count > 0) {
            $_SESSION['flash_message'] = "Cannot delete category. It has $count document(s) associated with it.";
            $_SESSION['flash_type'] = 'warning';
        } else {
            $stmt = $db->prepare("DELETE FROM document_categories WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $_SESSION['flash_message'] = "Document category deleted successfully!";
            $_SESSION['flash_type'] = 'success';
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['flash_message'] = implode('<br>', $errors);
        $_SESSION['flash_type'] = 'error';
    }
    
    header('Location: ' . BASE_URL . '/documents/categories.php');
    exit;
}

$categories = $db->query("SELECT * FROM document_categories ORDER BY category_name");

$access_levels = ['public', 'protected', 'private'];

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-folder-tree"></i> Document Categories</h1>
            <p class="text-gray-500 text-sm">Manage document categories and access levels</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/documents/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Documents
            </a>
            <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Category
            </button>
        </div>
    </div>
</div>

<!-- Add/Edit Form -->
<div id="categoryForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 id="formTitle" class="text-lg font-semibold text-gray-800 mb-4">Add Document Category</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="id" id="formId" value="0">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Category Name *</label>
                <input type="text" name="category_name" id="formCategoryName" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label">Access Level</label>
                <select name="access_level" id="formAccessLevel" class="form-control">
                    <?php foreach ($access_levels as $level): ?>
                    <option value="<?php echo $level; ?>"><?php echo ucfirst($level); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Description</label>
            <textarea name="description" id="formDescription" rows="2" class="form-control"></textarea>
        </div>
        
        <div class="form-group">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_active" id="formIsActive" value="1" checked>
                <span class="text-sm text-gray-700">Active</span>
            </label>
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

<!-- Categories Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Access Level</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($cat = $categories->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800"><?php echo htmlspecialchars($cat['category_name']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($cat['description'] ?? '-'); ?></td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full bg-<?php echo $cat['access_level'] === 'public' ? 'green' : ($cat['access_level'] === 'protected' ? 'yellow' : 'red'); ?>-100 text-<?php echo $cat['access_level'] === 'public' ? 'green' : ($cat['access_level'] === 'protected' ? 'yellow' : 'red'); ?>-600">
                            <?php echo ucfirst($cat['access_level']); ?>
                        </span>
                    </td>
                    <td class="px-4 py-3"><?php echo $cat['is_active'] ? '<span class="text-green-600">✅ Active</span>' : '<span class="text-red-600">❌ Inactive</span>'; ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <button onclick="editCategory(<?php echo htmlspecialchars(json_encode($cat)); ?>)" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this category?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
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
</div>

<script>
function showAddForm() {
    document.getElementById('categoryForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Add Document Category';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formId').value = '0';
    document.getElementById('formCategoryName').value = '';
    document.getElementById('formDescription').value = '';
    document.getElementById('formAccessLevel').value = 'public';
    document.getElementById('formIsActive').checked = true;
    document.getElementById('formSubmitText').textContent = 'Save Category';
    document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
}

function hideForm() {
    document.getElementById('categoryForm').style.display = 'none';
}

function editCategory(cat) {
    document.getElementById('categoryForm').style.display = 'block';
    document.getElementById('formTitle').textContent = 'Edit Document Category';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value = cat.id;
    document.getElementById('formCategoryName').value = cat.category_name;
    document.getElementById('formDescription').value = cat.description || '';
    document.getElementById('formAccessLevel').value = cat.access_level || 'public';
    document.getElementById('formIsActive').checked = cat.is_active == 1;
    document.getElementById('formSubmitText').textContent = 'Update Category';
    document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
}
</script>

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
renderPage('Document Categories', 'Manage document categories and access levels', $content);
?>