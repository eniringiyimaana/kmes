<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.export');

$db = Database::getInstance();

$format = sanitize($_GET['format'] ?? 'csv');
$report = sanitize($_GET['report'] ?? 'members');
$status = sanitize($_GET['status'] ?? '');

// Build query based on report type
$filename = '';
$headers = [];
$data_query = '';

switch ($report) {
    case 'members':
        $filename = 'members_report_' . date('Y-m-d');
        $headers = ['Member Number', 'Name', 'Phone', 'Email', 'Village', 'District', 'Status', 'Date Joined', 'Category'];
        $where = $status ? "WHERE status = '$status'" : '';
        $data_query = "SELECT m.member_number, CONCAT(m.first_name, ' ', m.last_name) as name, 
                              m.phone, m.email, m.village, m.district, m.status, m.date_joined, 
                              c.category_name
                       FROM members m
                       LEFT JOIN membership_categories c ON m.category_id = c.id
                       $where
                       ORDER BY m.created_at DESC";
        break;
    case 'enterprises':
        $filename = 'enterprises_report_' . date('Y-m-d');
        $headers = ['Enterprise Number', 'Name', 'Type', 'Status', 'Capital', 'Revenue', 'Profit', 'Manager'];
        $data_query = "SELECT e.enterprise_number, e.enterprise_name, e.enterprise_type, e.status,
                              e.current_capital, e.total_revenue, e.net_profit,
                              CONCAT(m.first_name, ' ', m.last_name) as manager_name
                       FROM enterprises e
                       LEFT JOIN members m ON e.manager_id = m.id
                       ORDER BY e.created_at DESC";
        break;
    case 'finance':
        $filename = 'finance_report_' . date('Y-m-d');
        $headers = ['Reference', 'Date', 'Type', 'Category', 'Description', 'Amount', 'Payment Method', 'Status'];
        $data_query = "SELECT transaction_ref, transaction_date, transaction_type, category, 
                              description, amount, payment_method, status
                       FROM financial_transactions
                       ORDER BY created_at DESC
                       LIMIT 1000";
        break;
    case 'loans':
        $filename = 'loans_report_' . date('Y-m-d');
        $headers = ['Loan Number', 'Member', 'Product', 'Amount', 'Outstanding', 'Status', 'Disbursement Date'];
        $data_query = "SELECT l.loan_number, CONCAT(m.first_name, ' ', m.last_name) as member_name,
                              lp.product_name, l.amount_disbursed, l.outstanding_balance,
                              l.status, l.disbursement_date
                       FROM loans l
                       LEFT JOIN members m ON l.member_id = m.id
                       LEFT JOIN loan_applications la ON l.application_id = la.id
                       LEFT JOIN loan_products lp ON la.loan_product_id = lp.id
                       ORDER BY l.created_at DESC
                       LIMIT 1000";
        break;
    case 'savings':
        $filename = 'savings_report_' . date('Y-m-d');
        $headers = ['Account Number', 'Member', 'Balance', 'Status', 'Opened Date'];
        $data_query = "SELECT sa.account_number, CONCAT(m.first_name, ' ', m.last_name) as member_name,
                              sa.current_balance, sa.status, sa.opened_date
                       FROM savings_accounts sa
                       LEFT JOIN members m ON sa.member_id = m.id
                       ORDER BY sa.created_at DESC
                       LIMIT 1000";
        break;
    default:
        $_SESSION['flash_message'] = 'Invalid report type.';
        $_SESSION['flash_type'] = 'error';
        header('Location: ' . BASE_URL . '/reports/index.php');
        exit;
}

$result = $db->query($data_query);

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    fputs($output, "\xEF\xBB\xBF");
    
    fputcsv($output, $headers);
    
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

// HTML output for PDF (simple)
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="' . $filename . '.html"');
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { color: #0d2b3e; border-bottom: 2px solid #0d2b3e; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background: #0d2b3e; color: white; padding: 8px; text-align: left; }
        td { padding: 8px; border-bottom: 1px solid #ddd; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
    </style>
</head>
<body>
    <h1><?php echo APP_NAME; ?> - <?php echo ucfirst($report); ?> Report</h1>
    <p>Generated: <?php echo date('Y-m-d H:i:s'); ?></p>
    <p>Total Records: <?php echo $result->num_rows; ?></p>
    
    <table>
        <tr>
            <?php foreach ($headers as $header): ?>
            <th><?php echo $header; ?></th>
            <?php endforeach; ?>
        </tr>
        <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <?php foreach ($row as $value): ?>
            <td><?php echo htmlspecialchars($value ?? '-'); ?></td>
            <?php endforeach; ?>
        </tr>
        <?php endwhile; ?>
    </table>
    
    <div class="footer">
        <?php echo APP_NAME; ?> v<?php echo APP_VERSION; ?> &copy; <?php echo date('Y'); ?>
    </div>
</body>
</html>
<?php
exit;
?>