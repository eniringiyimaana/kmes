<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.view');

$db = Database::getInstance();
$enterprise_id = (int)($_GET['id'] ?? 0);

if (!$enterprise_id) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get enterprise details
$sql = "SELECT e.*, 
               CONCAT(m.first_name, ' ', m.last_name) as manager_name
        FROM enterprises e
        LEFT JOIN members m ON e.manager_id = m.id
        WHERE e.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $enterprise_id);
$stmt->execute();
$enterprise = $stmt->get_result()->fetch_assoc();

if (!$enterprise) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Decode type data
$type_data = json_decode($enterprise['type_data'] ?? '{}', true);

// Get projects
$projects_sql = "SELECT * FROM enterprise_projects WHERE enterprise_id = ? ORDER BY created_at DESC";
$projects_stmt = $db->prepare($projects_sql);
$projects_stmt->bind_param("i", $enterprise_id);
$projects_stmt->execute();
$projects = $projects_stmt->get_result();

// Get members
$members_sql = "SELECT em.*, CONCAT(m.first_name, ' ', m.last_name) as member_name, m.member_number
                FROM enterprise_members em
                LEFT JOIN members m ON em.member_id = m.id
                WHERE em.enterprise_id = ? AND em.is_active = 1";
$members_stmt = $db->prepare($members_sql);
$members_stmt->bind_param("i", $enterprise_id);
$members_stmt->execute();
$members = $members_stmt->get_result();

// Get transactions
$transactions_sql = "SELECT * FROM enterprise_transactions WHERE enterprise_id = ? ORDER BY transaction_date DESC LIMIT 20";
$transactions_stmt = $db->prepare($transactions_sql);
$transactions_stmt->bind_param("i", $enterprise_id);
$transactions_stmt->execute();
$transactions = $transactions_stmt->get_result();

// Enterprise budgets (budgets.budget_type='enterprise' AND source_id = enterprise id)
$eb_sql = "SELECT b.*,
                  (SELECT COUNT(*) FROM budget_items WHERE budget_id = b.id) AS item_count
           FROM budgets b
           WHERE b.budget_type = 'enterprise' AND b.source_id = ?
           ORDER BY b.created_at DESC";
$eb_stmt = $db->prepare($eb_sql);
$eb_stmt->bind_param("i", $enterprise_id);
$eb_stmt->execute();
$enterprise_budgets = $eb_stmt->get_result();

$eb_totals_sql = "SELECT COALESCE(SUM(total_amount), 0) AS allocated,
                         COALESCE(SUM(actual_spent), 0) AS spent,
                         COUNT(*) AS cnt
                  FROM budgets
                  WHERE budget_type = 'enterprise' AND source_id = ?";
$eb_totals_stmt = $db->prepare($eb_totals_sql);
$eb_totals_stmt->bind_param("i", $enterprise_id);
$eb_totals_stmt->execute();
$eb_totals = $eb_totals_stmt->get_result()->fetch_assoc();

// Finance-ledger transactions linked to this enterprise (e.g. spending recorded on enterprise budgets)
$ledger_sql = "SELECT t.transaction_ref, t.transaction_date, t.amount, t.category, t.description,
                      t.payment_method, t.status, t.source_type,
                      b.title AS budget_title,
                      CONCAT(u.first_name, ' ', u.last_name) AS recorded_by
               FROM financial_transactions t
               LEFT JOIN budgets b ON t.source_type = 'budget' AND t.source_id = b.id
               LEFT JOIN users u ON t.created_by = u.id
               WHERE t.enterprise_id = ?
               ORDER BY t.transaction_date DESC, t.id DESC
               LIMIT 10";
$ledger_stmt = $db->prepare($ledger_sql);
$ledger_stmt->bind_param("i", $enterprise_id);
$ledger_stmt->execute();
$finance_ledger = $ledger_stmt->get_result();

$tab = $_GET['tab'] ?? 'overview';

// Enterprise type icons
$type_icons = [
    'agriculture' => '🌾',
    'poultry' => '🐔',
    'handcrafts' => '✂️',
    'digital' => '💻',
    'construction' => '🏗️',
    'other' => '📦'
];
$type_icon = $type_icons[$enterprise['enterprise_type']] ?? '🏢';

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/enterprises/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Enterprises
    </a>
</div>

