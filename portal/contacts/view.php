<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Access control (modern contacts.* keys + legacy keys + members.* fallback)
if (!$auth->hasAnyPermission(['contacts.view', 'view_contacts', 'manage_contacts', 'members.view'])) {
    $auth->requirePermission('contacts.view'); // renders the standard 403 page
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/contacts/index.php');
    exit;
}

$stmt = $db->prepare("SELECT c.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name FROM contacts c LEFT JOIN users u ON c.created_by = u.id WHERE c.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$contact = $result->fetch_assoc();

if (!$contact) {
    $_SESSION['flash_message'] = "Contact not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/contacts/index.php');
    exit;
}

$can_edit = $auth->hasAnyPermission(['contacts.edit', 'manage_contacts', 'members.edit']);
$can_delete = $auth->hasAnyPermission(['contacts.delete', 'manage_contacts', 'members.delete']);

// Get contact activities
$activities = $db->prepare("SELECT a.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name FROM contact_activities a LEFT JOIN users u ON a.created_by = u.id WHERE a.contact_id = ? ORDER BY a.activity_date DESC LIMIT 10");
$activities->bind_param("i", $id);
$activities->execute();
$activity_result = $activities->get_result();

// Get related contacts
$relationships = $db->prepare("SELECT r.*, c.contact_code, c.organization_name, c.contact_first_name, c.contact_last_name, c.contact_type FROM contact_relationships r JOIN contacts c ON r.related_contact_id = c.id WHERE r.contact_id = ?");
$relationships->bind_param("i", $id);
$relationships->execute();
$relationship_result = $relationships->get_result();

// ---------------------------------------------------------------------------
// Linked records - everything that now points at this contact (members,
// meetings, finance, activities, training, projects, jobs, donations).
// Each query is guarded: tables/columns that are missing on this database
// simply return an empty list instead of breaking the page.
// ---------------------------------------------------------------------------
$fetchLinked = function ($sql) use ($db, $id) {
    try {
        $stmt = $db->prepare($sql);
        if (!$stmt) { return []; }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $rows = [];
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) { $rows[] = $row; }
        return $rows;
    } catch (Throwable $e) {
        return [];
    }
};

