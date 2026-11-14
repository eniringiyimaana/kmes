<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/grants/index.php');
    exit;
}

$stmt = $db->prepare("SELECT g.*, CONCAT(m.first_name, ' ', m.last_name) as manager_name, p.program_name FROM grants g LEFT JOIN members m ON g.manager_id = m.id LEFT JOIN programs p ON g.program_id = p.id WHERE g.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$grant = $stmt->get_result()->fetch_assoc();

if (!$grant) {
    $_SESSION['flash_message'] = "Grant not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/grants/index.php');
    exit;
}

$can_edit = $auth->hasPermission('grants.edit') || $auth->hasPermission('members.edit');

$milestones_stmt = $db->prepare("SELECT * FROM grant_milestones WHERE grant_id = ? ORDER BY due_date ASC");
$milestones_stmt->bind_param("i", $id);
$milestones_stmt->execute();
$milestones = $milestones_stmt->get_result();

$reports_stmt = $db->prepare("SELECT * FROM grant_reports WHERE grant_id = ? ORDER BY due_date DESC");
$reports_stmt->bind_param("i", $id);
$reports_stmt->execute();
$reports = $reports_stmt->get_result();

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/grants/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <div class="flex items-center justify-between mt-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-award"></i> <?php echo htmlspecialchars($grant['title']); ?></h1>
            <p class="text-gray-500 text-sm">Grant #<?php echo htmlspecialchars($grant['grant_number']); ?></p>
        </div>
        <?php if ($can_edit): ?>
        <a href="<?php echo BASE_URL; ?>/grants/edit.php?id=<?php echo $grant['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
        <?php endif; ?>
    </div>
</div>
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Grant Information</h3>
            <div class="text-sm space-y-2">
                <div><span class="text-gray-500">Funder:</span> <span class="font-medium"><?php echo htmlspecialchars($grant['funder_name']); ?></span></div>
                <div><span class="text-gray-500">Type:</span> <span class="font-medium"><?php echo ucfirst($grant['grant_type']); ?></span></div>
                <div><span class="text-gray-500">Status:</span> <span class="px-2 py-1 text-xs rounded-full <?php echo $grant['status'] === 'active' ? 'bg-green-100 text-green-600' : 'bg-blue-100 text-blue-600'; ?>"><?php echo ucwords(str_replace('_', ' ', $grant['status'])); ?></span></div>
                <div><span class="text-gray-500">Priority:</span> <span class="font-medium"><?php echo ucfirst($grant['priority']); ?></span></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Funding</h3>
            <div class="text-sm space-y-2">
                <div><span class="text-gray-500">Requested:</span> <span class="font-medium">UGX <?php echo number_format($grant['amount_requested']); ?></span></div>
                <div><span class="text-gray-500">Awarded:</span> <span class="font-medium text-green-600">UGX <?php echo number_format($grant['amount_awarded']); ?></span></div>
                <div><span class="text-gray-500">Disbursed:</span> <span class="font-medium">UGX <?php echo number_format($grant['amount_disbursed']); ?></span></div>
            </div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Timeline</h3>
            <div class="text-sm space-y-2">
                <div><span class="text-gray-500">Deadline:</span> <span class="font-medium"><?php echo $grant['submission_deadline'] ? date('M j, Y', strtotime($grant['submission_deadline'])) : '-'; ?></span></div>
                <div><span class="text-gray-500">Start:</span> <span class="font-medium"><?php echo $grant['start_date'] ? date('M j, Y', strtotime($grant['start_date'])) : '-'; ?></span></div>
                <div><span class="text-gray-500">End:</span> <span class="font-medium"><?php echo $grant['end_date'] ? date('M j, Y', strtotime($grant['end_date'])) : '-'; ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
renderPage('View Grant', 'Grant details', $content);
?>