<!-- Enterprise Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-2xl"><?php echo $type_icon; ?></span>
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($enterprise['enterprise_number']); ?></span>
                <?php echo getStatusBadge($enterprise['status']); ?>
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded"><?php echo ucfirst($enterprise['enterprise_type']); ?></span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($enterprise['enterprise_name']); ?></h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($enterprise['description'] ?? ''); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <?php if ($enterprise['manager_name']): ?>
                <span><i class="fa-solid fa-user"></i> Manager: <?php echo htmlspecialchars($enterprise['manager_name']); ?></span>
                <?php endif; ?>
                <span><i class="fa-solid fa-coins"></i> Capital: UGX <?php echo number_format($enterprise['current_capital']); ?></span>
                <span><i class="fa-solid fa-users"></i> Members: <?php echo $members->num_rows; ?></span>
                <span><i class="fa-solid fa-folder-open"></i> Projects: <?php echo $projects->num_rows; ?></span>
            </div>
            <?php if (!empty($type_data)): ?>
            <div class="flex flex-wrap gap-2 mt-2">
                <?php foreach ($type_data as $key => $value): ?>
                <?php if (!empty($value)): ?>
                <span class="text-xs bg-gray-100 text-gray-600 px-2 py-1 rounded">
                    <?php echo ucfirst(str_replace('_', ' ', $key)); ?>: <?php echo htmlspecialchars($value); ?>
                </span>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="flex gap-2 flex-wrap">
            <a href="<?php echo BASE_URL; ?>/enterprises/edit.php?id=<?php echo $enterprise['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/project_add.php?enterprise_id=<?php echo $enterprise['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-plus-circle"></i> Add Project
            </a>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Projects</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $projects->num_rows; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Members</p>
        <p class="text-2xl font-bold text-purple-600"><?php echo $members->num_rows; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Capital</p>
        <p class="text-2xl font-bold text-green-600">UGX <?php echo number_format($enterprise['current_capital']); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Revenue</p>
        <p class="text-2xl font-bold text-emerald-600">UGX <?php echo number_format($enterprise['total_revenue']); ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Profit</p>
        <p class="text-2xl font-bold <?php echo $enterprise['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
            UGX <?php echo number_format($enterprise['net_profit']); ?>
        </p>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $enterprise['id']; ?>&tab=overview" class="tab-btn <?php echo $tab === 'overview' ? 'active' : ''; ?>">
            <i class="fa-solid fa-home"></i> Overview
        </a>
        <a href="?id=<?php echo $enterprise['id']; ?>&tab=projects" class="tab-btn <?php echo $tab === 'projects' ? 'active' : ''; ?>">
            <i class="fa-solid fa-folder-open"></i> Projects (<?php echo $projects->num_rows; ?>)
        </a>
        <a href="?id=<?php echo $enterprise['id']; ?>&tab=members" class="tab-btn <?php echo $tab === 'members' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i> Members (<?php echo $members->num_rows; ?>)
        </a>
        <a href="?id=<?php echo $enterprise['id']; ?>&tab=finances" class="tab-btn <?php echo $tab === 'finances' ? 'active' : ''; ?>">
            <i class="fa-solid fa-dollar-sign"></i> Finances
        </a>
    </div>
    
    <div class="p-6">
        <?php if ($tab === 'overview'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Enterprise Information</h3>
                <div class="info-row"><span class="info-label">Number</span><span class="info-value"><?php echo htmlspecialchars($enterprise['enterprise_number']); ?></span></div>
                <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($enterprise['enterprise_name']); ?></span></div>
                <div class="info-row"><span class="info-label">Type</span><span class="info-value"><?php echo ucfirst($enterprise['enterprise_type']); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($enterprise['status']); ?></span></div>
                <div class="info-row"><span class="info-label">Startup Capital</span><span class="info-value">UGX <?php echo number_format($enterprise['startup_capital']); ?></span></div>
                <div class="info-row"><span class="info-label">Current Capital</span><span class="info-value">UGX <?php echo number_format($enterprise['current_capital']); ?></span></div>
                <?php if ($enterprise['manager_name']): ?>
                <div class="info-row"><span class="info-label">Manager</span><span class="info-value"><?php echo htmlspecialchars($enterprise['manager_name']); ?></span></div>
                <?php endif; ?>
                <?php if ($enterprise['notes']): ?>
                <div class="info-row"><span class="info-label">Notes</span><span class="info-value"><?php echo nl2br(htmlspecialchars($enterprise['notes'])); ?></span></div>
                <?php endif; ?>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Type-Specific Details</h3>
                <?php if (!empty($type_data)): ?>
                <div class="bg-gray-50 rounded-lg p-4">
                    <?php foreach ($type_data as $key => $value): ?>
                    <?php if (!empty($value)): ?>
                    <div class="info-row"><span class="info-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?></span><span class="info-value"><?php echo htmlspecialchars($value); ?></span></div>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-gray-500">No type-specific details available.</p>
                <?php endif; ?>
                
                <h3 class="font-semibold text-gray-700 mt-4 mb-3">Financial Summary</h3>
                <div class="bg-gray-50 rounded-lg p-4">
                    <div class="info-row"><span class="info-label">Total Revenue</span><span class="info-value text-green-600">UGX <?php echo number_format($enterprise['total_revenue']); ?></span></div>
                    <div class="info-row"><span class="info-label">Total Expenses</span><span class="info-value text-red-600">UGX <?php echo number_format($enterprise['total_expenses']); ?></span></div>
                    <div class="info-row"><span class="info-label">Net Profit</span><span class="info-value <?php echo $enterprise['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>">
                        UGX <?php echo number_format($enterprise['net_profit']); ?>
                    </span></div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($tab === 'projects'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Enterprise Projects</h3>
                <div class="flex gap-2">
                    <a href="<?php echo BASE_URL; ?>/enterprises/project_add.php?enterprise_id=<?php echo $enterprise['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-sm flex items-center gap-1">
                        <i class="fa-solid fa-plus-circle"></i> Add Project
                    </a>
                    <?php if ($projects->num_rows > 0): ?>
                    <button onclick="confirmDeleteAllProjects(<?php echo $enterprise['id']; ?>)" 
                            class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg text-sm flex items-center gap-1">
                        <i class="fa-solid fa-trash-can"></i> Delete All
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($projects->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No projects yet.</p>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php while ($project = $projects->fetch_assoc()): 
                    $project_data = json_decode($project['project_data'] ?? '{}', true);
                ?>
                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition relative">
                    <div class="flex items-start justify-between">
                        <div>
                            <span class="text-xs bg-<?php echo $project['project_type'] === 'agriculture' ? 'green' : ($project['project_type'] === 'poultry' ? 'yellow' : 'blue'); ?>-100 text-<?php echo $project['project_type'] === 'agriculture' ? 'green' : ($project['project_type'] === 'poultry' ? 'yellow' : 'blue'); ?>-600 px-2 py-0.5 rounded">
                                <?php echo ucfirst($project['project_type']); ?>
                            </span>
                            <?php echo getStatusBadge($project['status']); ?>
                        </div>
                        <button onclick="confirmDeleteProject(<?php echo $project['id']; ?>, <?php echo $enterprise['id']; ?>, '<?php echo htmlspecialchars(addslashes($project['project_name'])); ?>')" 
                                class="bg-red-500 hover:bg-red-700 text-white px-3 py-1 rounded text-sm flex items-center gap-1" 
                                title="Delete Project">
                            <i class="fa-solid fa-trash-can"></i> Delete
                        </button>
                    </div>
                    <h4 class="font-semibold text-gray-800 mt-1"><?php echo htmlspecialchars($project['project_name']); ?></h4>
                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($project['description'] ?? ''); ?></p>
                    <?php if (!empty($project_data)): ?>
                    <div class="flex flex-wrap gap-1 mt-1">
                        <?php foreach ($project_data as $key => $value): ?>
                        <?php if (!empty($value)): ?>
                        <span class="text-xs bg-gray-100 text-gray-600 px-1.5 py-0.5 rounded">
                            <?php echo ucfirst(str_replace('_', ' ', $key)); ?>: <?php echo htmlspecialchars($value); ?>
                        </span>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="flex gap-2 mt-2">
                        <a href="<?php echo BASE_URL; ?>/enterprises/project_view.php?id=<?php echo $project['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm">
                            <i class="fa-regular fa-eye"></i> View
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($tab === 'members'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Enterprise Members</h3>
                <a href="<?php echo BASE_URL; ?>/enterprises/member_add.php?enterprise_id=<?php echo $enterprise['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-sm flex items-center gap-1">
                    <i class="fa-solid fa-user-plus"></i> Add Member
                </a>
            </div>
            
            <?php if ($members->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No members yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Role</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Contribution</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Ownership</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Joined</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($member = $members->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($member['member_name']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($member['role']); ?></td>
                            <td class="px-4 py-2 text-sm text-right">UGX <?php echo number_format($member['contribution']); ?></td>
                            <td class="px-4 py-2 text-sm text-right"><?php echo number_format($member['ownership_percentage'], 1); ?>%</td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($member['join_date']); ?></td>
                            <td class="px-4 py-2">
                                <form method="POST" action="<?php echo BASE_URL; ?>/enterprises/remove_member.php" onsubmit="return confirm('Remove this member from the enterprise?')">
                                    <?php echo CSRF::getTokenField(); ?>
                                    <input type="hidden" name="enterprise_id" value="<?php echo $enterprise['id']; ?>">
                                    <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
                                    <button type="submit" class="bg-red-500 hover:bg-red-700 text-white px-3 py-1 rounded text-sm flex items-center gap-1">
                                        <i class="fa-solid fa-user-minus"></i> Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($tab === 'finances'): ?>
        <div>
            <!-- Enterprise Budgets -->
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Enterprise Budgets (<?php echo (int)($eb_totals['cnt'] ?? 0); ?>)</h3>
                <a href="<?php echo BASE_URL; ?>/finance/budget_add.php?budget_type=enterprise" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> Create Enterprise Budget
                </a>
            </div>

            <div class="grid grid-cols-3 gap-3 mb-4">
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-gray-500">Allocated</p>
                    <p class="text-lg font-bold text-blue-600">UGX <?php echo number_format($eb_totals['allocated'] ?? 0); ?></p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-gray-500">Spent</p>
                    <p class="text-lg font-bold text-red-600">UGX <?php echo number_format($eb_totals['spent'] ?? 0); ?></p>
                </div>
                <div class="bg-gray-50 rounded-lg p-3 text-center">
                    <p class="text-xs text-gray-500">Remaining</p>
                    <p class="text-lg font-bold text-green-600">UGX <?php echo number_format(($eb_totals['allocated'] ?? 0) - ($eb_totals['spent'] ?? 0)); ?></p>
                </div>
            </div>

            <?php if ($enterprise_budgets->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-3 bg-gray-50 rounded-lg text-sm">No budgets are linked to this enterprise yet. Create one above, or edit a budget and set its type to <strong>Enterprise</strong> with this enterprise as its source.</p>
            <?php else: ?>
            <div class="overflow-x-auto mb-6">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Title</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Allocated</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Spent</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php $eb_csrf = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32)); $_SESSION['csrf_token'] = $eb_csrf; ?>
                        <?php while ($eb = $enterprise_budgets->fetch_assoc()):
                            $eb_color = 'gray';
                            if ($eb['status'] === 'active') $eb_color = 'green';
                            elseif ($eb['status'] === 'approved') $eb_color = 'blue';
                            elseif ($eb['status'] === 'closed') $eb_color = 'red';
                        ?>
                        <tr>
                            <td class="px-4 py-2 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($eb['budget_ref']); ?></td>
                            <td class="px-4 py-2 font-medium text-gray-800"><?php echo htmlspecialchars($eb['title']); ?></td>
                            <td class="px-4 py-2">
                                <span class="text-xs bg-<?php echo $eb_color; ?>-100 text-<?php echo $eb_color; ?>-700 px-2 py-0.5 rounded"><?php echo ucfirst($eb['status']); ?></span>
                            </td>
                            <td class="px-4 py-2 text-sm text-right text-blue-600">UGX <?php echo number_format($eb['total_amount']); ?></td>
                            <td class="px-4 py-2 text-sm text-right <?php echo (float)$eb['actual_spent'] > (float)$eb['total_amount'] ? 'text-red-600' : 'text-green-600'; ?>">UGX <?php echo number_format($eb['actual_spent']); ?></td>
                            <td class="px-4 py-2">
                                <div class="flex gap-2">
                                    <a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo $eb['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm" title="View budget">
                                        <i class="fa-regular fa-eye"></i>
                                    </a>
                                    <?php if ($auth->hasPermission('finance.edit') && $eb['status'] !== 'closed'): ?>
                                    <a href="<?php echo BASE_URL; ?>/finance/budget_spend.php?budget_id=<?php echo $eb['id']; ?>&redirect=<?php echo urlencode('/enterprises/view.php?id=' . $enterprise_id . '&tab=finances'); ?>" class="text-emerald-600 hover:text-emerald-800 text-sm" title="Record spending">
                                        <i class="fa-solid fa-money-bill-transfer"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Finance Ledger Spending (from the finance module, e.g. budget spending) -->
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Finance Ledger Spending</h3>
            </div>
            <?php if ($finance_ledger->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-3 bg-gray-50 rounded-lg text-sm mb-6">No finance-ledger transactions for this enterprise yet. Record spending on an enterprise budget (money icon above) to see it here.</p>
            <?php else: ?>
            <div class="overflow-x-auto mb-6">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Description</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Via</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Recorded By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($lg = $finance_ledger->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($lg['transaction_date']); ?></td>
                            <td class="px-4 py-2 font-mono text-xs text-gray-600"><?php echo htmlspecialchars($lg['transaction_ref']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-800"><?php echo htmlspecialchars($lg['description']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600">
                                <?php if ($lg['source_type'] === 'budget'): ?>
                                <span class="text-xs bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded">Budget: <?php echo htmlspecialchars($lg['budget_title'] ?? ''); ?></span>
                                <?php else: ?>
                                <?php echo htmlspecialchars((string)$lg['source_type']); ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2 text-sm text-right text-red-600 font-medium">UGX <?php echo number_format($lg['amount']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-500"><?php echo htmlspecialchars($lg['recorded_by'] ?? '-'); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

            <!-- Enterprise Transactions (own ledger) -->
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Enterprise Transactions</h3>
                <a href="<?php echo BASE_URL; ?>/enterprises/transaction_add.php?enterprise_id=<?php echo $enterprise['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-sm flex items-center gap-1">
                    <i class="fa-solid fa-plus-circle"></i> Add Transaction
                </a>
            </div>
            <?php if ($transactions->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-4">No transactions yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Date</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Reference</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Type</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Category</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Amount</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($txn = $transactions->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($txn['transaction_date']); ?></td>
                            <td class="px-4 py-2 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($txn['transaction_ref']); ?></td>
                            <td class="px-4 py-2">
                                <?php if ($txn['transaction_type'] === 'income'): ?>
                                <span class="text-green-600"><i class="fa-solid fa-arrow-up"></i> Income</span>
                                <?php else: ?>
                                <span class="text-red-600"><i class="fa-solid fa-arrow-down"></i> Expense</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo htmlspecialchars($txn['category']); ?></td>
                            <td class="px-4 py-2 text-sm text-right <?php echo $txn['transaction_type'] === 'income' ? 'text-green-600' : 'text-red-600'; ?>">
                                UGX <?php echo number_format($txn['amount']); ?>
                            </td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($txn['status']); ?></td>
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

<!-- Delete Project Modal -->
<div id="deleteProjectModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete Project</h3>
        <p class="text-gray-600 mb-4">
            Are you sure you want to delete the project "<strong id="deleteProjectName"></strong>"? 
            This action cannot be undone.
        </p>
        <form id="deleteProjectForm" method="POST" action="<?php echo BASE_URL; ?>/enterprises/delete_project.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="project_id" id="deleteProjectId">
            <input type="hidden" name="enterprise_id" id="deleteProjectEnterpriseId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDeleteProjectModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">Delete Project</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete All Projects Modal -->
<div id="deleteAllProjectsModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg p-6 max-w-md w-full mx-4">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete All Projects</h3>
        <p class="text-gray-600 mb-4">
            Are you sure you want to delete all projects for this enterprise? 
            This action cannot be undone.
        </p>
        <form id="deleteAllProjectsForm" method="POST" action="<?php echo BASE_URL; ?>/enterprises/delete_all_projects.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="enterprise_id" id="deleteAllProjectsEnterpriseId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDeleteAllProjectsModal()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition">Delete All Projects</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDeleteProject(projectId, enterpriseId, projectName) {
    document.getElementById('deleteProjectId').value = projectId;
    document.getElementById('deleteProjectEnterpriseId').value = enterpriseId;
    document.getElementById('deleteProjectName').textContent = projectName;
    document.getElementById('deleteProjectModal').classList.remove('hidden');
}

function closeDeleteProjectModal() {
    document.getElementById('deleteProjectModal').classList.add('hidden');
}

function confirmDeleteAllProjects(enterpriseId) {
    document.getElementById('deleteAllProjectsEnterpriseId').value = enterpriseId;
    document.getElementById('deleteAllProjectsModal').classList.remove('hidden');
}

function closeDeleteAllProjectsModal() {
    document.getElementById('deleteAllProjectsModal').classList.add('hidden');
}

// Close modals on outside click
document.getElementById('deleteProjectModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteProjectModal();
});

document.getElementById('deleteAllProjectsModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDeleteAllProjectsModal();
});
</script>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
.stat-card { background: white; border-radius: 12px; padding: 16px; border: 1px solid #e2e8f0; transition: all 0.2s; }
.stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.06); }
</style>

<?php
$content = ob_get_clean();
renderPage('Enterprise Details', 'View enterprise details and activities', $content);
?>