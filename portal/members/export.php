<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('reports.export');

$db = Database::getInstance();

// Get export parameters
$format = sanitize($_GET['format'] ?? 'csv');
$status = sanitize($_GET['status'] ?? '');

// Build query
$where = $status ? "WHERE status = '$status'" : '';
$sql = "SELECT member_number, first_name, last_name, phone, email, village, district, 
               status, date_joined, category_name
        FROM members m
        LEFT JOIN membership_categories c ON m.category_id = c.id
        $where
        ORDER BY m.id DESC";

$result = $db->query($sql);

if ($format === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="members_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for Excel compatibility
    fputs($output, "\xEF\xBB\xBF");
    
    // Headers
    fputcsv($output, [
        'Member Number', 'First Name', 'Last Name', 'Phone', 'Email',
        'Village', 'District', 'Status', 'Date Joined', 'Category'
    ]);
    
    // Data
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['member_number'],
            $row['first_name'],
            $row['last_name'],
            $row['phone'],
            $row['email'],
            $row['village'],
            $row['district'],
            $row['status'],
            $row['date_joined'],
            $row['category_name']
        ]);
    }
    
    fclose($output);
    exit;
}

// PDF export (simple HTML-based PDF)
if ($format === 'pdf') {
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="members_' . date('Y-m-d') . '.pdf"');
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
        <h1><?php echo APP_NAME; ?> - Member List</h1>
        <p>Generated: <?php echo date('Y-m-d H:i:s'); ?></p>
        <p>Total Members: <?php echo $result->num_rows; ?></p>
        
        <table>
            <tr>
                <th>Member Number</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Location</th>
                <th>Status</th>
                <th>Joined</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo htmlspecialchars($row['member_number']); ?></td>
                <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                <td><?php echo htmlspecialchars($row['phone']); ?></td>
                <td><?php echo htmlspecialchars($row['email']); ?></td>
                <td><?php echo htmlspecialchars($row['village'] ?: $row['district'] ?: '-'); ?></td>
                <td><?php echo ucfirst($row['status']); ?></td>
                <td><?php echo htmlspecialchars($row['date_joined']); ?></td>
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
header('Location: ' . BASE_URL . '/members/index.php');
exit;