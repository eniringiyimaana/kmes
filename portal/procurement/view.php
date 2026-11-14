<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('procurement.view');

$db = Database::getInstance();
$request_id = (int)($_GET['id'] ?? 0);

if (!$request_id) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get request details
$sql = "SELECT pr.*, 
               CONCAT(u.first_name, ' ', u.last_name) as requested_by_name,
               CONCAT(a.first_name, ' ', a.last_name) as approved_by_name,
               s.name as supplier_name, s.phone as supplier_phone, s.email as supplier_email
        FROM procurement_requests pr
        LEFT JOIN users u ON pr.requested_by = u.id
        LEFT JOIN users a ON pr.approved_by = a.id
        LEFT JOIN suppliers s ON pr.supplier_id = s.id
        WHERE pr.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$request = $stmt->get_result()->fetch_assoc();

if (!$request) {
    header('Location: ' . BASE_URL . '/procurement/index.php');
    exit;
}

// Get items
$items = $db->query("SELECT * FROM procurement_items WHERE request_id = $request_id");

// Get status flow
$status_flow = ['draft', 'submitted', 'reviewed', 'approved', 'ordered', 'delivered', 'paid', 'rejected'];
$current_index = array_search($request['status'], $status_flow);

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$tab = $_GET['tab'] ?? 'details';

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/procurement/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Procurement
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Request Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($request['request_ref']); ?></span>
                <?php echo getStatusBadge($request['status']); ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($request['title']); ?></h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($request['description'] ?? ''); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-solid fa-user"></i> Requested by: <?php echo htmlspecialchars($request['requested_by_name'] ?? 'N/A'); ?></span>
                <span><i class="fa-regular fa-calendar"></i> Requested: <?php echo formatDate($request['requested_at'], 'M j, Y g:i A'); ?></span>
                <span><i class="fa-solid fa-coins"></i> Cost: UGX <?php echo number_format($request['estimated_cost']); ?></span>
                <?php if ($request['delivery_date']): ?>
                <span><i class="fa-regular fa-calendar-check"></i> Delivery: <?php echo formatDate($request['delivery_date']); ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('procurement.edit') && in_array($request['status'], ['draft', 'submitted'])): ?>
            <a href="<?php echo BASE_URL; ?>/procurement/edit.php?id=<?php echo $request['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('procurement.approve') && in_array($request['status'], ['submitted', 'reviewed'])): ?>
            <a href="<?php echo BASE_URL; ?>/procurement/approve.php?id=<?php echo $request['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-check-circle"></i> Review
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('procurement.edit') && in_array($request['status'], ['draft', 'submitted'])): ?>
            <a href="<?php echo BASE_URL; ?>/procurement/items.php?request_id=<?php echo $request['id']; ?>" class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-list"></i> Items
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $request['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
        <a href="?id=<?php echo $request['id']; ?>&tab=items" class="tab-btn <?php echo $tab === 'items' ? 'active' : ''; ?>">
            <i class="fa-solid fa-list"></i> Items (<?php echo $items->num_rows; ?>)
        </a>
        <a href="?id=<?php echo $request['id']; ?>&tab=workflow" class="tab-btn <?php echo $tab === 'workflow' ? 'active' : ''; ?>">
            <i class="fa-solid fa-route"></i> Workflow
        </a>
    </div>
    
    <div class="p-6">
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Request Information</h3>
                <div class="info-row"><span class="info-label">Reference</span><span class="info-value font-mono"><?php echo htmlspecialchars($request['request_ref']); ?></span></div>
                <div class="info-row"><span class="info-label">Title</span><span class="info-value"><?php echo htmlspecialchars($request['title']); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($request['status']); ?></span></div>
                <div class="info-row"><span class="info-label">Estimated Cost</span><span class="info-value font-bold">UGX <?php echo number_format($request['estimated_cost']); ?></span></div>
                <?php if ($request['actual_cost'] > 0): ?>
                <div class="info-row"><span class="info-label">Actual Cost</span><span class="info-value text-red-600">UGX <?php echo number_format($request['actual_cost']); ?></span></div>
                <?php endif; ?>
                <div class="info-row"><span class="info-label">Requested</span><span class="info-value"><?php echo formatDate($request['requested_at'], 'M j, Y g:i A'); ?></span></div>
                <?php if ($request['approved_at']): ?>
                <div class="info-row"><span class="info-label">Approved</span><span class="info-value"><?php echo formatDate($request['approved_at'], 'M j, Y g:i A'); ?></span></div>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Supplier Information</h3>
                <?php if ($request['supplier_id']): ?>
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="info-row"><span class="info-label">Supplier</span><span class="info-value font-medium"><?php echo htmlspecialchars($request['supplier_name']); ?></span></div>
                    <?php if ($request['supplier_phone']): ?>
                    <div class="info-row"><span class="info-label">Phone</span><span class="info-value"><?php echo htmlspecialchars($request['supplier_phone']); ?></span></div>
                    <?php endif; ?>
                    <?php if ($request['supplier_email']): ?>
                    <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?php echo htmlspecialchars($request['supplier_email']); ?></span></div>
                    <?php endif; ?>
                    <div class="mt-2">
                        <a href="<?php echo BASE_URL; ?>/suppliers/view.php?id=<?php echo $request['supplier_id']; ?>" class="text-blue-600 hover:underline text-sm">
                            <i class="fa-regular fa-eye"></i> View Supplier Profile
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <p class="text-gray-500">No supplier assigned yet.</p>
                <?php endif; ?>
                
                <?php if ($request['delivery_date']): ?>
                <div class="mt-4">
                    <h3 class="font-semibold text-gray-700 mb-1">Delivery Date</h3>
                    <p class="text-gray-600"><?php echo formatDate($request['delivery_date']); ?></p>
                </div>
                <?php endif; ?>
                
                <?php if ($request['notes']): ?>
                <div class="mt-4">
                    <h3 class="font-semibold text-gray-700 mb-1">Notes</h3>
                    <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($request['notes'])); ?></p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Items Tab -->
        <?php if ($tab === 'items'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Procurement Items</h3>
                <?php if ($auth->hasPermission('procurement.edit') && in_array($request['status'], ['draft', 'submitted'])): ?>
                <a href="<?php echo BASE_URL; ?>/procurement/items.php?request_id=<?php echo $request['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> Manage Items
                </a>
                <?php endif; ?>
            </div>
            
            <?php if ($items->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No items added yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Item</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Description</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Qty</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Unit</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Unit Price</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Total</th>
                            <?php if ($request['status'] !== 'draft'): ?>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Delivered</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($item['description'] ?? '-'); ?></td>
                            <td class="px-4 py-2 text-sm text-right"><?php echo number_format($item['quantity'], 2); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo ucfirst(htmlspecialchars($item['unit'])); ?></td>
                            <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($item['unit_price']); ?></td>
                            <td class="px-4 py-2 text-sm text-right font-medium">UGX <?php echo number_format($item['total_price']); ?></td>
                            <?php if ($request['status'] !== 'draft'): ?>
                            <td class="px-4 py-2 text-sm text-right"><?php echo number_format($item['delivered_quantity'] ?? 0, 2); ?></td>
                            <?php endif; ?>
                        </tr>
                        <?php endwhile; ?>
                        <tr class="bg-gray-50 font-bold">
                            <td colspan="5" class="px-4 py-2 text-right">Total:</td>
                            <td class="px-4 py-2 text-right text-blue-600">UGX <?php echo number_format($request['estimated_cost']); ?></td>
                            <?php if ($request['status'] !== 'draft'): ?>
                            <td></td>
                            <?php endif; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Workflow Tab -->
        <?php if ($tab === 'workflow'): ?>
        <div>
            <h3 class="font-semibold text-gray-700 mb-4">Procurement Workflow</h3>
            <div class="max-w-3xl">
                <?php
                $steps = [
                    ['key' => 'draft', 'label' => 'Draft', 'icon' => '📝'],
                    ['key' => 'submitted', 'label' => 'Submitted', 'icon' => '📤'],
                    ['key' => 'reviewed', 'label' => 'Reviewed', 'icon' => '🔍'],
                    ['key' => 'approved', 'label' => 'Approved', 'icon' => '✅'],
                    ['key' => 'ordered', 'label' => 'Ordered', 'icon' => '📦'],
                    ['key' => 'delivered', 'label' => 'Delivered', 'icon' => '🚚'],
                    ['key' => 'paid', 'label' => 'Paid', 'icon' => '💰']
                ];
                
                $current_status = $request['status'];
                $status_order = ['draft', 'submitted', 'reviewed', 'approved', 'ordered', 'delivered', 'paid'];
                $current_index = array_search($current_status, $status_order);
                
                foreach ($steps as $index => $step):
                    $step_index = array_search($step['key'], $status_order);
                    $is_completed = $step_index <= $current_index;
                    $is_active = $step['key'] === $current_status;
                    $class = $is_completed ? 'completed' : 'pending';
                    if ($is_active) $class = 'active';
                    
                    // Skip if status is rejected
                    if ($current_status === 'rejected' && !$is_completed) continue;
                ?>
                <div class="workflow-step <?php echo $class; ?>">
                    <div class="step-icon"><?php echo $step['icon']; ?></div>
                    <div class="flex-1">
                        <p class="font-medium"><?php echo $step['label']; ?></p>
                        <?php if ($is_completed && $step['key'] !== $current_status): ?>
                        <p class="text-xs opacity-75">Completed</p>
                        <?php endif; ?>
                        <?php if ($is_active): ?>
                        <p class="text-xs opacity-75">Current Status</p>
                        <?php endif; ?>
                    </div>
                    <?php if ($is_completed): ?>
                    <span class="text-green-600"><i class="fa-solid fa-check"></i></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                
                <?php if ($current_status === 'rejected'): ?>
                <div class="workflow-step active" style="background: #fef2f2; color: #991b1b; border: 1px solid #ef4444;">
                    <div class="step-icon" style="background: #ef4444; color: white;">❌</div>
                    <div class="flex-1">
                        <p class="font-medium">Rejected</p>
                        <p class="text-xs opacity-75">This request has been rejected</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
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
.workflow-step { display: flex; align-items: center; gap: 12px; padding: 10px; border-radius: 8px; margin-bottom: 4px; }
.workflow-step.completed { background: #f0fdf4; color: #166534; }
.workflow-step.active { background: #fef3c7; color: #92400e; border: 1px solid #f59e0b; }
.workflow-step.pending { background: #f3f4f6; color: #6b7280; }
.workflow-step .step-icon { width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
.workflow-step.completed .step-icon { background: #34d399; color: white; }
.workflow-step.active .step-icon { background: #f59e0b; color: white; }
.workflow-step.pending .step-icon { background: #d1d5db; color: white; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Procurement Request Details', 'View procurement request details', $content);
?>