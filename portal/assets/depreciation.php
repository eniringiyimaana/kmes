<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('assets.view');

$db = Database::getInstance();

// ============================================================
// HANDLE POST ACTIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $action = sanitize($_POST['action'] ?? '');
    
    if ($action === 'calculate_depreciation') {
        $asset_id = (int)($_POST['asset_id'] ?? 0);
        $depreciation_type = sanitize($_POST['depreciation_type'] ?? 'straight_line');
        
        if ($asset_id) {
            // Calculate and update depreciation for a single asset
            $result = calculateAssetDepreciation($asset_id, $depreciation_type);
            if ($result['success']) {
                $_SESSION['flash_message'] = "Depreciation calculated successfully for " . htmlspecialchars($result['asset_name']);
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = $result['message'];
                $_SESSION['flash_type'] = 'error';
            }
        }
        header('Location: ' . BASE_URL . '/assets/depreciation.php');
        exit;
    } elseif ($action === 'run_all') {
        // Calculate depreciation for all assets
        $count = 0;
        $errors = 0;
        
        $assets = $db->query("SELECT id, asset_name FROM assets WHERE status != 'disposed'");
        while ($asset = $assets->fetch_assoc()) {
            $result = calculateAssetDepreciation($asset['id']);
            if ($result['success']) {
                $count++;
            } else {
                $errors++;
            }
        }
        
        $_SESSION['flash_message'] = "Depreciation calculated for <strong>$count</strong> assets." . ($errors > 0 ? " <strong>$errors</strong> failed." : "");
        $_SESSION['flash_type'] = $errors > 0 ? 'warning' : 'success';
        header('Location: ' . BASE_URL . '/assets/depreciation.php');
        exit;
    } elseif ($action === 'update_rate') {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $depreciation_rate = (float)($_POST['depreciation_rate'] ?? 0);
        $useful_life = (int)($_POST['useful_life_years'] ?? 5);
        
        if ($category_id) {
            $stmt = $db->prepare("UPDATE asset_categories SET depreciation_rate = ?, useful_life_years = ? WHERE id = ?");
            $stmt->bind_param("dii", $depreciation_rate, $useful_life, $category_id);
            $stmt->execute();
            
            $_SESSION['flash_message'] = "Depreciation rate updated successfully.";
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/assets/depreciation.php');
        exit;
    }
}

