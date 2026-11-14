<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('enterprises.view');

$db = Database::getInstance();
$project_id = (int)($_GET['id'] ?? 0);

if (!$project_id) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

// Get project details
$sql = "SELECT p.*, 
               e.enterprise_name, e.enterprise_number,
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM enterprise_projects p
        LEFT JOIN enterprises e ON p.enterprise_id = e.id
        LEFT JOIN users u ON p.created_by = u.id
        WHERE p.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $project_id);
$stmt->execute();
$project = $stmt->get_result()->fetch_assoc();

if (!$project) {
    header('Location: ' . BASE_URL . '/enterprises/index.php');
    exit;
}

$project_data = json_decode($project['project_data'] ?? '{}', true);

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/enterprises/view.php?id=<?php echo $project['enterprise_id']; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Enterprise
    </a>
</div>

<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-xs bg-<?php echo $project['project_type'] === 'agriculture' ? 'green' : ($project['project_type'] === 'poultry' ? 'yellow' : 'blue'); ?>-100 text-<?php echo $project['project_type'] === 'agriculture' ? 'green' : ($project['project_type'] === 'poultry' ? 'yellow' : 'blue'); ?>-600 px-2 py-0.5 rounded">
                    <?php echo ucfirst($project['project_type']); ?>
                </span>
                <?php echo getStatusBadge($project['status']); ?>
                <span class="text-sm text-gray-500"><?php echo htmlspecialchars($project['enterprise_number']); ?></span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($project['project_name']); ?></h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($project['description'] ?? ''); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($project['enterprise_name']); ?></span>
                <?php if ($project['start_date']): ?>
                <span><i class="fa-regular fa-calendar"></i> Start: <?php echo formatDate($project['start_date']); ?></span>
                <?php endif; ?>
                <?php if ($project['end_date']): ?>
                <span><i class="fa-regular fa-calendar-check"></i> End: <?php echo formatDate($project['end_date']); ?></span>
                <?php endif; ?>
                <?php if ($project['budget'] > 0): ?>
                <span><i class="fa-solid fa-coins"></i> Budget: UGX <?php echo number_format($project['budget']); ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Project Details -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3">Project Information</h3>
        <div class="info-row"><span class="info-label">Name</span><span class="info-value"><?php echo htmlspecialchars($project['project_name']); ?></span></div>
        <div class="info-row"><span class="info-label">Type</span><span class="info-value"><?php echo ucfirst($project['project_type']); ?></span></div>
        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($project['status']); ?></span></div>
        <?php if ($project['start_date']): ?>
        <div class="info-row"><span class="info-label">Start Date</span><span class="info-value"><?php echo formatDate($project['start_date']); ?></span></div>
        <?php endif; ?>
        <?php if ($project['end_date']): ?>
        <div class="info-row"><span class="info-label">End Date</span><span class="info-value"><?php echo formatDate($project['end_date']); ?></span></div>
        <?php endif; ?>
        <?php if ($project['budget'] > 0): ?>
        <div class="info-row"><span class="info-label">Budget</span><span class="info-value">UGX <?php echo number_format($project['budget']); ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($project['created_at'], 'M j, Y g:i A'); ?></span></div>
        <?php if ($project['notes']): ?>
        <div class="info-row"><span class="info-label">Notes</span><span class="info-value"><?php echo nl2br(htmlspecialchars($project['notes'])); ?></span></div>
        <?php endif; ?>
    </div>
    
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3">Type-Specific Details</h3>
        <?php if (!empty($project_data)): ?>
        <?php foreach ($project_data as $key => $value): ?>
        <?php if (!empty($value)): ?>
        <div class="info-row"><span class="info-label"><?php echo ucfirst(str_replace('_', ' ', $key)); ?></span><span class="info-value"><?php echo htmlspecialchars($value); ?></span></div>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php else: ?>
        <p class="text-gray-500">No type-specific details available.</p>
        <?php endif; ?>
    </div>
</div>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
</style>

<?php
$content = ob_get_clean();
renderPage('Project Details', 'View project details', $content);
?>