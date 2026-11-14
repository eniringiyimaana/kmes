<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('activities.view');

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/activities/index.php');
    exit;
}

// Link out to Projects / Finance budgets when the optional link columns exist
// (added by db/fix_activities_module.sql). Guarded so the page still works
// before that migration has been applied.
$select_extra = '';
$join_extra = '';
if (dbColumnExists('activities', 'project_id')) {
    $select_extra .= ", p.project_code AS project_code, p.title AS project_title";
    $join_extra   .= " LEFT JOIN projects p ON a.project_id = p.id";
}
if (dbColumnExists('activities', 'budget_id')) {
    // budgets exists in two shapes: budget_ref + actual_spent (live / finance_unified)
    // and budget_code + spent_amount (kmes_clean). Only reference what exists.
    $bk = budgetRefSql();
    $bk = (strpos($bk, 'NULL') === 0) ? 'NULL' : str_replace(' AS budget_ref', '', $bk);
    $sp = 'NULL';
    if (dbColumnExists('budgets', 'actual_spent'))      { $sp = 'b.actual_spent'; }
    elseif (dbColumnExists('budgets', 'spent_amount'))  { $sp = 'b.spent_amount'; }
    $select_extra .= ", b.$bk AS budget_ref, b.title AS budget_title, b.total_amount AS budget_total, $sp AS budget_spent";
    $join_extra   .= " LEFT JOIN budgets b ON a.budget_id = b.id";
}

