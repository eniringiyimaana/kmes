<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();
$error = '';
$success = '';

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'asset_categories'");
$table_exists = $table_check && $table_check->num_rows > 0;

if (!$table_exists) {
    // Create table if not exists
    $db->query("
        CREATE TABLE IF NOT EXISTS asset_categories (
            id INT(11) NOT NULL AUTO_INCREMENT,
            category_key VARCHAR(50) NOT NULL,
            category_name VARCHAR(100) NOT NULL,
            icon VARCHAR(50) DEFAULT 'fa-box',
            color VARCHAR(20) DEFAULT 'blue',
            description TEXT,
            depreciation_rate DECIMAL(5,2) DEFAULT 0.00,
            useful_life_years INT(11) DEFAULT 5,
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
        ['office_equipment', 'Office Equipment', 'fa-print', 'blue', 20.00, 5, 1],
        ['computers', 'Computers & IT', 'fa-laptop', 'purple', 33.33, 3, 2],
        ['vehicles', 'Vehicles', 'fa-car', 'orange', 25.00, 4, 3],
        ['furniture', 'Furniture', 'fa-chair', 'green', 10.00, 10, 4],
        ['machinery', 'Machinery', 'fa-industry', 'red', 15.00, 7, 5],
        ['tools', 'Tools', 'fa-toolbox', 'yellow', 20.00, 5, 6],
        ['land_buildings', 'Land & Buildings', 'fa-building', 'indigo', 2.00, 50, 7],
        ['other', 'Other', 'fa-box', 'gray', 10.00, 10, 99]
    ];
    
    foreach ($defaults as $d) {
        $stmt = $db->prepare("INSERT INTO asset_categories (category_key, category_name, icon, color, depreciation_rate, useful_life_years, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssddi", $d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6]);
        $stmt->execute();
    }
    
    $table_exists = true;
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $category_key = sanitize(strtolower(str_replace(' ', '_', $_POST['category_key'] ?? '')));
        $category_name = sanitize($_POST['category_name'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-box');
        $color = sanitize($_POST['color'] ?? 'blue');
        $description = sanitize($_POST['description'] ?? '');
        $depreciation_rate = (float)($_POST['depreciation_rate'] ?? 0);
        $useful_life_years = (int)($_POST['useful_life_years'] ?? 5);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $errors = [];
        if (empty($category_key)) $errors[] = 'Category key is required';
        if (empty($category_name)) $errors[] = 'Category name is required';
        
        // Check duplicates
        if ($category_key) {
            $check = $db->prepare("SELECT id FROM asset_categories WHERE category_key = ?");
            $check->bind_param("s", $category_key);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'Category key already exists';
            }
        }
        if ($category_name) {
            $check = $db->prepare("SELECT id FROM asset_categories WHERE category_name = ?");
            $check->bind_param("s", $category_name);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'Category name already exists';
            }
        }
        
        if (empty($errors)) {
            $sql = "INSERT INTO asset_categories (
                category_key, category_name, icon, color, description,
                depreciation_rate, useful_life_years, is_active, sort_order, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $db->prepare($sql);
            $stmt->bind_param(
                "sssssddiii",
                $category_key, $category_name, $icon, $color, $description,
                $depreciation_rate, $useful_life_years, $is_active, $sort_order,
                $auth->getUserId()
            );
            
            if ($stmt->execute()) {
                $_SESSION['flash_message'] = "Asset category <strong>$category_name</strong> created successfully!";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . BASE_URL . '/assets/categories.php');
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $category_key = sanitize(strtolower(str_replace(' ', '_', $_POST['category_key'] ?? '')));
        $category_name = sanitize($_POST['category_name'] ?? '');
        $icon = sanitize($_POST['icon'] ?? 'fa-box');
        $color = sanitize($_POST['color'] ?? 'blue');
        $description = sanitize($_POST['description'] ?? '');
        $depreciation_rate = (float)($_POST['depreciation_rate'] ?? 0);
        $useful_life_years = (int)($_POST['useful_life_years'] ?? 5);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        $errors = [];
        if (empty($category_key)) $errors[] = 'Category key is required';
        if (empty($category_name)) $errors[] = 'Category name is required';
        
        // Check duplicates (excluding current)
        if ($category_key && $category_key !== $_POST['original_key'] ?? '') {
            $check = $db->prepare("SELECT id FROM asset_categories WHERE category_key = ? AND id != ?");
            $check->bind_param("si", $category_key, $id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'Category key already exists';
            }
        }
        if ($category_name && $category_name !== $_POST['original_name'] ?? '') {
            $check = $db->prepare("SELECT id FROM asset_categories WHERE category_name = ? AND id != ?");
            $check->bind_param("si", $category_name, $id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $errors[] = 'Category name already exists';
            }
        }
        
        if (empty($errors)) {
            $sql = "UPDATE asset_categories SET 
                    category_key = ?, category_name = ?, icon = ?, color = ?,
                    description = ?, depreciation_rate = ?, useful_life_years = ?,
                    is_active = ?, sort_order = ?
                    WHERE id = ?";
            
            $stmt = $db->prepare($sql);
            $stmt->bind_param(
                "sssssddiii",
                $category_key, $category_name, $icon, $color, $description,
                $depreciation_rate, $useful_life_years, $is_active, $sort_order,
                $id
            );
            
            if ($stmt->execute()) {
                // Update assets with old category name if changed
                if ($category_name !== $_POST['original_name'] ?? '') {
                    $update_assets = $db->prepare("UPDATE assets SET category = ? WHERE category = ?");
                    $update_assets->bind_param("ss", $category_name, $_POST['original_name'] ?? '');
                    $update_assets->execute();
                }
                
                $_SESSION['flash_message'] = "Asset category <strong>$category_name</strong> updated successfully!";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . BASE_URL . '/assets/categories.php');
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        
        // Check if category is in use
        $category = $db->query("SELECT category_name FROM asset_categories WHERE id = $id")->fetch_assoc();
        if ($category) {
            $check = $db->prepare("SELECT COUNT(*) as count FROM assets WHERE category = ?");
            $check->bind_param("s", $category['category_name']);
            $check->execute();
            $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
            
            if ($count > 0) {
                $_SESSION['flash_message'] = "Cannot delete category. It has $count asset(s) associated with it.";
                $_SESSION['flash_type'] = 'warning';
            } else {
                $stmt = $db->prepare("DELETE FROM asset_categories WHERE id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $_SESSION['flash_message'] = "Asset category deleted successfully!";
                $_SESSION['flash_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/assets/categories.php');
        exit;
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $current = (int)($_POST['current'] ?? 0);
        $new = $current ? 0 : 1;
        
        $stmt = $db->prepare("UPDATE asset_categories SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $new, $id);
        $stmt->execute();
        header('Location: ' . BASE_URL . '/assets/categories.php');
        exit;
    }
}

// Get all categories
$categories_sql = "SELECT * FROM asset_categories ORDER BY sort_order ASC, category_name ASC";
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
    'indigo' => '💜 Indigo',
    'emerald' => '🟢 Emerald',
    'gold' => '🟡 Gold'
];

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-layer-group"></i> Asset Categories</h1>
            <p class="text-gray-500 text-sm">Manage asset categories and depreciation rates</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo BASE_URL; ?>/assets/index.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-arrow-left"></i> Back to Assets
            </a>
            <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Category
            </button>
        </div>
    </div>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Add/Edit Form -->
<div id="categoryForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 id="formTitle" class="text-lg font-semibold text-gray-800 mb-4">Add New Asset Category</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" id="formAction" value="add">
        <input type="hidden" name="id" id="formId" value="0">
        <input type="hidden" name="original_key" id="formOriginalKey" value="">
        <input type="hidden" name="original_name" id="formOriginalName" value="">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Category Key *</label>
                <input type="text" name="category_key" id="formCategoryKey" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Unique identifier (e.g., "office_equipment", "vehicles")</p>
            </div>
            <div class="form-group">
                <label class="form-label">Category Name *</label>
                <input type="text" name="category_name" id="formCategoryName" class="form-control" required>
                <p class="text-xs text-gray-500 mt-1">Display name (e.g., "Office Equipment", "Vehicles")</p>
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Icon (Font Awesome)</label>
                <input type="text" name="icon" id="formIcon" class="form-control" value="fa-box">
                <p class="text-xs text-gray-500 mt-1">e.g., fa-laptop, fa-car, fa-print</p>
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
                <label class="form-label">Depreciation Rate (%)</label>
                <input type="number" name="depreciation_rate" id="formDepreciationRate" class="form-control" step="0.01" min="0" value="0">
                <p class="text-xs text-gray-500 mt-1">Annual depreciation rate percentage</p>
            </div>
            <div class="form-group">
                <label class="form-label">Useful Life (Years)</label>
                <input type="number" name="useful_life_years" id="formUsefulLife" class="form-control" min="1" value="5">
                <p class="text-xs text-gray-500 mt-1">Expected useful life in years</p>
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

<!-- Categories Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Key</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Icon</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Color</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Depreciation</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Life</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sort</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Assets</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($categories->num_rows === 0): ?>
                <tr>
                    <td colspan="10" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-layer-group text-4xl block mb-2 text-gray-300"></i>
                        No asset categories found. Create your first category above!
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($cat = $categories->fetch_assoc()): 
                    // Count assets in this category
                    $asset_count = getCount('assets', "category = '{$cat['category_name']}'");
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
                        'indigo' => 'text-indigo-600',
                        'emerald' => 'text-emerald-600',
                        'gold' => 'text-yellow-600'
                    ];
                    $color_class = $color_map[$cat['color']] ?? 'text-gray-600';
                ?>
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">
                        <span class="<?php echo $color_class; ?>">●</span>
                        <?php echo htmlspecialchars($cat['category_name']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($cat['category_key']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <i class="fa-solid <?php echo htmlspecialchars($cat['icon']); ?>"></i>
                        <?php echo htmlspecialchars($cat['icon']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="inline-block w-4 h-4 rounded-full" style="background: <?php echo $cat['color']; ?>;"></span>
                        <?php echo ucfirst($cat['color']); ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo number_format($cat['depreciation_rate'], 1); ?>%</td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $cat['useful_life_years']; ?> yrs</td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $cat['sort_order']; ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <a href="<?php echo BASE_URL; ?>/assets/index.php?category=<?php echo urlencode($cat['category_name']); ?>" class="text-blue-600 hover:underline">
                            <?php echo $asset_count; ?> assets
                        </a>
                    </td>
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
                            <?php if ($asset_count == 0): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $cat['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fa-solid fa-trash-can"></i> Delete
                                </button>
                            </form>
                            <?php endif; ?>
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
    document.getElementById('formTitle').textContent = 'Add New Asset Category';
    document.getElementById('formAction').value = 'add';
    document.getElementById('formId').value = '0';
    document.getElementById('formOriginalKey').value = '';
    document.getElementById('formOriginalName').value = '';
    document.getElementById('formCategoryKey').value = '';
    document.getElementById('formCategoryName').value = '';
    document.getElementById('formIcon').value = 'fa-box';
    document.getElementById('formColor').value = 'blue';
    document.getElementById('formDepreciationRate').value = '0';
    document.getElementById('formUsefulLife').value = '5';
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
    document.getElementById('formTitle').textContent = 'Edit Asset Category';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('formId').value = cat.id;
    document.getElementById('formOriginalKey').value = cat.category_key;
    document.getElementById('formOriginalName').value = cat.category_name;
    document.getElementById('formCategoryKey').value = cat.category_key;
    document.getElementById('formCategoryName').value = cat.category_name;
    document.getElementById('formIcon').value = cat.icon || 'fa-box';
    document.getElementById('formColor').value = cat.color || 'blue';
    document.getElementById('formDepreciationRate').value = cat.depreciation_rate || 0;
    document.getElementById('formUsefulLife').value = cat.useful_life_years || 5;
    document.getElementById('formSortOrder').value = cat.sort_order || 0;
    document.getElementById('formIsActive').checked = cat.is_active == 1;
    document.getElementById('formDescription').value = cat.description || '';
    document.getElementById('formSubmitText').textContent = 'Update Category';
    document.getElementById('categoryForm').scrollIntoView({ behavior: 'smooth' });
}
</script>

<style>
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Asset Categories', 'Manage asset categories and depreciation rates', $content);
?>