<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

$stmt = $db->prepare("SELECT p.*, CONCAT(u.first_name, ' ', u.last_name) as manager_name, CONCAT(c.first_name, ' ', c.last_name) as creator_name, cont.organization_name as partner_name FROM projects p LEFT JOIN users u ON p.manager_id = u.id LEFT JOIN users c ON p.created_by = c.id LEFT JOIN contacts cont ON p.partner_id = cont.id WHERE p.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$project = $result->fetch_assoc();

if (!$project) {
    $_SESSION['flash_message'] = "Project not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/projects/index.php');
    exit;
}

$can_edit = $auth->hasPermission('projects.edit') || $auth->hasPermission('campaigns.edit');
$can_delete = $auth->hasPermission('projects.delete') || $auth->hasPermission('campaigns.delete');

// Get milestones
$milestones = $db->prepare("SELECT * FROM project_milestones WHERE project_id = ? ORDER BY due_date");
$milestones->bind_param("i", $id);
$milestones->execute();
$milestone_result = $milestones->get_result();

// Get team members
$team = $db->prepare("SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) as user_name, c.organization_name, c.contact_first_name, c.contact_last_name FROM project_team t LEFT JOIN users u ON t.user_id = u.id LEFT JOIN contacts c ON t.contact_id = c.id WHERE t.project_id = ?");
$team->bind_param("i", $id);
$team->execute();
$team_result = $team->get_result();

// Get updates
$updates = $db->prepare("SELECT u.*, CONCAT(usr.first_name, ' ', usr.last_name) as creator_name FROM project_updates u LEFT JOIN users usr ON u.created_by = usr.id WHERE u.project_id = ? ORDER BY u.update_date DESC LIMIT 10");
$updates->bind_param("i", $id);
$updates->execute();
$update_result = $updates->get_result();

// Activities linked to this project (Activities module). Requires the
// project_id column added by db/fix_activities_module.sql, so it is guarded.
$linked_activities = [];
if (dbColumnExists('activities', 'project_id')) {
    $act_stmt = $db->prepare("SELECT id, activity_code, title, activity_type, start_date, status
                              FROM activities WHERE project_id = ? ORDER BY start_date DESC LIMIT 10");
    $act_stmt->bind_param("i", $id);
    $act_stmt->execute();
    $act_res = $act_stmt->get_result();
    while ($row = $act_res->fetch_assoc()) { $linked_activities[] = $row; }
    $act_stmt->close();
}

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/projects/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Projects</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/projects/edit.php?id=<?php echo $project['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="<?php echo BASE_URL; ?>/projects/index.php?delete=<?php echo $project['id']; ?>" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg" onclick="return confirm('Delete this project?');"><i class="fa-solid fa-trash-can"></i> Delete</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Project Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $project['project_type'] === 'campaign' ? 'bullhorn' : ($project['project_type'] === 'program' ? 'layer-group' : 'folder-tree'); ?> text-blue-600 text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($project['title']); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $project['project_type'] === 'project' ? 'bg-blue-100 text-blue-600' : ($project['project_type'] === 'campaign' ? 'bg-red-100 text-red-600' : ($project['project_type'] === 'program' ? 'bg-green-100 text-green-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst($project['project_type']); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $project['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($project['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($project['status'] === 'active' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $project['status'])); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($project['project_code']); ?></p>
            <p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-calendar"></i> <?php echo $project['start_date'] ? date('d M Y', strtotime($project['start_date'])) : 'TBD'; ?> - <?php echo $project['end_date'] ? date('d M Y', strtotime($project['end_date'])) : 'TBD'; ?></p>
            <?php if($project['manager_name']): ?><p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-user-tie"></i> Manager: <?php echo htmlspecialchars($project['manager_name']); ?></p><?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <?php if($project['description'] || $project['objectives']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Details</h3>
            <?php if($project['description']): ?><p class="mb-3 text-gray-600"><?php echo nl2br(htmlspecialchars($project['description'])); ?></p><?php endif; ?>
            <?php if($project['objectives']): ?><p class="text-gray-600"><strong>Objectives:</strong><br><?php echo nl2br(htmlspecialchars($project['objectives'])); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Milestones -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-flag"></i> Milestones (<?php echo $milestone_result->num_rows; ?>)</h3>
            <?php if($milestone_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($m = $milestone_result->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-<?php echo $m['status'] === 'completed' ? 'check-circle text-green-600' : 'circle text-gray-400'; ?>"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($m['title']); ?></p>
                            <p class="text-xs text-gray-500">Due: <?php echo $m['due_date'] ? date('d M Y', strtotime($m['due_date'])) : 'Not set'; ?></p>
                        </div>
                    </div>
                    <span class="px-2 py-1 text-xs rounded-full <?php echo $m['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($m['status'] === 'overdue' ? 'bg-red-100 text-red-600' : 'bg-yellow-100 text-yellow-600'); ?>"><?php echo ucfirst($m['status']); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No milestones added yet.</p>
            <?php endif; ?>
        </div>

        <!-- Updates -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-rotate"></i> Recent Updates</h3>
            <?php if($update_result->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($u = $update_result->fetch_assoc()): ?>
                <div class="p-3 bg-gray-50 rounded-lg">
                    <div class="flex justify-between mb-1">
                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($u['title'] ?: 'Update'); ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('d M Y', strtotime($u['update_date'])); ?></p>
                    </div>
                    <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($u['description'])); ?></p>
                    <?php if($u['progress_percent'] > 0): ?>
                    <div class="mt-2">
                        <div class="flex justify-between text-xs text-gray-500 mb-1"><span>Progress</span><span><?php echo $u['progress_percent']; ?>%</span></div>
                        <div class="w-full bg-gray-200 rounded-full h-2"><div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $u['progress_percent']; ?>%"></div></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No updates recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clipboard-list"></i> Quick Info</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Priority</span><span class="text-sm font-medium <?php echo $project['priority'] === 'critical' ? 'text-red-600' : ($project['priority'] === 'high' ? 'text-orange-600' : 'text-gray-800'); ?>"><?php echo ucfirst($project['priority']); ?></span></div>
                <?php if($project['budget'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Budget</span><span class="text-sm text-gray-800">UGX <?php echo number_format($project['budget']); ?></span></div><?php endif; ?>
                <?php if($project['funding_goal'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Funding Goal</span><span class="text-sm text-gray-800">UGX <?php echo number_format($project['funding_goal']); ?></span></div><?php endif; ?>
                <?php if($project['funds_raised'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Funds Raised</span><span class="text-sm text-green-600">UGX <?php echo number_format($project['funds_raised']); ?></span></div><?php endif; ?>
                <?php if($project['beneficiary_target'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Target</span><span class="text-sm text-gray-800"><?php echo $project['beneficiary_target']; ?> beneficiaries</span></div><?php endif; ?>
                <?php if($project['beneficiary_actual'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Actual</span><span class="text-sm text-gray-800"><?php echo $project['beneficiary_actual']; ?> beneficiaries</span></div><?php endif; ?>
            </div>
        </div>

        <?php if($project['partner_name']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-handshake"></i> Partner</h3>
            <p class="text-sm text-gray-800"><?php echo htmlspecialchars($project['partner_name']); ?></p>
        </div>
        <?php endif; ?>

        <?php if($team_result->num_rows > 0): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Team (<?php echo $team_result->num_rows; ?>)</h3>
            <div class="space-y-2">
                <?php while($t = $team_result->fetch_assoc()): ?>
                <div class="p-2 bg-gray-50 rounded">
                    <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($t['user_name'] ?: ($t['organization_name'] ?: ($t['contact_first_name'] . ' ' . $t['contact_last_name']))); ?></p>
                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($t['role'] ?: 'Team Member'); ?></p>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Linked Activities (Activities module) -->
        <?php if ($linked_activities): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-person-running"></i> Activities (<?php echo count($linked_activities); ?>)</h3>
            <div class="space-y-2">
                <?php foreach ($linked_activities as $act): ?>
                <a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo (int)$act['id']; ?>" class="block p-2 bg-gray-50 rounded hover:bg-gray-100 transition">
                    <div class="flex justify-between gap-2">
                        <p class="text-sm font-medium text-gray-800 truncate"><?php echo htmlspecialchars($act['title']); ?></p>
                        <p class="text-xs text-gray-500 flex-shrink-0"><?php echo $act['start_date'] ? date('d M y', strtotime($act['start_date'])) : '-'; ?></p>
                    </div>
                    <p class="text-xs text-gray-500"><?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($act['activity_type']))); ?> &middot; <?php echo ucfirst(str_replace('_', ' ', htmlspecialchars($act['status']))); ?></p>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if($project['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($project['notes'])); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Project', htmlspecialchars($project['title']), $content);