// ============================================================
// HELPER FUNCTION
// ============================================================
function calculateAssetDepreciation($asset_id, $depreciation_type = 'straight_line') {
    $db = Database::getInstance();
    
    // Get asset data
    $asset = $db->query("SELECT a.*, ac.depreciation_rate, ac.useful_life_years 
                         FROM assets a
                         LEFT JOIN asset_categories ac ON a.category = ac.category_name
                         WHERE a.id = $asset_id")->fetch_assoc();
    
    if (!$asset) {
        return ['success' => false, 'message' => 'Asset not found.'];
    }
    
    if ($asset['status'] === 'disposed') {
        return ['success' => false, 'message' => 'Cannot calculate depreciation for disposed assets.'];
    }
    
    // Calculate depreciation
    $purchase_cost = $asset['purchase_cost'];
    $purchase_date = $asset['purchase_date'];
    $current_value = $asset['current_value'];
    $depreciation_rate = $asset['depreciation_rate'] ?? 10; // Default 10%
    $useful_life = $asset['useful_life_years'] ?? 5;
    
    // Calculate months since purchase
    $purchase_timestamp = strtotime($purchase_date);
    $now = time();
    $months_diff = (int)(($now - $purchase_timestamp) / (30 * 24 * 60 * 60));
    $years_diff = $months_diff / 12;
    
    $new_value = $current_value;
    $depreciation_amount = 0;
    
    if ($depreciation_type === 'straight_line') {
        // Straight-line depreciation
        $annual_depreciation = $purchase_cost / $useful_life;
        $depreciation_amount = $annual_depreciation * $years_diff;
        $new_value = max(0, $purchase_cost - $depreciation_amount);
    } else {
        // Declining balance (default)
        $depreciation_amount = $current_value * ($depreciation_rate / 100) * $years_diff;
        $new_value = max(0, $current_value - $depreciation_amount);
    }
    
    // Round to 2 decimal places
    $new_value = round($new_value, 2);
    $depreciation_amount = round($depreciation_amount, 2);
    
    // Update asset
    $stmt = $db->prepare("UPDATE assets SET current_value = ? WHERE id = ?");
    $stmt->bind_param("di", $new_value, $asset_id);
    $stmt->execute();
    
    // Log depreciation calculation
    $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                  VALUES (?, 'calculated_depreciation', 'assets', ?, ?, ?)";
    $audit_stmt = $db->prepare($audit_sql);
    $user_id = (new Auth())->getUserId();
    $audit_stmt->bind_param("iiss", $user_id, $asset_id, json_encode(['old_value' => $current_value, 'new_value' => $new_value]), $_SERVER['REMOTE_ADDR']);
    $audit_stmt->execute();
    
    return [
        'success' => true,
        'asset_name' => $asset['asset_name'],
        'old_value' => $current_value,
        'new_value' => $new_value,
        'depreciation' => $depreciation_amount
    ];
}

// ============================================================
// GET DATA FOR DISPLAY
// ============================================================

// Get assets with depreciation info
$assets_sql = "SELECT a.*, 
                      ac.depreciation_rate as category_rate,
                      ac.useful_life_years as category_life,
                      (a.purchase_cost - a.current_value) as total_depreciation,
                      ROUND(((a.purchase_cost - a.current_value) / a.purchase_cost) * 100, 1) as depreciation_percentage
               FROM assets a
               LEFT JOIN asset_categories ac ON a.category = ac.category_name
               WHERE a.status != 'disposed'
               ORDER BY a.asset_name ASC";
$assets = $db->query($assets_sql);

// Get categories for rate management
$categories = $db->query("SELECT * FROM asset_categories WHERE is_active = 1 ORDER BY sort_order ASC, category_name ASC");

// Stats
$total_assets = getCount('assets', "status != 'disposed'");
$total_value = getSum('assets', 'current_value', "status != 'disposed'");
$total_depreciation = getSum('assets', 'purchase_cost - current_value', "status != 'disposed'");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-chart-line"></i> Asset Depreciation</h1>
            <p class="text-gray-500 text-sm">Calculate and manage asset depreciation</p>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('assets.edit')): ?>
            <a href="<?php echo BASE_URL; ?>/assets/reports.php" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-file-pie-chart"></i> Reports
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('assets.edit')): ?>
            <button onclick="runAllDepreciation()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
                <i class="fa-solid fa-play"></i> Run All
            </button>
            <?php endif; ?>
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
        <p class="text-gray-500 text-sm">Active Assets</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo number_format($total_assets); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Current Value</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($total_value); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Total Depreciation</p>
        <p class="text-2xl font-bold text-red-600">UGX <?php echo number_format($total_depreciation); ?></p>
    </div>
</div>

