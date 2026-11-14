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
    
    if ($action === 'add_location') {
        $loc_key = sanitize($_POST['location_key'] ?? '');
        $loc_name = sanitize($_POST['location_name'] ?? '');
        $loc_desc = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        if (empty($loc_key) || empty($loc_name)) {
            $_SESSION['flash_message'] = 'Location key and name are required.';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Check for duplicate key
            $check = $db->prepare("SELECT id FROM inventory_locations WHERE location_key = ?");
            $check->bind_param("s", $loc_key);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $_SESSION['flash_message'] = "Location key '<strong>$loc_key</strong>' already exists.";
                $_SESSION['flash_type'] = 'error';
            } else {
                $stmt = $db->prepare("INSERT INTO inventory_locations (location_key, location_name, description, is_active, sort_order, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssiii", $loc_key, $loc_name, $loc_desc, $is_active, $sort_order, $auth->getUserId());
                if ($stmt->execute()) {
                    $_SESSION['flash_message'] = "Location '<strong>$loc_name</strong>' added successfully.";
                    $_SESSION['flash_type'] = 'success';
                } else {
                    $_SESSION['flash_message'] = 'Database error: ' . $db->getConnection()->error;
                    $_SESSION['flash_type'] = 'error';
                }
            }
        }
        header('Location: ' . BASE_URL . '/inventory/locations.php');
        exit;
    } elseif ($action === 'edit_location') {
        $loc_id = (int)($_POST['location_id'] ?? 0);
        $loc_key = sanitize($_POST['location_key'] ?? '');
        $loc_name = sanitize($_POST['location_name'] ?? '');
        $loc_desc = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $sort_order = (int)($_POST['sort_order'] ?? 0);
        
        if (empty($loc_key) || empty($loc_name)) {
            $_SESSION['flash_message'] = 'Location key and name are required.';
            $_SESSION['flash_type'] = 'error';
        } else {
            // Check for duplicate key (excluding current)
            $check = $db->prepare("SELECT id FROM inventory_locations WHERE location_key = ? AND id != ?");
            $check->bind_param("si", $loc_key, $loc_id);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $_SESSION['flash_message'] = "Location key '<strong>$loc_key</strong>' already exists.";
                $_SESSION['flash_type'] = 'error';
            } else {
                $stmt = $db->prepare("UPDATE inventory_locations SET location_key = ?, location_name = ?, description = ?, is_active = ?, sort_order = ? WHERE id = ?");
                $stmt->bind_param("sssiii", $loc_key, $loc_name, $loc_desc, $is_active, $sort_order, $loc_id);
                $stmt->execute();
                $_SESSION['flash_message'] = "Location updated successfully.";
                $_SESSION['flash_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/inventory/locations.php');
        exit;
    } elseif ($action === 'delete_location') {
        $loc_id = (int)($_POST['location_id'] ?? 0);
        
        // Check if location is in use
        $check = $db->prepare("SELECT COUNT(*) as count FROM inventory_items WHERE location = (SELECT location_name FROM inventory_locations WHERE id = ?)");
        $check->bind_param("i", $loc_id);
        $check->execute();
        $count = $check->get_result()->fetch_assoc()['count'] ?? 0;
        
        if ($count > 0) {
            $_SESSION['flash_message'] = "Cannot delete location. It has $count item(s) associated with it.";
            $_SESSION['flash_type'] = 'warning';
        } else {
            $loc = $db->query("SELECT location_name FROM inventory_locations WHERE id = $loc_id")->fetch_assoc();
            if ($loc) {
                $db->query("DELETE FROM inventory_locations WHERE id = $loc_id");
                $_SESSION['flash_message'] = "Location '<strong>" . htmlspecialchars($loc['location_name']) . "</strong>' deleted.";
                $_SESSION['flash_type'] = 'success';
            }
        }
        header('Location: ' . BASE_URL . '/inventory/locations.php');
        exit;
    } elseif ($action === 'toggle_active') {
        $loc_id = (int)($_POST['location_id'] ?? 0);
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $stmt = $db->prepare("UPDATE inventory_locations SET is_active = ? WHERE id = ?");
        $stmt->bind_param("ii", $is_active, $loc_id);
        $stmt->execute();
        header('Location: ' . BASE_URL . '/inventory/locations.php');
        exit;
    }
}

// Get locations
$locations = $db->query("SELECT * FROM inventory_locations ORDER BY sort_order ASC, location_name ASC");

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
                    <i class="fa-solid fa-warehouse"></i> Storage Locations
                </h1>
                <p class="text-gray-500 text-sm">Manage inventory storage locations</p>
            </div>
        </div>
        <div>
            <button onclick="openLocationModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-plus"></i> Add Location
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
        <p class="text-gray-500 text-sm">Total Locations</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $locations->num_rows; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Active Locations</p>
        <p class="text-2xl font-bold text-green-600"><?php 
            $active_loc = $db->query("SELECT COUNT(*) as c FROM inventory_locations WHERE is_active = 1")->fetch_assoc()['c'];
            echo $active_loc; 
        ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Items in Storage</p>
        <p class="text-2xl font-bold text-purple-600"><?php 
            // FIXED: Use correct column name
            $items_in_storage = $db->query("SELECT COUNT(*) as c FROM inventory_items WHERE location IS NOT NULL AND location != ''")->fetch_assoc()['c'];
            echo $items_in_storage; 
        ?></p>
    </div>
