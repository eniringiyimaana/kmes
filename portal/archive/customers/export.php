<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('reports.export');

$db = Database::getInstance();

$format = sanitize($_GET['format'] ?? 'csv');
$status = sanitize($_GET['status'] ?? '');

// Build query
$where = $status ? "WHERE status = '$status'" : '';
$sql = "SELECT customer_number, name, phone, email, location, village, parish, sub_county, district, 
               customer_type, status, created_at
        FROM customers
        $where
        ORDER BY name ASC";

$result = $db->query($sql);

if ($format === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="customers_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel compatibility
    fputs($output, "\xEF\xBB\xBF");
    
    // Headers
    fputcsv($output, [
        'Customer Number', 'Name', 'Phone', 'Email', 'Location',
        'Village', 'Parish', 'Sub-county', 'District',
        'Type', 'Status', 'Created At'
    ]);
    
    // Data
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['customer_number'],
            $row['name'],
            $row['phone'],
            $row['email'],
            $row['location'],
            $row['village'],
            $row['parish'],
            $row['sub_county'],
            $row['district'],
            ucfirst(str_replace('_', ' ', $row['customer_type'])),
            ucfirst($row['status']),
            $row['created_at']
        ]);
    }
    
    fclose($output);
    exit;
}

// PDF export (simple HTML-based)
if ($format === 'pdf') {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="customers_' . date('Y-m-d') . '.pdf"');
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
        <h1><?php echo APP_NAME; ?> - Customer List</h1>
        <p>Generated: <?php echo date('Y-m-d H:i:s'); ?></p>
        <p>Total Customers: <?php echo $result->num_rows; ?></p>
        
        <table>
            <tr>
                <th>#</th>
                <th>Customer Number</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Location</th>
                <th>Type</th>
                <th>Status</th>
            </tr>
            <?php $rank = 1; while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $rank++; ?></td>
                <td><?php echo htmlspecialchars($row['customer_number']); ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['location'] ?: $row['village'] ?: '-'); ?></td>
                <td><?php echo ucfirst(str_replace('_', ' ', $row['customer_type'])); ?></td>
                <td><?php echo ucfirst($row['status']); ?></td>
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
}

// Default: redirect back
header('Location: ' . BASE_URL . '/customers/index.php');
exit;
?>