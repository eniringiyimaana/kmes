<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('suppliers.view');

$db = Database::getInstance();
$supplier_id = (int)($_GET['id'] ?? 0);

if (!$supplier_id) {
    header('Location: ' . BASE_URL . '/suppliers/index.php');
    exit;
}

// Get supplier details (tolerates missing created_by column)
$has_created_by = false;
$colCheck = $db->query("SHOW COLUMNS FROM suppliers LIKE 'created_by'");
if ($colCheck && $colCheck->num_rows > 0) {
    $has_created_by = true;
}
if ($has_created_by) {
    $sql = "SELECT s.*, 
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM suppliers s
        LEFT JOIN users u ON s.created_by = u.id
        WHERE s.id = ?";
} else {
    $sql = "SELECT s.*,
               NULL as created_by_name
        FROM suppliers s
        WHERE s.id = ?";
}
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $supplier_id);
$stmt->execute();
$supplier = $stmt->get_result()->fetch_assoc();

if (!$supplier) {
    header('Location: ' . BASE_URL . '/suppliers/index.php');
    exit;
}

// Get procurement requests from this supplier
$procurement_count = getCount('procurement_requests', "supplier_id = $supplier_id");

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$tab = $_GET['tab'] ?? 'details';

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/suppliers/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Suppliers
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Supplier Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($supplier['supplier_number']); ?></span>
                <?php echo getStatusBadge($supplier['status']); ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($supplier['name']); ?></h1>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <?php if ($supplier['contact_person']): ?>
                <span><i class="fa-solid fa-user"></i> Contact: <?php echo htmlspecialchars($supplier['contact_person']); ?></span>
                <?php endif; ?>
                <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($supplier['phone']); ?></span>
                <?php if ($supplier['email']): ?>
                <span><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($supplier['email']); ?></span>
                <?php endif; ?>
                <?php if ($supplier['address']): ?>
                <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($supplier['address']); ?></span>
                <?php endif; ?>
                <span><i class="fa-solid fa-file-invoice"></i> <?php echo $procurement_count; ?> procurement requests</span>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('suppliers.edit')): ?>
            <a href="<?php echo BASE_URL; ?>/suppliers/edit.php?id=<?php echo $supplier['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/procurement/add.php?supplier_id=<?php echo $supplier['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Create Request
            </a>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $supplier['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $supplier['id']; ?>&tab=procurement" class="tab-btn <?php echo $tab === 'procurement' ? 'active' : ''; ?>">
            <i class="fa-solid fa-cart-shopping"></i> Procurement (<?php echo $procurement_count; ?>)
        </a>
    </div>
    
    <div class="p-6">
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Supplier Information</h3>
                <div class="info-row"><span class="info-label">Supplier Number</span><span class="info-value font-mono"><?php echo htmlspecialchars($supplier['supplier_number']); ?></span></div>
                <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($supplier['name']); ?></span></div>
                <div class="info-row"><span class="info-label">Contact Person</span><span class="info-value"><?php echo htmlspecialchars($supplier['contact_person'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($supplier['phone']); ?></span></div>
                <?php if ($supplier['email']): ?>
                <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($supplier['email']); ?></span></div>
                <?php endif; ?>
                <?php if ($supplier['address']): ?>
                <div class="info-row"><span class="info-label">Address</span><span class="info-value"><?php echo htmlspecialchars($supplier['address']); ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($supplier['status']); ?></span></div>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Registration Details</h3>
                <?php if ($supplier['tax_number']): ?>
                <div class="info-row"><span class="info-label">Tax Number</span><span class="info-value"><?php echo htmlspecialchars($supplier['tax_number']); ?></span></div>
                <?php endif; ?>
                <?php if ($supplier['registration_number']): ?>
                <div class="info-row"><span class="info-label">Registration Number</span><span class="info-value"><?php echo htmlspecialchars($supplier['registration_number']); ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($supplier['created_at'], 'M j, Y g:i A'); ?></span></div>
                <?php if ($supplier['created_by_name']): ?>
                <div class="info-row"><span class="info-label">Created By</span><span class="info-value"><?php echo htmlspecialchars($supplier['created_by_name']); ?></span></div>
                <?php endif; ?>
                <?php if ($supplier['performance_notes']): ?>
                <div class="info-row"><span class="info-label">Performance Notes</span><span class="info-value"><?php echo nl2br(htmlspecialchars($supplier['performance_notes'])); ?></span></div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Procurement Tab -->
        <?php if ($tab === 'procurement'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Procurement Requests</h3>
                <a href="<?php echo BASE_URL; ?>/procurement/add.php?supplier_id=<?php echo $supplier['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> New Request
                </a>
            </div>
            
            <?php
            $procurement_sql = "SELECT pr.*, CONCAT(u.first_name, ' ', u.last_name) as requested_by_name
                                FROM procurement_requests pr
                                LEFT JOIN users u ON pr.requested_by = u.id
                                WHERE pr.supplier_id = ?
                                ORDER BY pr.created_at DESC
                                LIMIT 20";
            $procurement_stmt = $db->prepare($procurement_sql);
            $procurement_stmt->bind_param("i", $supplier_id);
            $procurement_stmt->execute();
            $procurements = $procurement_stmt->get_result();
            ?>
            
            <?php if ($procurements->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No procurement requests from this supplier yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Title</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Requested By</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Cost</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($pr = $procurements->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-sm"><?php echo htmlspecialchars($pr['request_ref']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($pr['title']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($pr['requested_by_name'] ?? 'N/A'); ?></td>
                            <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($pr['estimated_cost']); ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($pr['status']); ?></td>
                            <td class="px-4 py-2">
                                <a href="<?php echo BASE_URL; ?>/procurement/view.php?id=<?php echo $pr['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fa-regular fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Supplier Details', 'View supplier details', $content);
?>