$linked_member      = $fetchLinked("SELECT id, member_number, status, date_joined FROM members WHERE contact_id = ? LIMIT 1");
$linked_meetings    = $fetchLinked("SELECT m.id, m.title, m.meeting_date, ma.role FROM meeting_attendees ma JOIN meetings m ON ma.meeting_id = m.id WHERE ma.contact_id = ? ORDER BY m.meeting_date DESC LIMIT 5");
$linked_txns        = $fetchLinked("SELECT id, transaction_code, transaction_type, amount, transaction_date FROM transactions WHERE contact_id = ? ORDER BY transaction_date DESC LIMIT 5");
$linked_activities  = $fetchLinked("SELECT a.id, a.title, a.start_date, ap.role FROM activity_participants ap JOIN activities a ON ap.activity_id = a.id WHERE ap.contact_id = ? ORDER BY a.start_date DESC LIMIT 5");
$linked_programs    = $fetchLinked("SELECT tp.id, tp.title, pp.registration_date, pp.status FROM program_participants pp JOIN training_programs tp ON pp.program_id = tp.id WHERE pp.contact_id = ? ORDER BY pp.registration_date DESC LIMIT 5");
$linked_partner_prj = $fetchLinked("SELECT id, project_code, title, status FROM projects WHERE partner_id = ? ORDER BY id DESC LIMIT 5");
$linked_team_prj    = $fetchLinked("SELECT p.id, p.title, pt.role FROM project_team pt JOIN projects p ON pt.project_id = p.id WHERE pt.contact_id = ? LIMIT 5");
$linked_jobs        = $fetchLinked("SELECT id, job_number, description, status FROM jobs WHERE customer_id = ? ORDER BY id DESC LIMIT 5");
$linked_donations   = $fetchLinked("SELECT id, donation_number, amount, donation_date FROM donations WHERE contact_id = ? ORDER BY donation_date DESC LIMIT 5");
$linked_skills      = $fetchLinked("SELECT s.skill_name, cs.proficiency_level FROM contact_skills cs JOIN skills s ON cs.skill_id = s.id WHERE cs.contact_id = ? LIMIT 8");

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-4">
            <a href="<?php echo BASE_URL; ?>/contacts/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Contacts</a>
        </div>
        <div class="flex gap-2">
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/contacts/edit.php?id=<?php echo $contact['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-pencil"></i> Edit</a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/contacts/delete.php" class="inline" onsubmit="return confirm('Delete this contact? This cannot be undone.');">
                <?php echo CSRF::getTokenField(); ?>
                <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-trash-can"></i> Delete</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Contact Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex items-start gap-6">
        <div class="w-20 h-20 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
            <i class="fa-solid fa-<?php echo $contact['contact_type'] === 'donor' ? 'user-tie' : ($contact['contact_type'] === 'partner' ? 'handshake' : ($contact['contact_type'] === 'customer' ? 'shopping-cart' : ($contact['contact_type'] === 'beneficiary' ? 'heart' : ($contact['contact_type'] === 'volunteer' ? 'hand-holding-heart' : 'user')))); ?> text-blue-600 text-3xl"></i>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3 mb-2">
                <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($contact['organization_name'] ?: ($contact['contact_first_name'] . ' ' . $contact['contact_last_name'])); ?></h1>
                <span class="px-3 py-1 text-sm rounded-full <?php 
                    echo $contact['contact_type'] === 'donor' ? 'bg-green-100 text-green-600' : 
                        ($contact['contact_type'] === 'partner' ? 'bg-purple-100 text-purple-600' : 
                        ($contact['contact_type'] === 'customer' ? 'bg-orange-100 text-orange-600' : 
                        ($contact['contact_type'] === 'beneficiary' ? 'bg-pink-100 text-pink-600' : 
                        ($contact['contact_type'] === 'volunteer' ? 'bg-teal-100 text-teal-600' : 'bg-gray-100 text-gray-600')))); 
                ?>"><?php echo ucfirst($contact['contact_type']); ?></span>
                <span class="px-3 py-1 text-sm rounded-full <?php echo $contact['status'] === 'active' ? 'bg-green-100 text-green-600' : ($contact['status'] === 'inactive' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-600'); ?>"><?php echo ucfirst($contact['status']); ?></span>
            </div>
            <p class="text-gray-500 font-mono text-sm"><?php echo htmlspecialchars($contact['contact_code']); ?></p>
            <?php if (($contact['contact_type'] ?? '') === 'member'): ?>
            <div class="mt-2 p-3 rounded-lg bg-yellow-50 border border-yellow-200 text-sm text-yellow-800">Legacy member-type contact. Formal members are managed in <a class="underline" href="<?php echo BASE_URL; ?>/members/index.php">Members</a> - please re-create / link there and delete this duplicate.</div>
            <?php endif; ?>
            <?php if($contact['district']): ?>
            <p class="text-gray-500 text-sm mt-1"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($contact['district']); ?>, <?php echo htmlspecialchars($contact['country']); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Main Info -->
    <div class="lg:col-span-2 space-y-6">
        <!-- Contact Information -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-address-card"></i> Contact Information</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php if($contact['email']): ?>
                <div><p class="text-xs text-gray-500 uppercase">Email</p><p class="text-gray-800"><a href="mailto:<?php echo htmlspecialchars($contact['email']); ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($contact['email']); ?></a></p></div>
                <?php endif; ?>
                <?php if($contact['phone']): ?>
                <div><p class="text-xs text-gray-500 uppercase">Phone</p><p class="text-gray-800"><?php echo htmlspecialchars($contact['phone']); ?></p></div>
                <?php endif; ?>
                <?php if($contact['phone_secondary']): ?>
                <div><p class="text-xs text-gray-500 uppercase">Secondary Phone</p><p class="text-gray-800"><?php echo htmlspecialchars($contact['phone_secondary']); ?></p></div>
                <?php endif; ?>
                <?php if($contact['website']): ?>
                <div><p class="text-xs text-gray-500 uppercase">Website</p><p class="text-gray-800"><a href="<?php echo htmlspecialchars($contact['website']); ?>" target="_blank" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($contact['website']); ?></a></p></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Address -->
        <?php if($contact['address'] || $contact['district']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-map-marker-alt"></i> Address</h3>
            <p class="text-gray-800">
                <?php if($contact['address']): ?><?php echo htmlspecialchars($contact['address']); ?><br><?php endif; ?>
                <?php if($contact['village']): ?><?php echo htmlspecialchars($contact['village']); ?>, <?php endif; ?>
                <?php if($contact['parish']): ?><?php echo htmlspecialchars($contact['parish']); ?>, <?php endif; ?>
                <?php if($contact['sub_county']): ?><?php echo htmlspecialchars($contact['sub_county']); ?>, <?php endif; ?>
                <?php if($contact['district']): ?><?php echo htmlspecialchars($contact['district']); ?>, <?php endif; ?>
                <?php echo htmlspecialchars($contact['country']); ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Personal Details -->
        <?php if($contact['date_of_birth'] || $contact['gender'] || $contact['occupation'] || $contact['education_level']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-user"></i> Personal Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <?php if($contact['contact_title']): ?><div><p class="text-xs text-gray-500 uppercase">Title</p><p class="text-gray-800"><?php echo htmlspecialchars($contact['contact_title']); ?></p></div><?php endif; ?>
                <?php if($contact['date_of_birth']): ?><div><p class="text-xs text-gray-500 uppercase">Date of Birth</p><p class="text-gray-800"><?php echo date('d M Y', strtotime($contact['date_of_birth'])); ?></p></div><?php endif; ?>
                <?php if($contact['gender']): ?><div><p class="text-xs text-gray-500 uppercase">Gender</p><p class="text-gray-800"><?php echo ucfirst($contact['gender']); ?></p></div><?php endif; ?>
                <?php if($contact['national_id']): ?><div><p class="text-xs text-gray-500 uppercase">National ID</p><p class="text-gray-800"><?php echo htmlspecialchars($contact['national_id']); ?></p></div><?php endif; ?>
                <?php if($contact['marital_status']): ?><div><p class="text-xs text-gray-500 uppercase">Marital Status</p><p class="text-gray-800"><?php echo ucfirst($contact['marital_status']); ?></p></div><?php endif; ?>
                <?php if($contact['education_level']): ?><div><p class="text-xs text-gray-500 uppercase">Education</p><p class="text-gray-800"><?php echo htmlspecialchars($contact['education_level']); ?></p></div><?php endif; ?>
                <?php if($contact['occupation']): ?><div><p class="text-xs text-gray-500 uppercase">Occupation</p><p class="text-gray-800"><?php echo htmlspecialchars($contact['occupation']); ?></p></div><?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Description & Objectives -->
        <?php if($contact['description'] || $contact['objectives']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-info-circle"></i> Additional Information</h3>
            <?php if($contact['sector']): ?><p class="mb-2"><span class="text-xs text-gray-500 uppercase">Sector:</span> <?php echo htmlspecialchars($contact['sector']); ?></p><?php endif; ?>
            <?php if($contact['description']): ?><p class="mb-2"><span class="text-xs text-gray-500 uppercase">Description:</span><br><?php echo nl2br(htmlspecialchars($contact['description'])); ?></p><?php endif; ?>
            <?php if($contact['objectives']): ?><p class="mb-2"><span class="text-xs text-gray-500 uppercase">Objectives:</span><br><?php echo nl2br(htmlspecialchars($contact['objectives'])); ?></p><?php endif; ?>
            <?php if($contact['skills']): ?><p class="mb-2"><span class="text-xs text-gray-500 uppercase">Skills:</span> <?php echo htmlspecialchars($contact['skills']); ?></p><?php endif; ?>
            <?php if($contact['interests']): ?><p class="mb-2"><span class="text-xs text-gray-500 uppercase">Interests:</span> <?php echo htmlspecialchars($contact['interests']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Activities -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-history"></i> Recent Activities</h3>
            <?php if($activity_result->num_rows > 0): ?>
            <div class="space-y-3">
                <?php while($activity = $activity_result->fetch_assoc()): ?>
                <div class="flex items-start gap-3 p-3 bg-gray-50 rounded-lg">
                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid fa-<?php echo $activity['activity_type'] === 'meeting' ? 'users' : ($activity['activity_type'] === 'call' ? 'phone' : ($activity['activity_type'] === 'email' ? 'envelope' : 'circle')); ?> text-blue-600 text-xs"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($activity['subject'] ?: ucfirst($activity['activity_type'])); ?></p>
                        <p class="text-xs text-gray-500"><?php echo date('d M Y', strtotime($activity['activity_date'])); ?> <?php if($activity['creator_name']): ?>by <?php echo htmlspecialchars($activity['creator_name']); ?><?php endif; ?></p>
                        <?php if($activity['description']): ?><p class="text-sm text-gray-600 mt-1"><?php echo htmlspecialchars($activity['description']); ?></p><?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <p class="text-gray-500 text-sm">No activities recorded yet.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sidebar -->
    <div class="space-y-6">

        <!-- Linked Records: what the other modules point at for this contact -->
        <?php
        $has_links = $linked_member || $linked_meetings || $linked_txns || $linked_activities
                     || $linked_programs || $linked_partner_prj || $linked_team_prj
                     || $linked_jobs || $linked_donations || $linked_skills;
        ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-link"></i> Linked Records</h3>

            <?php if ($linked_member): $lm = $linked_member[0]; ?>
            <div class="mb-4 p-3 bg-blue-50 rounded-lg">
                <p class="text-xs text-gray-500 uppercase mb-1">Membership</p>
                <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo (int)$lm['id']; ?>" class="text-sm font-medium text-blue-700 hover:underline">
                    <?php echo htmlspecialchars($lm['member_number'] ?: ('Member #' . $lm['id'])); ?>
                </a>
                <p class="text-xs text-gray-500 mt-1"><?php echo ucfirst($lm['status']); ?><?php echo $lm['date_joined'] ? ' &middot; joined ' . date('d M Y', strtotime($lm['date_joined'])) : ''; ?></p>
            </div>
            <?php endif; ?>

            <?php if ($linked_skills): ?>
            <div class="mb-4">
                <p class="text-xs text-gray-500 uppercase mb-2">Skills</p>
                <div class="flex flex-wrap gap-1">
                    <?php foreach ($linked_skills as $sk): ?>
                    <span class="px-2 py-0.5 text-xs rounded-full bg-teal-100 text-teal-700"><?php echo htmlspecialchars($sk['skill_name']); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($linked_donations): ?>
            <div class="mb-4">
                <p class="text-xs text-gray-500 uppercase mb-2">Donations</p>
                <div class="space-y-1">
                    <?php foreach ($linked_donations as $dn): ?>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600"><?php echo htmlspecialchars($dn['donation_number']); ?></span>
                        <span class="font-medium text-gray-800"><?php echo formatCurrency($dn['amount']); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($linked_txns): ?>
            <div class="mb-4">
                <p class="text-xs text-gray-500 uppercase mb-2">Finance Transactions</p>
                <div class="space-y-1">
                    <?php foreach ($linked_txns as $tx): ?>
                    <a href="<?php echo BASE_URL; ?>/finance/view.php?id=<?php echo (int)$tx['id']; ?>" class="flex justify-between text-sm hover:bg-gray-50 rounded px-1">
                        <span class="text-gray-600"><?php echo htmlspecialchars($tx['transaction_code']); ?></span>
                        <span class="font-medium <?php echo $tx['transaction_type'] === 'income' ? 'text-green-600' : 'text-red-600'; ?>"><?php echo formatCurrency($tx['amount']); ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($linked_jobs): ?>
            <div class="mb-4">
                <p class="text-xs text-gray-500 uppercase mb-2">Jobs (as customer)</p>
                <div class="space-y-1">
                    <?php foreach ($linked_jobs as $jb): ?>
                    <a href="<?php echo BASE_URL; ?>/jobs/view.php?id=<?php echo (int)$jb['id']; ?>" class="block text-sm text-gray-600 hover:text-blue-700">
                        <i class="fa-solid fa-briefcase text-xs"></i> <?php echo htmlspecialchars($jb['job_number']); ?> <span class="text-xs text-gray-400">(<?php echo ucfirst(str_replace('_', ' ', $jb['status'])); ?>)</span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($linked_meetings): ?>
            <div class="mb-4">
                <p class="text-xs text-gray-500 uppercase mb-2">Meetings</p>
                <div class="space-y-1">
                    <?php foreach ($linked_meetings as $mt): ?>
                    <a href="<?php echo BASE_URL; ?>/meetings/view.php?id=<?php echo (int)$mt['id']; ?>" class="block text-sm text-gray-600 hover:text-blue-700">
                        <i class="fa-solid fa-calendar-days text-xs"></i> <?php echo htmlspecialchars($mt['title']); ?>
                        <span class="text-xs text-gray-400"><?php echo $mt['meeting_date'] ? date('d M Y', strtotime($mt['meeting_date'])) : ''; ?></span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($linked_activities || $linked_programs): ?>
            <div class="mb-4">
                <p class="text-xs text-gray-500 uppercase mb-2">Participation</p>
                <div class="space-y-1">
                    <?php foreach ($linked_activities as $ac): ?>
                    <a href="<?php echo BASE_URL; ?>/activities/view.php?id=<?php echo (int)$ac['id']; ?>" class="block text-sm text-gray-600 hover:text-blue-700">
                        <i class="fa-solid fa-people-group text-xs"></i> <?php echo htmlspecialchars($ac['title'] ?: ('Activity #' . $ac['id'])); ?>
                    </a>
                    <?php endforeach; ?>
                    <?php foreach ($linked_programs as $pg): ?>
                    <div class="text-sm text-gray-600">
                        <i class="fa-solid fa-graduation-cap text-xs"></i> <?php echo htmlspecialchars($pg['title'] ?: ('Program #' . $pg['id'])); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($linked_partner_prj || $linked_team_prj): ?>
            <div class="mb-2">
                <p class="text-xs text-gray-500 uppercase mb-2">Projects</p>
                <div class="space-y-1">
                    <?php foreach ($linked_partner_prj as $pj): ?>
                    <a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo (int)$pj['id']; ?>" class="block text-sm text-gray-600 hover:text-blue-700">
                        <i class="fa-solid fa-handshake text-xs"></i> <?php echo htmlspecialchars($pj['title'] ?: $pj['project_code']); ?> <span class="text-xs text-gray-400">(partner)</span>
                    </a>
                    <?php endforeach; ?>
                    <?php foreach ($linked_team_prj as $pj): ?>
                    <a href="<?php echo BASE_URL; ?>/projects/view.php?id=<?php echo (int)$pj['id']; ?>" class="block text-sm text-gray-600 hover:text-blue-700">
                        <i class="fa-solid fa-user-group text-xs"></i> <?php echo htmlspecialchars($pj['title']); ?> <span class="text-xs text-gray-400">(team<?php echo $pj['role'] ? ': ' . htmlspecialchars($pj['role']) : ''; ?>)</span>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!$has_links): ?>
            <p class="text-gray-500 text-sm">Nothing linked to this contact yet. Finance transactions, meetings, activities, training, jobs, donations and project partners all appear here once they reference it.</p>
            <?php endif; ?>

        </div>

        <!-- Quick Info -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-clipboard-list"></i> Quick Info</h3>
            <div class="space-y-3">
                <div class="flex justify-between"><span class="text-sm text-gray-500">Priority</span><span class="text-sm font-medium <?php echo $contact['priority'] === 'strategic' ? 'text-purple-600' : ($contact['priority'] === 'high' ? 'text-red-600' : 'text-gray-800'); ?>"><?php echo ucfirst($contact['priority']); ?></span></div>
                <?php if($contact['join_date']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Join Date</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($contact['join_date'])); ?></span></div><?php endif; ?>
                <?php if($contact['exit_date']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Exit Date</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($contact['exit_date'])); ?></span></div><?php endif; ?>
                <div class="flex justify-between"><span class="text-sm text-gray-500">Created</span><span class="text-sm text-gray-800"><?php echo date('d M Y', strtotime($contact['created_at'])); ?></span></div>
                <?php if($contact['creator_name']): ?><div class="flex justify-between"><span class="text-sm text-gray-500">Created By</span><span class="text-sm text-gray-800"><?php echo htmlspecialchars($contact['creator_name']); ?></span></div><?php endif; ?>
            </div>
        </div>

        <!-- Emergency Contact -->
        <?php if($contact['emergency_contact_name'] || $contact['emergency_contact_phone']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-phone-alt"></i> Emergency Contact</h3>
            <?php if($contact['emergency_contact_name']): ?><p class="text-sm text-gray-800 mb-1"><?php echo htmlspecialchars($contact['emergency_contact_name']); ?></p><?php endif; ?>
            <?php if($contact['emergency_contact_relation']): ?><p class="text-xs text-gray-500 mb-2"><?php echo htmlspecialchars($contact['emergency_contact_relation']); ?></p><?php endif; ?>
            <?php if($contact['emergency_contact_phone']): ?><p class="text-sm text-blue-600"><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($contact['emergency_contact_phone']); ?></p><?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- Related Contacts -->
        <?php if($relationship_result->num_rows > 0): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-link"></i> Related Contacts</h3>
            <div class="space-y-2">
                <?php while($rel = $relationship_result->fetch_assoc()): ?>
                <a href="<?php echo BASE_URL; ?>/contacts/view.php?id=<?php echo $rel['related_contact_id']; ?>" class="block p-2 bg-gray-50 rounded-lg hover:bg-gray-100">
                    <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($rel['organization_name'] ?: ($rel['contact_first_name'] . ' ' . $rel['contact_last_name'])); ?></p>
                    <p class="text-xs text-gray-500"><?php echo ucfirst($rel['relationship_type']); ?> - <?php echo ucfirst($rel['contact_type']); ?></p>
                </a>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Notes -->
        <?php if($contact['notes']): ?>
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4"><i class="fa-solid fa-sticky-note"></i> Notes</h3>
            <p class="text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($contact['notes'])); ?></p>
        </div>
        <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
renderPage('View Contact', htmlspecialchars($contact['organization_name'] ?: ($contact['contact_first_name'] . ' ' . $contact['contact_last_name'])), $content);