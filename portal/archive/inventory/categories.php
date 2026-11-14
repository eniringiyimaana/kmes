<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.view');

$db = Database::getInstance();

// Stats
$total_items = getCount('inventory_items');
$active_items = getCount('inventory_items', "status = 'active'");
$low_stock_count = getCount('inventory_items', "current_quantity <= minimum_quantity AND minimum_quantity > 0");
$total_value = getSum('inventory_items', 'unit_cost * current_quantity');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add_category') {
        $cat_key = sanitize($_POST['category_key'] ?? '');
        $cat_name = sanitize($_POST['category_name'] ?? '');
        $cat_icon = sanitize($_POST['icon'] ?? 'fa-box');
        $cat_color = sanitize($_POST['color'] ?? 'blue');
        $cat_desc = sanitize($_POST['description'] ?? '');
        
        if (empty($cat_key) || empty($cat_name)) {
            $_SESSION['flash_message'] = 'Category key and name are required.';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Check for duplicate key
            $check = $db->prepare("SELECT id FROM inventory_categories WHERE category_key = ?");
            $check->bind_param("s", $cat_key);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $_SESSION['flash_message'] = "Category key '<strong>$cat_key</strong>' already exists.";
                $_SESSION['flash_type'] = 'error';
            } else {
                $stmt = $db->prepare("INSERT INTO inventory_categories (category_key, category_name, icon, color, description, is_active, created_by) VALUES (?, ?, ?, ?, ?, 1, ?)");
                $stmt->bind_param("sssssi", $cat_key, $cat_name, $cat_icon, $cat_color, $cat_desc, $auth->getUserId());
                if ($stmt->execute()) {
                    $_SESSION['flash_message'] = "Category '<strong>$cat_name</strong>' added successfully.";
                    $_SESSION['flash_type'] = 'success';
                } else {
                    $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
                    $_SESSION['flash_type'] = 'error';
                }
            }
        }
        header('Location: ' . BASE_URL . '/inventory/categories.php');
        exit;
    } elseif ($action === 'edit_category') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $cat_key = sanitize($_POST['category_key'] ?? '');
        $cat_name = sanitize($_POST['category_name'] ?? '');
        $cat_icon = sanitize($_POST['icon'] ?? 'fa-box');
        $cat_color = sanitize($_POST['color'] ?? 'blue');
        $cat_desc = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($cat_key) || empty($cat_name)) {
            $_SESSION['flash_message'] = 'Category key and name are required.';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Check for duplicate key (excluding current)
            $check = $db->prepare("SELECT id FROM inventory_categories WHERE category_key = ? AND id != ?");
            $check->bind_param("si", $cat_key, $cat_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $_SESSION['flash_message'] = "Category key '<strong>$cat_key</strong>' already exists.";
                $_SESSION['flash_type'] = 'error';
            } else {
                $stmt = $db->prepare("UPDATE inventory_categories SET category_key = ?, category_name = ?, icon = ?, color = ?, description = ?, is_active = ? WHERE id = ?");
                $stmt->bind_param("sssssii", $cat_key, $cat_name, $cat_icon, $cat_color, $cat_desc, $is_active, $cat_id);
                $stmt->execute();
                $_SESSION['flash_message'] = "Category updated successfully.";
                $_SESSION['flash_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/inventory/categories.php');
        exit;
    } elseif ($action === 'delete_category') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        // Check if category is in use
        $check = $db->prepare("SELECT COUNT(*) as count FROM inventory_items WHERE category = (SELECT category_name FROM inventory_categories WHERE id = ?)");
        $check->bind_param("i", $cat_id);
        $check->execute();
        $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
        
        if ($count > 0) {
            $_SESSION['flash_message'] = "Cannot delete category. It has $count item(s) associated with it.";
            $_SESSION['flash_type'] = 'warning';
        } else {
            $cat = $db->query("SELECT category_name FROM inventory_categories WHERE id = $cat_id")->fetch_assoc();
            if ($cat) {
                $db->query("DELETE FROM inventory_categories WHERE id = $cat_id");
                $_SESSION['flash_message'] = "Category '<strong>" . htmlspecialchars($cat['category_name']) . "</strong>' deleted.";
                $_SESSION['flash_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/inventory/categories.php');
        exit;
    } elseif ($action === 'toggle_active') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $stmt = $db->prepare("UPDATE inventory_categories SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_active, $cat_id);
        $stmt->execute();
        header('Location: ' . BASE_URL . '/inventory/categories.php');
        exit;
    }
}

// Get categories
$categories = $db->query("SELECT * FROM inventory_categories ORDER BY sort_order ASC, category_name ASC");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    <i class="fa-solid fa-tags"></i> Item Categories
                </h1>
                <p class="text-gray-500 text-sm">Manage inventory categories</p>
            </div>
        </div>
        <div>
            <button onclick="openCategoryModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-plus"></i> Add Category
            </button>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Categories</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $categories->num_rows; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Active Categories</p>
        <p class="text-2xl font-bold text-green-600"><?php 
            $active_count = $db->query("SELECT COUNT(*) as c FROM inventory_categories WHERE is_active = 1")->fetch_assoc()['c'];
            echo $active_count; 
        ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Items in Categories</p>
        <p class="text-2xl font-bold text-purple-600"><?php 
            // FIXED: Use correct column name 'id' instead of 'item_id'
            $items_with_cat = $db->query("SELECT COUNT(*) as c FROM inventory_items WHERE category IS NOT NULL AND category != ''")->fetch_assoc()['c'];
            echo $items_with_cat; 
        ?></p>
    </div>
</div>

<!-- Categories Table -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Category Key</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Category Name</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Icon</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Color</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $categories->data_seek(0); 
                // Color mapping for badge display
                $color_map = [
                    'blue' => ['bg' => '#dbeafe', 'text' => '#1e40af'],
                    'red' => ['bg' => '#fecaca', 'text' => '#991b1b'],
                    'green' => ['bg' => '#dcfce7', 'text' => '#166534'],
                    'yellow' => ['bg' => '#fef3c7', 'text' => '#92400e'],
                    'purple' => ['bg' => '#ecd8ff', 'text' => '#6b21a8'],
                    'gray' => ['bg' => '#e5e7eb', 'text' => '#4b5563'],
                    'orange' => ['bg' => '#fed7aa', 'text' => '#9a3412'],
                    'pink' => ['bg' => '#fce7f3', 'text' => '#9d174d'],
                    'teal' => ['bg' => '#ccfbf2', 'text' => '#0d9488'],
                    'indigo' => ['bg' => '#d1c4ff', 'text' => '#4338ca']
                ];
                while ($cat = $categories->fetch_assoc()): 
                    $color_data = $color_map[$cat['color']] ?? ['bg' => '#e5e7eb', 'text' => '#4b5563'];
                ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="py-3 text-sm font-mono"><?php echo htmlspecialchars($cat['category_key']); ?></td>
                    <td class="py-3 font-medium"><?php echo htmlspecialchars($cat['category_name']); ?></td>
                    <td class="py-3">
                        <i class="fa-solid fa-<?php echo htmlspecialchars($cat['icon'] ?? 'box'); ?>"></i>
                    </td>
                    <td class="py-3">
                        <span class="px-2 py-1 rounded text-xs" 
                              style="background-color: <?php echo $color_data['bg']; ?>; color: <?php echo $color_data['text']; ?>;">
                            ● <?php echo ucfirst(htmlspecialchars($cat['color'] ?? 'gray')); ?>
                        </span>
                    </td>
                    <td class="py-3">
                        <?php if ($cat['is_active']): ?>
                            <span class="text-green-600">✅ Active</span>
                        <?php else: ?>
                            <span class="text-gray-500">❌ Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 text-right">
                        <button onclick="openEditCategoryModal(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['category_key'] ?? ''); ?>', '<?php echo addslashes($cat['category_name'] ?? ''); ?>', '<?php echo $cat['icon']; ?>', '<?php echo $cat['color']; ?>', <?php echo $cat['is_active']; ?>, `<?php echo addslashes($cat['description'] ?? ''); ?>`)" 
                                class="text-blue-600 hover:text-blue-800 text-xs mr-1">
                            <i class="fa-solid fa-pencil"></i>
                        </button>
                        <form method="POST" action="" class="inline" onsubmit="return confirm('Delete this category? This action cannot be undone.')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="delete_category">
                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 text-xs">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>


<!-- Category Modal -->
<div id="category-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="modal-title" class="text-lg font-semibold text-gray-800">Add Category</h3>
            <button onclick="closeCategoryModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-x"></i>
            </button>
        </div>
        <form method="POST" id="category-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" id="modal-action" value="add_category">
            <input type="hidden" name="category_id" id="modal-category-id" value="">
            
            <div class="p-4 space-y-4">
                <div class="form-group">
                    <label class="form-label">Category Key *</label>
                    <input type="text" name="category_key" id="modal-category-key" class="form-control" required>
                    <p class="text-xs text-gray-500 mt-1">Unique identifier (e.g., "raw_materials", "finished_goods")</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Category Name *</label>
                    <input type="text" name="category_name" id="modal-category-name" class="form-control" required>
                    <p class="text-xs text-gray-500 mt-1">Display name (e.g., "Raw Materials", "Finished Goods")</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Icon</label>
                    <input type="text" name="icon" id="modal-icon" class="form-control" placeholder="e.g., box, tools, box-open">
                    <p class="text-xs text-gray-500 mt-1">Font Awesome icon name (without "fa-")</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Color Theme</label>
                    <select name="color" id="modal-color" class="form-control">
                        <option value="blue">🔵 Blue</option>
                        <option value="green">🟢 Green</option>
                        <option value="yellow">🟡 Yellow</option>
                        <option value="orange">🟠 Orange</option>
                        <option value="red">🔴 Red</option>
                        <option value="purple">🟣 Purple</option>
                        <option value="pink">🩷 Pink</option>
                        <option value="gray">⚪ Gray</option>
                        <option value="teal">🩵 Teal</option>
                        <option value="indigo">💜 Indigo</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="modal-description" rows="3" class="form-control"></textarea>
                </div>
                <div class="form-group flex items-center">
                    <input type="checkbox" name="is_active" id="modal-is-active" checked>
                    <label for="modal-is-active" class="ml-2 text-sm text-gray-700">Active</label>
                </div>
            </div>
            
            <div class="p-4 border-t border-gray-200 flex gap-3">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-save"></i> Save
                </button>
                <button type="button" onclick="closeCategoryModal()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openCategoryModal() {
    document.getElementById('modal-title').textContent = 'Add Category';
    document.getElementById('modal-action').value = 'add_category';
    document.getElementById('modal-category-id').value = '';
    document.getElementById('category-form').reset();
    document.getElementById('modal-is-active').checked = true;
    document.getElementById('modal-icon').value = 'box';
    document.getElementById('category-modal').classList.remove('hidden');
}

function closeCategoryModal() {
    document.getElementById('category-modal').classList.add('hidden');
}

function openEditCategoryModal(id, key, name, icon, color, isActive, desc) {
    document.getElementById('modal-title').textContent = 'Edit Category';
    document.getElementById('modal-action').value = 'edit_category';
    document.getElementById('modal-category-id').value = id;
    document.getElementById('modal-category-key').value = key;
    document.getElementById('modal-category-name').value = name;
    document.getElementById('modal-icon').value = icon || 'box';
    document.getElementById('modal-color').value = color || 'blue';
    document.getElementById('modal-description').value = desc || '';
    document.getElementById('modal-is-active').checked = isActive == 1;
    document.getElementById('category-modal').classList.remove('hidden');
}
</script>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.95rem; }
.form-control:focus { outline: none; border-color: #3b82f6; }
.stat-card { background: #f8fafc; border-radius: 8px; padding: 12px 16px; border: 1px solid #e2e8f0; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Item Categories', 'Manage inventory categories', $content);
?>