</div>

<!-- Locations Table -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Location Key</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Location Name</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Sort Order</th>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="text-right py-2 text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $locations->data_seek(0); while ($loc = $locations->fetch_assoc()): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="py-3 text-sm font-mono"><?php echo htmlspecialchars($loc['location_key']); ?></td>
                    <td class="py-3 font-medium"><?php echo htmlspecialchars($loc['location_name']); ?></td>
                    <td class="py-3 text-sm text-gray-600"><?php echo htmlspecialchars($loc['description'] ?? '-'); ?></td>
                    <td class="py-3 text-sm text-gray-600"><?php echo $loc['sort_order'] ?? 0; ?></td>
                    <td class="py-3">
                        <?php if ($loc['is_active']): ?>
                            <span class="text-green-600">✅ Active</span>
                        <?php else: ?>
                            <span class="text-gray-500">❌ Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-3 text-right">
                        <button onclick="openEditLocationModal(<?php echo $loc['id']; ?>, '<?php echo addslashes($loc['location_key'] ?? ''); ?>', '<?php echo addslashes($loc['location_name'] ?? ''); ?>', `<?php echo addslashes($loc['description'] ?? ''); ?>`, <?php echo $loc['is_active']; ?>, <?php echo $loc['sort_order'] ?? 0; ?>)" 
                                class="text-blue-600 hover:text-blue-800 text-xs mr-1">
                            <i class="fa-solid fa-pencil"></i>
                        </button>
                        <form method="POST" action="" class="inline" onsubmit="return confirm('Delete this location? This action cannot be undone.')">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                            <input type="hidden" name="action" value="delete_location">
                            <input type="hidden" name="location_id" value="<?php echo $loc['id']; ?>">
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


<!-- Location Modal -->
<div id="location-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-lg mx-4">
        <div class="p-4 border-b border-gray-200 flex items-center justify-between">
            <h3 id="modal-title" class="text-lg font-semibold text-gray-800">Add Location</h3>
            <button onclick="closeLocationModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fa-solid fa-x"></i>
            </button>
        </div>
        <form method="POST" id="location-form">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" id="modal-action" value="add_location">
            <input type="hidden" name="location_id" id="modal-location-id" value="">
            
            <div class="p-4 space-y-4">
                <div class="form-group">
                    <label class="form-label">Location Key *</label>
                    <input type="text" name="location_key" id="modal-location-key" class="form-control" required>
                    <p class="text-xs text-gray-500 mt-1">Unique identifier (e.g., "warehouse", "store_room")</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Location Name *</label>
                    <input type="text" name="location_name" id="modal-location-name" class="form-control" required>
                    <p class="text-xs text-gray-500 mt-1">Display name (e.g., "Main Warehouse", "Store Room")</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="modal-description" rows="3" class="form-control"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" id="modal-sort-order" class="form-control" value="0">
                        <p class="text-xs text-gray-500 mt-1">Lower numbers appear first</p>
                    </div>
                    <div class="form-group flex items-end">
                        <label class="flex items-center gap-2">
                            <input type="checkbox" name="is_active" id="modal-is-active" checked>
                            <span class="text-sm text-gray-700">Active</span>
                        </label>
                    </div>
                </div>
            </div>
            
            <div class="p-4 border-t border-gray-200 flex gap-3">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-save"></i> Save
                </button>
                <button type="button" onclick="closeLocationModal()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg font-medium">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openLocationModal() {
    document.getElementById('modal-title').textContent = 'Add Location';
    document.getElementById('modal-action').value = 'add_location';
    document.getElementById('modal-location-id').value = '';
    document.getElementById('location-form').reset();
    document.getElementById('modal-is-active').checked = true;
    document.getElementById('modal-sort-order').value = 0;
    document.getElementById('location-modal').classList.remove('hidden');
}

function closeLocationModal() {
    document.getElementById('location-modal').classList.add('hidden');
}

function openEditLocationModal(id, key, name, desc, isActive, sortOrder) {
    document.getElementById('modal-title').textContent = 'Edit Location';
    document.getElementById('modal-action').value = 'edit_location';
    document.getElementById('modal-location-id').value = id;
    document.getElementById('modal-location-key').value = key;
    document.getElementById('modal-location-name').value = name;
    document.getElementById('modal-description').value = desc || '';
    document.getElementById('modal-sort-order').value = sortOrder || 0;
    document.getElementById('modal-is-active').checked = isActive == 1;
    document.getElementById('location-modal').classList.remove('hidden');
}
</script>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.95rem; }
.form-control:focus { outline: none; border-color: #3b82f6; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
.stat-card { background: #f8fafc; border-radius: 8px; padding: 12px 16px; border: 1px solid #e2e8f0; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Storage Locations', 'Manage inventory storage locations', $content);
?>