<!-- Category Depreciation Rates -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="font-semibold text-gray-700 mb-4"><i class="fa-solid fa-tags"></i> Depreciation Rates by Category</h3>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Rate (%)</th>
                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Useful Life (Yrs)</th>
                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Assets</th>
                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php while ($cat = $categories->fetch_assoc()): 
                    $asset_count = getCount('assets', "category = '{$cat['category_name']}' AND status != 'disposed'");
                ?>
                <tr>
                    <td class="px-4 py-2 font-medium text-gray-800">
                        <i class="fa-solid <?php echo htmlspecialchars($cat['icon'] ?? 'fa-tag'); ?>"></i>
                        <?php echo htmlspecialchars($cat['category_name']); ?>
                    </td>
                    <td class="px-4 py-2 text-center">
                        <?php if ($auth->hasPermission('settings.manage')): ?>
                        <form method="POST" class="inline-flex items-center gap-2">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="update_rate">
                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                            <input type="number" name="depreciation_rate" class="w-20 px-2 py-1 border border-gray-300 rounded text-center" 
                                   step="0.01" min="0" max="100" value="<?php echo htmlspecialchars($cat['depreciation_rate'] ?? 0); ?>">
                            <span class="text-sm text-gray-500">%</span>
                            <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm" title="Update Rate">
                                <i class="fa-solid fa-save"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <?php echo number_format($cat['depreciation_rate'] ?? 0, 1); ?>%
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2 text-center">
                        <?php if ($auth->hasPermission('settings.manage')): ?>
                        <form method="POST" class="inline-flex items-center gap-2">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="update_rate">
                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                            <input type="hidden" name="depreciation_rate" value="<?php echo htmlspecialchars($cat['depreciation_rate'] ?? 0); ?>">
                            <input type="number" name="useful_life_years" class="w-16 px-2 py-1 border border-gray-300 rounded text-center" 
                                   min="1" max="100" value="<?php echo htmlspecialchars($cat['useful_life_years'] ?? 5); ?>">
                            <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm" title="Update Life">
                                <i class="fa-solid fa-save"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <?php echo $cat['useful_life_years'] ?? 5; ?>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2 text-center">
                        <a href="<?php echo BASE_URL; ?>/assets/index.php?category=<?php echo urlencode($cat['category_name']); ?>" class="text-blue-600 hover:underline">
                            <?php echo $asset_count; ?>
                        </a>
                    </td>
                    <td class="px-4 py-2 text-center">
                        <a href="<?php echo BASE_URL; ?>/assets/categories.php" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fa-solid fa-pencil"></i> Manage
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Assets Depreciation List -->
<div class="bg-white rounded-lg border border-gray-200 p-6">
    <div class="flex justify-between items-center mb-4">
        <h3 class="font-semibold text-gray-700"><i class="fa-solid fa-list"></i> Asset Depreciation Status</h3>
        <?php if ($auth->hasPermission('assets.edit')): ?>
        <form method="POST" class="inline">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="action" value="run_all">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2" onclick="return confirm('This will calculate depreciation for all active assets. Continue?')">
                <i class="fa-solid fa-play"></i> Calculate All
            </button>
        </form>
        <?php endif; ?>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Asset</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Purchase Cost</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Current Value</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Depreciation</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Rate</th>
                    <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if ($assets->num_rows === 0): ?>
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-chart-line text-4xl block mb-2 text-gray-300"></i>
                        No active assets found for depreciation calculation.
                    </td>
                </tr>
                <?php endif; ?>
                <?php while ($asset = $assets->fetch_assoc()): 
                    $depreciation_amount = $asset['total_depreciation'] ?? 0;
                    $depreciation_percentage = $asset['depreciation_percentage'] ?? 0;
                    $status_color = $depreciation_percentage > 70 ? 'text-red-600' : ($depreciation_percentage > 40 ? 'text-yellow-600' : 'text-green-600');
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2">
                        <div>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($asset['asset_name']); ?></p>
                            <p class="text-xs text-gray-500 font-mono"><?php echo htmlspecialchars($asset['asset_number']); ?></p>
                        </div>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($asset['category']); ?></td>
                    <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($asset['purchase_cost']); ?></td>
                    <td class="px-4 py-2 text-sm text-right font-bold text-green-600">UGX <?php echo number_format($asset['current_value']); ?></td>
                    <td class="px-4 py-2 text-sm text-right text-red-600">UGX <?php echo number_format($depreciation_amount); ?></td>
                    <td class="px-4 py-2 text-sm text-right <?php echo $status_color; ?>"><?php echo number_format($depreciation_percentage, 1); ?>%</td>
                    <td class="px-4 py-2 text-center">
                        <?php if ($auth->hasPermission('assets.edit')): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Calculate depreciation for this asset?')">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="calculate_depreciation">
                            <input type="hidden" name="asset_id" value="<?php echo $asset['id']; ?>">
                            <select name="depreciation_type" class="text-xs border border-gray-300 rounded px-1 py-0.5">
                                <option value="straight_line">Straight Line</option>
                                <option value="declining">Declining</option>
                            </select>
                            <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm" title="Calculate Depreciation">
                                <i class="fa-solid fa-calculator"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Info Box -->
<div class="mt-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
    <h4 class="font-medium text-blue-800 mb-2"><i class="fa-solid fa-info-circle"></i> About Depreciation</h4>
    <ul class="text-sm text-blue-700 space-y-1 list-disc list-inside">
        <li><strong>Straight Line:</strong> Equal depreciation amount each year over the asset's useful life.</li>
        <li><strong>Declining Balance:</strong> Depreciation based on a fixed percentage of the current value.</li>
        <li>Depreciation rates and useful life can be configured per category above.</li>
        <li>Depreciation is calculated from the purchase date to the current date.</li>
    </ul>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this asset? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/assets/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="asset_id" id="deleteAssetId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function runAllDepreciation() {
    if (confirm('This will calculate depreciation for all active assets. Continue?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="action" value="run_all">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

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
renderPage('Asset Depreciation', 'Calculate and manage asset depreciation', $content);
?>