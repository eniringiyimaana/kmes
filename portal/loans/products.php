<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Check if table exists
$table_check = $db->query("SHOW TABLES LIKE 'loan_products'");
$table_exists = $table_check && $table_check->num_rows > 0;

$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where = '';
$params = [];
$types = '';

if ($search) {
    $where = "WHERE product_name LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}

// Get products
$sql = "SELECT * FROM loan_products $where ORDER BY product_name ASC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $db->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();

$can_create = $auth->hasPermission('loans.create') || $auth->hasPermission('members.create');

ob_start(); ?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-list"></i> Loan Products</h1>
            <p class="text-gray-500 text-sm">Manage loan products and their terms</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/loans/product_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-plus-circle"></i> Create Product
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Search -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search products..." 
                   value="<?php echo htmlspecialchars($search); ?>"
                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-search"></i> Search
        </button>
        <a href="<?php echo BASE_URL; ?>/loans/products.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">
            <i class="fa-solid fa-undo"></i> Reset
        </a>
    </form>
</div>

<!-- Products Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php if ($products->num_rows === 0): ?>
    <div class="col-span-full bg-white rounded-lg border border-gray-200 p-8 text-center text-gray-500">
        <i class="fa-solid fa-hand-holding-dollar text-4xl block mb-2 text-gray-300"></i>
        No loan products found.
        <?php if ($can_create): ?>
        <div class="mt-4">
            <a href="<?php echo BASE_URL; ?>/loans/product_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg inline-block">
                <i class="fa-solid fa-plus-circle"></i> Create First Product
            </a>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php while ($product = $products->fetch_assoc()): ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 hover:shadow-md transition">
        <div class="flex items-start justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                <?php if ($product['is_active']): ?>
                <span class="text-xs bg-green-100 text-green-600 px-2 py-0.5 rounded">Active</span>
                <?php else: ?>
                <span class="text-xs bg-red-100 text-red-600 px-2 py-0.5 rounded">Inactive</span>
                <?php endif; ?>
            </div>
        </div>
        <p class="text-sm text-gray-600 mt-2"><?php echo htmlspecialchars(truncateText($product['description'] ?? '', 80)); ?></p>
        <div class="grid grid-cols-2 gap-2 mt-3 text-sm">
            <div>
                <span class="text-gray-500">Interest Rate</span>
                <p class="font-semibold"><?php echo $product['interest_rate']; ?>%</p>
            </div>
            <div>
                <span class="text-gray-500">Repayment Period</span>
                <p class="font-semibold"><?php echo $product['repayment_period_months']; ?> months</p>
            </div>
            <div>
                <span class="text-gray-500">Min Amount</span>
                <p class="font-semibold">UGX <?php echo number_format($product['min_amount']); ?></p>
            </div>
            <div>
                <span class="text-gray-500">Max Amount</span>
                <p class="font-semibold">UGX <?php echo number_format($product['max_amount']); ?></p>
            </div>
        </div>
        <div class="flex gap-2 mt-3 pt-3 border-t border-gray-100">
            <a href="<?php echo BASE_URL; ?>/loans/product_edit.php?id=<?php echo $product['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('Loan Products', 'Manage loan products and their terms', $content);
?>