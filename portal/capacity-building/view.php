<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/capacity-building/index.php');
    exit;
}

$stmt = $db->prepare("SELECT p.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name FROM training_programs p LEFT JOIN users u ON p.created_by = u.id WHERE p.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$program = $result->fetch_assoc();

if (!$program) {
    $_SESSION['flash_message'] = "Program not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/capacity-building/index.php');
    exit;
}

$can_edit = $auth->hasPermission('training.edit') || $auth->hasPermission('apprenticeships.edit');
$can_delete = $auth->hasPermission('training.delete') || $auth->hasPermission('apprenticeships.delete');

// Get participants
$participants = $db->prepare("SELECT pp.*, COALESCE(NULLIF(c.organization_name, ''), CONCAT_WS(' ', NULLIF(c.contact_first_name, ''), NULLIF(c.contact_last_name, ''))) as contact_name FROM program_participants pp LEFT JOIN contacts c ON pp.contact_id = c.id WHERE pp.program_id = ? ORDER BY pp.registration_date DESC");
$participants->bind_param("i", $id);
$participants->execute();
$participant_result = $participants->get_result();

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Programs</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/capacity-building/participants.php?id=<?php echo $program['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-users"></i> Participants</a>
            <a href="<?php echo BASE_URL; ?>/capacity-building/edit.php?id=<?php echo $program['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/capacity-building/index.php" class="inline" onsubmit="return confirm('Delete this program? Its enrolments will be removed too.');">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="program_id" value="<?php echo $program['id']; ?>">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-trash-can"></i> Delete</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Program Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $program['program_type'] === 'training' ? 'chalkboard-user' : ($program['program_type'] === 'apprenticeship' ? 'user-gear' : ($program['program_type'] === 'workshop' ? 'handshake' : ($program['program_type'] === 'seminar' ? 'presentation-screen' : ($program['program_type'] === 'course' ? 'book-open' : 'graduation-cap')))); ?> text-blue-600 text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($program['title']); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $program['program_type'] === 'training' ? 'bg-blue-100 text-blue-600' : ($program['program_type'] === 'apprenticeship' ? 'bg-green-100 text-green-600' : ($program['program_type'] === 'workshop' ? 'bg-yellow-100 text-yellow-600' : ($program['program_type'] === 'seminar' ? 'bg-purple-100 text-purple-600' : ($program['program_type'] === 'course' ? 'bg-red-100 text-red-600' : 'bg-gray-100 text-gray-600')))); ?>"><?php echo ucfirst($program['program_type']); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $program['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($program['status'] === 'cancelled' ? 'bg-red-100 text-red-600' : ($program['status'] === 'active' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst($program['status']); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($program['program_code']); ?></p>
            <?php if($program['location']): ?><p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($program['location']); ?></p><?php endif; ?>
            <?php if($program['venue']): ?><p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($program['venue']); ?></p><?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <?php if($program['description']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Description</h3>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($program['description'])); ?></p>
        </div>
        <?php endif; ?>

        <?php if($program['objectives']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-bullseye"></i> Objectives</h3>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($program['objectives'])); ?></p>
        </div>
        <?php endif; ?>

        <!-- Participants -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Participants (<?php echo $participant_result->num_rows; ?>)</h3>
            <?php if($participant_result->num_rows > 0): ?>
            <div class="space-y-2">
                <?php while($p = $participant_result->fetch_assoc()): ?>
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div>
                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($p['contact_name'] ?? $p['participant_name'] ?? 'Unknown'); ?></p>
                        <p class="text-xs text-gray-500">Registered: <?php echo $p['registration_date'] ? date('d M Y', strtotime($p['registration_date'])) : '-'; ?></p>
                    </div>
                    <span class="px-2 py-1 text-xs rounded-full <?php echo $p['status'] === 'completed' ? 'bg-green-100 text-green-600' : ($p['status'] === 'dropped' ? 'bg-red-100 text-red-600' : ($p['status'] === 'attended' ? 'bg-blue-100 text-blue-600' : 'bg-yellow-100 text-yellow-600')); ?>"><?php echo ucfirst($p['status']); ?></span>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No participants registered yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <!-- Schedule -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-calendar"></i> Schedule</h3>
            <div class="space-y-3">
                <?php if($program['start_date']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Start Date</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($program['start_date'])); ?></span></div><?php endif; ?>
                <?php if($program['end_date']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">End Date</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($program['end_date'])); ?></span></div><?php endif; ?>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Duration</span><span class="text-sm text-gray-800"><?php echo $program['duration_hours']; ?> hours</span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Priority</span><span class="text-sm text-gray-800"><?php echo ucfirst($program['priority']); ?></span></div>
            </div>
        </div>

        <!-- Budget -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-money-bill"></i> Budget</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Budget</span><span class="text-sm text-gray-800">UGX <?php echo number_format($program['budget']); ?></span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Actual Cost</span><span class="text-sm text-gray-800">UGX <?php echo number_format($program['actual_cost']); ?></span></div>
            </div>
        </div>

        <!-- Participants Summary -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-users"></i> Participants</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Target</span><span class="text-sm text-gray-800"><?php echo $program['target_participants']; ?></span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Actual</span><span class="text-sm text-gray-800"><?php echo $program['actual_participants']; ?></span></div>
            </div>
        </div>

        <!-- Contact -->
        <?php if($program['organizer'] || $program['facilitator'] || $program['contact_person']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-address-card"></i> Contact</h3>
            <div class="space-y-3">
                <?php if($program['organizer']): ?><div><p class="text-sm text-gray-500">Organizer</p><p class="text-sm text-gray-800"><?php echo htmlspecialchars($program['organizer']); ?></p></div><?php endif; ?>
                <?php if($program['facilitator']): ?><div><p class="text-sm text-gray-500">Facilitator</p><p class="text-sm text-gray-800"><?php echo htmlspecialchars($program['facilitator']); ?></p></div><?php endif; ?>
                <?php if($program['contact_person']): ?><div><p class="text-sm text-gray-500">Contact Person</p><p class="text-sm text-gray-800"><?php echo htmlspecialchars($program['contact_person']); ?></p></div><?php endif; ?>
                <?php if($program['contact_phone']): ?><div><p class="text-sm text-gray-500">Phone</p><p class="text-sm text-gray-800"><?php echo htmlspecialchars($program['contact_phone']); ?></p></div><?php endif; ?>
                <?php if($program['contact_email']): ?><div><p class="text-sm text-gray-500">Email</p><p class="text-sm text-gray-800"><?php echo htmlspecialchars($program['contact_email']); ?></p></div><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Certification -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-certificate"></i> Certification</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Available</span><span class="text-sm text-gray-800"><?php echo $program['certification'] ? 'Yes' : 'No'; ?></span></div>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Issued</span><span class="text-sm text-gray-800"><?php echo $program['certificate_issued'] ? 'Yes' : 'No'; ?></span></div>
            </div>
        </div>

        <?php if($program['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($program['notes'])); ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('View Program', htmlspecialchars($program['title']), $content);