$stmt = $db->prepare("SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name $select_extra FROM activities a LEFT JOIN users u ON a.created_by = u.id $join_extra WHERE a.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$activity = $result->fetch_assoc();

if (!$activity) {
    $_SESSION['flash_message'] = "Activity not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/activities/index.php');
    exit;
}

$can_edit = $auth->hasPermission('activities.edit');
$can_delete = $auth->hasPermission('activities.delete');
$csrf_field = CSRF::getTokenField();

// Get participants
$participants = $db->prepare("SELECT p.*, c.contact_code, c.organization_name, c.contact_first_name, c.contact_last_name FROM activity_participants p LEFT JOIN contacts c ON p.contact_id = c.id WHERE p.activity_id = ? ORDER BY p.role, p.participant_name");
$participants->bind_param("i", $id);
$participants->execute();
$participant_result = $participants->get_result();

// Get checklist
$checklist = $db->prepare("SELECT * FROM activity_checklist WHERE activity_id = ? ORDER BY id");
$checklist->bind_param("i", $id);
$checklist->execute();
$checklist_result = $checklist->get_result();

// Documents mirrored into the Documents module by activities/manage.php
// (needs the source_module column from db/fix_activities_module.sql).
$linked_documents = [];
if (dbColumnExists('documents', 'source_module')) {
    $doc_stmt = $db->prepare("SELECT id, title, file_path FROM documents WHERE source_module = 'activities' AND source_id = ? ORDER BY id");
    $doc_stmt->bind_param("i", $id);
    $doc_stmt->execute();
    $doc_res = $doc_stmt->get_result();
    while ($row = $doc_res->fetch_assoc()) { $linked_documents[] = $row; }
    $doc_stmt->close();
}

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/activities/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Activities</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/activities/manage.php?activity_id=<?php echo $activity['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-gears"></i> Manage</a>
            <a href="<?php echo BASE_URL; ?>/activities/edit.php?id=<?php echo $activity['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/activities/delete.php" class="inline" onsubmit="return confirm('Delete this activity? This cannot be undone.');">
                <?php echo $csrf_field; ?>
                <input type="hidden" name="activity_id" value="<?php echo (int)$activity['id']; ?>">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-trash-can"></i> Delete</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Activity Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $activity['activity_type'] === 'event' ? 'calendar-days' : ($activity['activity_type'] === 'field_visit' ? 'map-location-dot' : ($activity['activity_type'] === 'training' ? 'chalkboard-user' : 'calendar')); ?> text-blue-600 text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($activity['title']); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php 
                    echo $activity['activity_type'] === 'event' ? 'bg-blue-100 text-blue-600' : 
                        ($activity['activity_type'] === 'field_visit' ? 'bg-green-100 text-green-600' : 
                        ($activity['activity_type'] === 'training' ? 'bg-yellow-100 text-yellow-600' : 
                        ($activity['activity_type'] === 'workshop' ? 'bg-red-100 text-red-600' : 
                        ($activity['activity_type'] === 'seminar' ? 'bg-pink-100 text-pink-600' : 
                        ($activity['activity_type'] === 'conference' ? 'bg-indigo-100 text-indigo-600' : 'bg-gray-100 text-gray-600'))))); 
                ?>"><?php echo ucfirst(str_replace('_', ' ', $activity['activity_type'])); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $activity['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($activity['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($activity['status'] === 'in_progress' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst(str_replace('_', ' ', $activity['status'])); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($activity['activity_code']); ?></p>
            <?php if (($activity['activity_type'] ?? '') === 'meeting'): ?>
            <p class="mt-2"><a class="inline-block px-3 py-1 text-sm rounded-full bg-purple-50 text-purple-700 border border-purple-200 hover:underline" href="<?php echo BASE_URL; ?>/meetings/index.php">Legacy meeting record — manage in Meetings →</a></p>
            <?php endif; ?>
            <p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-calendar"></i> <?php echo date('d M Y', strtotime($activity['start_date'])); ?> <?php if($activity['end_date'] && $activity['end_date'] != $activity['start_date']): ?> - <?php echo date('d M Y', strtotime($activity['end_date'])); ?><?php endif; ?></p>
            <?php if($activity['location']): ?>
            <p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($activity['location']); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main Info -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Description -->
        <?php if($activity['description'] || $activity['objectives']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Details</h3>
            <?php if($activity['description']): ?><p class="mb-3 text-gray-600"><?php echo nl2br(htmlspecialchars($activity['description'])); ?></p><?php endif; ?>
            <?php if($activity['objectives']): ?><p class="text-gray-600"><strong>Objectives:</strong><br><?php echo nl2br(htmlspecialchars($activity['objectives'])); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Participants -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-users"></i> Participants (<?php echo $participant_result->num_rows; ?>)</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/activities/manage.php?activity_id=<?php echo $activity['id']; ?>" class="text-sm text-blue-600 hover:underline"><i class="fa-solid fa-plus"></i> Manage</a>
                <?php endif; ?>
            </div>
            <?php if($participant_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($p = $participant_result->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($p['participant_name'] ?: ($p['organization_name'] ?: ($p['contact_first_name'] . ' ' . $p['contact_last_name']))); ?></p>
                        <p class="text-xs text-gray-500"><?php echo ucfirst($p['role']); ?> <?php if($p['organization']): ?>- <?php echo htmlspecialchars($p['organization']); ?><?php endif; ?></p>
                    </div>
                    <?php if($p['attended']): ?>
                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-600"><i class="fa-solid fa-check"></i> Attended</span>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No participants added yet.<?php if ($can_edit): ?> <a href="<?php echo BASE_URL; ?>/activities/manage.php?activity_id=<?php echo $activity['id']; ?>" class="text-blue-600 hover:underline">Add participants →</a><?php endif; ?></p>
            <?php endif; ?>
        </div>

        <!-- Outcomes -->
        <?php if($activity['outcomes'] || $activity['recommendations'] || $activity['follow_up_actions']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clipboard-check"></i> Outcomes & Follow-up</h3>
            <?php if($activity['outcomes']): ?><p class="mb-3 text-gray-600"><strong>Outcomes:</strong><br><?php echo nl2br(htmlspecialchars($activity['outcomes'])); ?></p><?php endif; ?>
            <?php if($activity['recommendations']): ?><p class="mb-3 text-gray-600"><strong>Recommendations:</strong><br><?php echo nl2br(htmlspecialchars($activity['recommendations'])); ?></p><?php endif; ?>
            <?php if($activity['follow_up_actions']): ?><p class="text-gray-600"><strong>Follow-up Actions:</strong><br><?php echo nl2br(htmlspecialchars($activity['follow_up_actions'])); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Checklist -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800"><i class="fa-solid fa-list-check"></i> Checklist (<?php echo $checklist_result->num_rows; ?>)</h3>
                <?php if ($can_edit): ?>
                <a href="<?php echo BASE_URL; ?>/activities/manage.php?activity_id=<?php echo $activity['id']; ?>" class="text-sm text-blue-600 hover:underline"><i class="fa-solid fa-plus"></i> Manage</a>
                <?php endif; ?>
            </div>
            <?php if($checklist_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($item = $checklist_result->fetch_assoc()): ?>
                <div class="flex items-center gap-3 p-2 <?php echo $item['completed'] ? 'bg-green-50' : 'bg-gray-50'; ?> rounded">
                    <i class="fa-solid fa-<?php echo $item['completed'] ? 'check-circle text-green-600' : 'circle text-gray-400'; ?>"></i>
                    <span class="text-sm <?php echo $item['completed'] ? 'text-gray-500 line-through' : 'text-gray-800'; ?>"><?php echo htmlspecialchars($item['item']); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No checklist items yet.<?php if ($can_edit): ?> <a href="<?php echo BASE_URL; ?>/activities/manage.php?activity_id=<?php echo $activity['id']; ?>" class="text-blue-600 hover:underline">Add items →</a><?php endif; ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="space-y-6">
        <!-- Quick Info -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clipboard-list"></i> Quick Info</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Priority</span><span class="text-sm font-medium <?php echo $activity['priority'] === 'urgent' ? 'text-red-600' : ($activity['priority'] === 'high' ? 'text-orange-600' : 'text-gray-800'); ?>"><?php echo ucfirst($activity['priority']); ?></span></div>
                <?php if($activity['start_time']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Time</span><span class="text-sm text-gray-800"><?php echo date('h:i A', strtotime($activity['start_time'])); ?> <?php if($activity['end_time']): ?>- <?php echo date('h:i A', strtotime($activity['end_time'])); ?><?php endif; ?></span></div><?php endif; ?>
                <?php if($activity['venue']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Venue</span><span class="text-sm text-gray-800"><?php echo htmlspecialchars($activity['venue']); ?></span></div><?php endif; ?>
                <?php if(!empty($activity['project_title'])): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Project</span><a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo (int)$activity['project_id']; ?>" class="text-sm text-blue-600 hover:underline"><?php echo htmlspecialchars($activity['project_code'] ?: $activity['project_title']); ?></a></div><?php endif; ?>
                <?php if(!empty($activity['budget_title'])): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Finance Budget</span><a href="<?php echo BASE_URL; ?>/finance/budget_view.php?id=<?php echo (int)$activity['budget_id']; ?>" class="text-sm text-blue-600 hover:underline"><?php echo htmlspecialchars($activity['budget_ref'] ?: $activity['budget_title']); ?></a></div><?php endif; ?>
                <?php if($activity['budget'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Budget</span><span class="text-sm text-gray-800">UGX <?php echo number_format($activity['budget']); ?></span></div><?php endif; ?>
                <?php if($activity['actual_cost'] > 0): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Actual Cost</span><span class="text-sm text-gray-800">UGX <?php echo number_format($activity['actual_cost']); ?></span></div><?php endif; ?>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Expected</span><span class="text-sm text-gray-800"><?php echo $activity['attendees_expected']; ?> attendees</span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Actual</span><span class="text-sm text-gray-800"><?php echo $activity['attendees_actual']; ?> attendees</span></div>
            </div>
        </div>

        <!-- Contact -->
        <?php if($activity['organizer'] || $activity['contact_person']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-address-book"></i> Contact</h3>
            <?php if($activity['organizer']): ?><p class="text-sm text-gray-800 mb-2"><strong>Organizer:</strong> <?php echo htmlspecialchars($activity['organizer']); ?></p><?php endif; ?>
            <?php if($activity['contact_person']): ?><p class="text-sm text-gray-800 mb-1"><strong>Contact:</strong> <?php echo htmlspecialchars($activity['contact_person']); ?></p><?php endif; ?>
            <?php if($activity['contact_phone']): ?><p class="text-sm text-blue-600"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($activity['contact_phone']); ?></p><?php endif; ?>
            <?php if($activity['contact_email']): ?><p class="text-sm text-blue-600"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($activity['contact_email']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Location Details -->
        <?php if($activity['district'] || $activity['sub_county'] || $activity['parish'] || $activity['village']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-map-marker-alt"></i> Location Details</h3>
            <?php if($activity['village']): ?><p class="text-sm text-gray-600">Village: <?php echo htmlspecialchars($activity['village']); ?></p><?php endif; ?>
            <?php if($activity['parish']): ?><p class="text-sm text-gray-600">Parish: <?php echo htmlspecialchars($activity['parish']); ?></p><?php endif; ?>
            <?php if($activity['sub_county']): ?><p class="text-sm text-gray-600">Sub-County: <?php echo htmlspecialchars($activity['sub_county']); ?></p><?php endif; ?>
            <?php if($activity['district']): ?><p class="text-sm text-gray-600">District: <?php echo htmlspecialchars($activity['district']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Notes -->
        <?php if($activity['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($activity['notes'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Documents (resources mirrored into the Documents module) -->
        <?php if ($linked_documents): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-folder-open"></i> Documents</h3>
            <div class="space-y-2">
                <?php foreach ($linked_documents as $doc): ?>
                <div class="flex items-center justify-between gap-2">
                    <a href="<?php echo BASE_URL; ?>/documents/view.php?id=<?php echo (int)$doc['id']; ?>" class="text-sm text-blue-600 hover:underline truncate"><?php echo htmlspecialchars($doc['title']); ?></a>
                    <span class="text-xs text-gray-400 uppercase"><?php echo htmlspecialchars(pathinfo((string)($doc['file_path'] ?? ''), PATHINFO_EXTENSION)); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Meta -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info"></i> Meta</h3>
            <div class="space-y-2">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Created</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($activity['created_at'])); ?></span></div>
                <?php if($activity['creator_name']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Created By</span><span class="text-sm text-gray-800"><?php echo htmlspecialchars($activity['creator_name']); ?></span></div><?php endif; ?>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Updated</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($activity['updated_at'])); ?></span></div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Activity', htmlspecialchars($activity['title']), $content);