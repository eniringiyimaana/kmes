<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('assets.edit');

$db = Database::getInstance();
$asset_id = (int)($_GET['asset_id'] ?? 0);
$error = '';

if (!$asset_id) {
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

// Get asset info
$asset = $db->query("SELECT id, asset_name, asset_number FROM assets WHERE id = $asset_id")->fetch_assoc();

if (!$asset) {
    header('Location: ' . BASE_URL . '/assets/index.php');
    exit;
}

// Get maintenance records
$maintenance = $db->query("SELECT * FROM asset_maintenance WHERE asset_id = $asset_id ORDER BY maintenance_date DESC");

$maintenance_types = ['routine', 'repair', 'replacement', 'inspection'];
$maintenance_statuses = ['scheduled', 'in_progress', 'completed', 'cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'add') {
        $maintenance_date = sanitize($_POST['maintenance_date'] ?? date('Y-m-d'));
        $maintenance_type = sanitize($_POST['maintenance_type'] ?? 'routine');
        $description = sanitize($_POST['description'] ?? '');
        $cost = (float)($_POST['cost'] ?? 0);
        $performed_by = sanitize($_POST['performed_by'] ?? '');
        $next_maintenance_date = sanitize($_POST['next_maintenance_date'] ?? '');
        $status = sanitize($_POST['status'] ?? 'scheduled');
        $notes = sanitize($_POST['notes'] ?? '');
        
        $errors = [];
        if (empty($maintenance_date)) $errors[] = 'Maintenance date is required';
        if (empty($description)) $errors[] = 'Description is required';
        
        if (empty($errors)) {
            $stmt = $db->prepare("INSERT INTO asset_maintenance (
                asset_id, maintenance_date, maintenance_type, description,
                cost, performed_by, next_maintenance_date, status, notes, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->bind_param(
                "isssdsdssi",
                $asset_id, $maintenance_date, $maintenance_type, $description,
                $cost, $performed_by, $next_maintenance_date, $status, $notes,
                $auth->getUserId()
            );
            
            if ($stmt->execute()) {
                // Update asset status if needed
                if ($status === 'in_progress') {
                    $update_asset = $db->prepare("UPDATE assets SET status = 'maintenance' WHERE id = ?");
                    $update_asset->bind_param("i", $asset_id);
                    $update_asset->execute();
                }
                
                $_SESSION['flash_message'] = "Maintenance record added successfully!";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . BASE_URL . '/assets/maintenance.php?asset_id=' . $asset_id);
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        } else {
            $error = implode('<br>', $errors);
        }
    } elseif ($action === 'delete') {
        $record_id = (int)($_POST['record_id'] ?? 0);
        if ($record_id) {
            $stmt = $db->prepare("DELETE FROM asset_maintenance WHERE id = ? AND asset_id = ?");
            $stmt->bind_param("ii", $record_id, $asset_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Maintenance record deleted.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/assets/maintenance.php?asset_id=' . $asset_id);
            exit;
        }
    } elseif ($action === 'update_status') {
        $record_id = (int)($_POST['record_id'] ?? 0);
        $status = sanitize($_POST['status'] ?? '');
        
        if ($record_id && $status) {
            $stmt = $db->prepare("UPDATE asset_maintenance SET status = ? WHERE id = ? AND asset_id = ?");
            $stmt->bind_param("sii", $status, $record_id, $asset_id);
            $stmt->execute();
            
            // Check if all maintenance is completed
            if ($status === 'completed') {
                $check = $db->query("SELECT COUNT(*) as count FROM asset_maintenance WHERE asset_id = $asset_id AND status IN ('scheduled', 'in_progress')");
                if ($check->fetch_assoc()['count'] == 0) {
                    $update_asset = $db->prepare("UPDATE assets SET status = 'active' WHERE id = ?");
                    $update_asset->bind_param("i", $asset_id);
                    $update_asset->execute();
                }
            }
            
            $_SESSION['flash_message'] = "Maintenance status updated.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/assets/maintenance.php?asset_id=' . $asset_id);
            exit;
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/assets/view.php?id=<?php echo $asset_id; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Asset
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-wrench"></i> Maintenance Records</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($asset['asset_number']); ?> - <?php echo htmlspecialchars($asset['asset_name']); ?></p>
        </div>
        <button onclick="showAddForm()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Add Record
        </button>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<!-- Add Form -->
<div id="addForm" class="bg-white rounded-lg border border-gray-200 p-6 mb-6" style="display: none;">
    <h2 class="text-lg font-semibold text-gray-800 mb-4">Add Maintenance Record</h2>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="add">
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Maintenance Date *</label>
                <input type="date" name="maintenance_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Type</label>
                <select name="maintenance_type" class="form-control">
                    <?php foreach ($maintenance_types as $type): ?>
                    <option value="<?php echo $type; ?>"><?php echo ucfirst($type); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Description *</label>
            <textarea name="description" rows="2" class="form-control" required></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Cost (UGX)</label>
                <input type="number" name="cost" class="form-control" step="0.01" min="0" value="0">
            </div>
            <div class="form-group">
                <label class="form-label">Performed By</label>
                <input type="text" name="performed_by" class="form-control">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Next Maintenance Date</label>
                <input type="date" name="next_maintenance_date" class="form-control">
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-control">
                    <?php foreach ($maintenance_statuses as $s): ?>
                    <option value="<?php echo $s; ?>"><?php echo ucfirst($s); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Notes</label>
            <textarea name="notes" rows="2" class="form-control"></textarea>
        </div>
        
        <div class="flex gap-3 mt-4 pt-4 border-t">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                <i class="fa-solid fa-save"></i> Add Record
            </button>
            <button type="button" onclick="hideAddForm()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
                Cancel
            </button>
        </div>
    </form>
</div>

<!-- Records List -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <?php if ($maintenance->num_rows === 0): ?>
    <div class="p-8 text-center text-gray-500">
        <i class="fa-solid fa-wrench text-4xl block mb-2 text-gray-300"></i>
        <p>No maintenance records found.</p>
    </div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Cost</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Next Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($rec = $maintenance->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($rec['maintenance_date']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo ucfirst($rec['maintenance_type']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars(truncateText($rec['description'] ?? '', 50)); ?></td>
                    <td class="px-4 py-3 text-sm text-right">UGX <?php echo number_format($rec['cost']); ?></td>
                    <td class="px-4 py-3"><?php echo getStatusBadge($rec['status']); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo $rec['next_maintenance_date'] ? formatDate($rec['next_maintenance_date']) : '-'; ?></td>
                    <td class="px-4 py-3">
                        <div class="flex gap-2">
                            <button onclick="updateStatus(<?php echo $rec['id']; ?>, '<?php echo $rec['status']; ?>')" class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fa-solid fa-pencil"></i>
                            </button>
                            <form method="POST" onsubmit="return confirm('Delete this record?')">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="record_id" value="<?php echo $rec['id']; ?>">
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
    <?php endif; ?>
</div>

<script>
function showAddForm() {
    document.getElementById('addForm').style.display = 'block';
    document.getElementById('addForm').scrollIntoView({ behavior: 'smooth' });
}

function hideAddForm() {
    document.getElementById('addForm').style.display = 'none';
}

function updateStatus(id, currentStatus) {
    const statuses = ['scheduled', 'in_progress', 'completed', 'cancelled'];
    const newStatus = prompt('Enter new status (scheduled, in_progress, completed, cancelled):', currentStatus);
    if (newStatus && statuses.includes(newStatus)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="record_id" value="${id}">
            <input type="hidden" name="status" value="${newStatus}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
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
renderPage('Maintenance Records', 'Manage asset maintenance records', $content);
?>