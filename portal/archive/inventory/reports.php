<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('inventory.view');

$db = Database::getInstance();

$report_type = sanitize($_GET['type'] ?? 'stock');
$date_from = sanitize($_GET['date_from'] ?? date('Y-m-01'));
$date_to = sanitize($_GET['date_to'] ?? date('Y-m-d'));

// Build query based on report type
switch ($report_type) {
    case 'stock':
        $sql = "SELECT i.*, e.enterprise_name, c.color as category_color
                FROM inventory_items i
                LEFT JOIN enterprises e ON i.enterprise_id = e.id
                LEFT JOIN (SELECT category_name, color FROM inventory_categories) c ON i.category = c.category_name
                ORDER BY i.item_name";
        $data_result = $db->query($sql);
        break;
    case 'low_stock':
        $sql = "SELECT i.*, e.enterprise_name
                FROM inventory_items i
                LEFT JOIN enterprises e ON i.enterprise_id = e.id
                WHERE i.current_quantity <= i.minimum_quantity AND i.minimum_quantity > 0
                ORDER BY i.current_quantity ASC";
        $data_result = $db->query($sql);
        break;
    case 'transactions':
        $sql = "SELECT it.*, i.item_name, i.item_code, u.username as created_by_name
                FROM inventory_transactions it
                LEFT JOIN inventory_items i ON it.item_id = i.id
                LEFT JOIN users u ON it.created_by = u.id
                WHERE it.transaction_date BETWEEN '$date_from' AND '$date_to'
                ORDER BY it.transaction_date DESC";
        $data_result = $db->query($sql);
        break;
    case 'valuation':
        $sql = "SELECT i.*, e.enterprise_name, 
                (i.current_quantity * i.unit_cost) as total_cost,
                (i.current_quantity * i.selling_price) as total_retail
                FROM inventory_items i
                LEFT JOIN enterprises e ON i.enterprise_id = e.id
                ORDER BY (i.current_quantity * i.unit_cost) DESC";
        $data_result = $db->query($sql);
        break;
    default:
        $report_type = 'stock';
        $sql = "SELECT i.*, e.enterprise_name FROM inventory_items i
                LEFT JOIN enterprises e ON i.enterprise_id = e.id ORDER BY i.item_name";
        $data_result = $db->query($sql);
        break;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

ob_start(); ?>


<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/inventory/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800">
                <i class="fa-solid fa-chart-bar"></i> Inventory Reports
            </h1>
            <p class="text-gray-500 text-sm">Generate and view inventory reports</p>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Report Selector -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4">Select Report</h3>
    <form method="GET" class="flex flex-wrap gap-4 items-end">
        <div class="form-group">
            <label class="form-label">Report Type</label>
            <select name="type" class="form-control" onchange="updateReportParams()">
                <option value="stock" <?php echo $report_type === 'stock' ? 'selected' : ''; ?>>Stock Report</option>
                <option value="low_stock" <?php echo $report_type === 'low_stock' ? 'selected' : ''; ?>>Low Stock Report</option>
                <option value="valuation" <?php echo $report_type === 'valuation' ? 'selected' : ''; ?>>Valuation Report</option>
                <option value="transactions" <?php echo $report_type === 'transactions' ? 'selected' : ''; ?>>Transaction Report</option>
            </select>
        </div>
        <div class="form-group" id="date-params" style="display: <?php echo in_array($report_type, ['transactions']) ? 'block' : 'none'; ?>">
            <label class="form-label">Date From</label>
            <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
        </div>
        <div class="form-group" id="date-params2" style="display: <?php echo in_array($report_type, ['transactions']) ? 'block' : 'none'; ?>">
            <label class="form-label">Date To</label>
            <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-search"></i> Generate
            </button>
            <button type="button" onclick="printReport()" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg">
                <i class="fa-solid fa-print"></i> Print
            </button>
        </div>
    </form>
</div>


<?php
// Report headers
$headers = [];
switch ($report_type) {
    case 'low_stock':
        $headers = ['Item Code', 'Item Name', 'Category', 'System Qty', 'Min Qty', 'Location', 'Unit Cost'];
        break;
    case 'transactions':
        $headers = ['Ref', 'Date', 'Item', 'Type', 'Qty', 'Unit Price', 'Total'];
        break;
    case 'valuation':
        $headers = ['Item Code', 'Item Name', 'Category', 'Qty On Hand', 'Unit Cost', 'Total Cost', 'Retail Value'];
        break;
    default:
        $headers = ['Item Code', 'Item Name', 'Category', 'Current Stock', 'Min Stock', 'Unit Cost', 'Selling Price'];
        break;
}
?>

<div class="bg-white rounded-lg border border-gray-200 p-6" id="report-table">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr>
                    <?php foreach ($headers as $h): ?>
                    <th class="text-left py-2 text-xs font-medium text-gray-500 uppercase"><?php echo $h; ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($data_result->num_rows === 0): ?>
                <tr><td colspan="<?php echo count($headers); ?>" class="py-6 text-center text-gray-500">No data available for this report.</td></tr>
                <?php else: ?>
                <?php while ($row = $data_result->fetch_assoc()): ?>
                <?php 
                $low_stock_flag = ($row['current_quantity'] <= $row['minimum_quantity'] && $row['minimum_quantity'] > 0);
                ?>
                <tr class="border-b border-gray-100 <?php echo $low_stock_flag ? 'bg-red-50' : ''; ?>">
                    <?php if ($report_type === 'low_stock'): ?>
                    <td class="py-2 text-xs font-mono"><?php echo htmlspecialchars($row['item_code']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['item_name']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="py-2 text-right <?php echo $low_stock_flag ? 'text-red-600 font-bold' : ''; ?>"><?php echo number_format($row['current_quantity'], 2); ?></td>
                    <td class="py-2 text-right"><?php echo number_format($row['minimum_quantity'], 2); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['location'] ?? '-'); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['unit_cost'], 2); ?></td>
                    <?php elseif ($report_type === 'transactions'): ?>
                    <td class="py-2 text-xs font-mono"><?php echo htmlspecialchars($row['transaction_ref']); ?></td>
                    <td class="py-2"><?php echo formatDate($row['transaction_date']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['item_name'] ?? 'N/A'); ?> (<?php echo htmlspecialchars($row['item_code'] ?? ''); ?>)</td>
                    <td class="py-2"><?php echo getTypeBadge($row['transaction_type']); ?></td>
                    <td class="py-2 text-right"><?php echo number_format($row['quantity'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['unit_price'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['total_value'], 2); ?></td>
                    <?php elseif ($report_type === 'valuation'): ?>
                    <td class="py-2 text-xs font-mono"><?php echo htmlspecialchars($row['item_code']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['item_name']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="py-2 text-right"><?php echo number_format($row['current_quantity'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['unit_cost'], 2); ?></td>
                    <td class="py-2 text-right font-bold">UGX <?php echo number_format($row['total_cost'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['total_retail'], 2); ?></td>
                    <?php else: ?>
                    <td class="py-2 text-xs font-mono"><?php echo htmlspecialchars($row['item_code']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['item_name']); ?></td>
                    <td class="py-2"><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="py-2 text-right <?php echo $low_stock_flag ? 'text-red-600 font-bold' : ''; ?>"><?php echo number_format($row['current_quantity'], 2); ?></td>
                    <td class="py-2 text-right"><?php echo number_format($row['minimum_quantity'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['unit_cost'], 2); ?></td>
                    <td class="py-2 text-right">UGX <?php echo number_format($row['selling_price'], 2); ?></td>
                    <?php endif; ?>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>




<script>
function updateReportParams() {
    var type = document.querySelector('select[name="type"]').value;
    var dateParams = document.getElementById('date-params');
    var dateParams2 = document.getElementById('date-params2');
    if (type === 'transactions') {
        dateParams.style.display = 'block';
        dateParams2.style.display = 'block';
    } else {
        dateParams.style.display = 'none';
        dateParams2.style.display = 'none';
    }
}

function printReport() {
    var w = window.open('', '', 'width=800,height=600');
    w.document.write('<html><head><title>Inventory Report</title>');
    w.document.write('<style>body{font-family:sans-serif;margin:20px;}table{width:100%;border-collapse:collapse;}th,td{border:1px solid #ddd;padding:8px;text-align:left;}</style>');
    w.document.write('</head><body>');
    w.document.write(document.getElementById('report-table').innerHTML);
    w.document.write('</body></html>');
    w.document.close();
    w.print();
}
</script>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 0.95rem; }
.form-control:focus { outline: none; border-color: #3b82f6; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Inventory Reports', 'Generate inventory reports', $content);
?>
