<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('training.view');

$db = Database::getInstance();
$session_id = (int)($_GET['id'] ?? 0);

if (!$session_id) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get session details with course info
$sql = "SELECT ts.*, 
               tc.course_name, tc.course_code,
               CONCAT(u.first_name, ' ', u.last_name) as created_by_name
        FROM training_sessions ts
        JOIN training_courses tc ON ts.course_id = tc.id
        LEFT JOIN users u ON ts.created_by = u.id
        WHERE ts.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $session_id);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc();

if (!$session) {
    header('Location: ' . BASE_URL . '/training/index.php');
    exit;
}

// Get registrations
$registrations_sql = "SELECT tr.*, 
                             CONCAT(m.first_name, ' ', m.last_name) as member_name,
                             m.member_number, m.phone, m.email,
                             m.photo
                      FROM training_registrations tr
                      LEFT JOIN members m ON tr.member_id = m.id
                      WHERE tr.session_id = ?
                      ORDER BY tr.registration_date DESC";
$registrations_stmt = $db->prepare($registrations_sql);
$registrations_stmt->bind_param("i", $session_id);
$registrations_stmt->execute();
$registrations = $registrations_stmt->get_result();

// Get available members (not registered)
$available_members_sql = "SELECT m.id, m.member_number, 
                                 CONCAT(m.first_name, ' ', m.last_name) as member_name,
                                 m.phone
                          FROM members m
                          WHERE m.status = 'active'
                          AND m.id NOT IN (
                              SELECT member_id FROM training_registrations WHERE session_id = ?
                          )
                          ORDER BY m.first_name ASC";
$available_stmt = $db->prepare($available_members_sql);
$available_stmt->bind_param("i", $session_id);
$available_stmt->execute();
$available_members = $available_stmt->get_result();

// Stats
$registered_count = getCount('training_registrations', "session_id = $session_id");
$attended_count = getCount('training_registrations', "session_id = $session_id AND attendance_status = 'attended'");
$completed_count = getCount('training_registrations', "session_id = $session_id AND attendance_status = 'completed'");
$absent_count = getCount('training_registrations', "session_id = $session_id AND attendance_status = 'absent'");

$tab = $_GET['tab'] ?? 'registrations';

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/training/view.php?id=<?php echo $session['course_id']; ?>" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Course
    </a>
</div>

<!-- Session Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($session['session_code']); ?></span>
                <span class="text-sm text-gray-500"><?php echo htmlspecialchars($session['course_code']); ?></span>
                <?php echo getStatusBadge($session['status']); ?>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($session['course_name']); ?></h1>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-600">
                <span><i class="fa-regular fa-calendar"></i> <?php echo formatDate($session['start_date']); ?> - <?php echo formatDate($session['end_date']); ?></span>
                <?php if ($session['location']): ?>
                <span><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($session['location']); ?></span>
                <?php endif; ?>
                <?php if ($session['trainer_name']): ?>
                <span><i class="fa-solid fa-user"></i> Trainer: <?php echo htmlspecialchars($session['trainer_name']); ?></span>
                <?php endif; ?>
                <span><i class="fa-solid fa-users"></i> <?php echo $registered_count; ?> registered</span>
                <?php if ($session['capacity'] > 0): ?>
                <span class="text-gray-400">(Capacity: <?php echo $session['capacity']; ?>)</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($auth->hasPermission('training.edit') && $session['status'] !== 'completed'): ?>
            <a href="<?php echo BASE_URL; ?>/training/register.php?session_id=<?php echo $session['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i> Register Members
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('training.edit') && $session['status'] === 'ongoing'): ?>
            <a href="<?php echo BASE_URL; ?>/training/attendance.php?session_id=<?php echo $session['id']; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-clipboard-check"></i> Attendance
            </a>
            <?php endif; ?>
            <?php if ($auth->hasPermission('training.edit') && $session['status'] === 'completed'): ?>
            <a href="<?php echo BASE_URL; ?>/training/certificates.php?session_id=<?php echo $session['id']; ?>" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-certificate"></i> Certificates
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stats -->
<div class="grid grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Registered</p>
        <p class="text-2xl font-bold text-blue-600"><?php echo $registered_count; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Attended</p>
        <p class="text-2xl font-bold text-green-600"><?php echo $attended_count; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Completed</p>
        <p class="text-2xl font-bold text-yellow-600"><?php echo $completed_count; ?></p>
    </div>
    <div class="stat-card text-center">
        <p class="text-gray-500 text-sm">Absent</p>
        <p class="text-2xl font-bold text-red-600"><?php echo $absent_count; ?></p>
    </div>
</div>

<!-- Tabs -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="border-b border-gray-200 flex overflow-x-auto">
        <a href="?id=<?php echo $session['id']; ?>&tab=registrations" class="tab-btn <?php echo $tab === 'registrations' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i> Registrations (<?php echo $registered_count; ?>)
        </a>
        <?php if ($session['status'] === 'ongoing' || $session['status'] === 'completed'): ?>
        <a href="?id=<?php echo $session['id']; ?>&tab=attendance" class="tab-btn <?php echo $tab === 'attendance' ? 'active' : ''; ?>">
            <i class="fa-solid fa-clipboard-check"></i> Attendance
        </a>
        <?php endif; ?>
        <?php if ($session['status'] === 'completed'): ?>
        <a href="?id=<?php echo $session['id']; ?>&tab=certificates" class="tab-btn <?php echo $tab === 'certificates' ? 'active' : ''; ?>">
            <i class="fa-solid fa-certificate"></i> Certificates
        </a>
        <?php endif; ?>
        <a href="?id=<?php echo $session['id']; ?>&tab=details" class="tab-btn <?php echo $tab === 'details' ? 'active' : ''; ?>">
            <i class="fa-solid fa-info-circle"></i> Details
        </a>
    </div>
    
    <div class="p-6">
        <!-- Registrations Tab -->
        <?php if ($tab === 'registrations'): ?>
        <div>
            <div class="flex justify-between items-center mb-4">
                <h3 class="font-semibold text-gray-700">Registered Members</h3>
                <?php if ($auth->hasPermission('training.edit') && $session['status'] !== 'completed'): ?>
                <a href="<?php echo BASE_URL; ?>/training/register.php?session_id=<?php echo $session['id']; ?>" class="text-blue-600 hover:text-blue-800 text-sm flex items-center gap-1">
                    <i class="fa-solid fa-user-plus"></i> Register Members
                </a>
                <?php endif; ?>
            </div>
            
            <?php if ($registrations->num_rows === 0): ?>
            <p class="text-gray-500 text-center py-8">No members registered for this session yet.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member #</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Registered</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Assessment</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Certificate</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php while ($reg = $registrations->fetch_assoc()): ?>
                        <tr>
                            <td class="px-4 py-2">
                                <div class="flex items-center gap-2">
                                    <?php if ($reg['photo']): ?>
                                    <img src="<?php echo BASE_URL . '/' . htmlspecialchars($reg['photo']); ?>" class="w-8 h-8 rounded-full object-cover">
                                    <?php else: ?>
                                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">
                                        <?php echo getInitials($reg['member_name'] ?? '', ''); ?>
                                    </div>
                                    <?php endif; ?>
                                    <span class="font-medium"><?php echo htmlspecialchars($reg['member_name']); ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-2 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($reg['member_number']); ?></td>
                            <td class="px-4 py-2 text-sm text-gray-600"><?php echo formatDate($reg['registration_date']); ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($reg['attendance_status']); ?></td>
                            <td class="px-4 py-2 text-sm"><?php echo $reg['assessment_score'] ? number_format($reg['assessment_score'], 1) . '%' : '-'; ?></td>
                            <td class="px-4 py-2">
                                <?php if ($reg['certificate_issued']): ?>
                                <span class="text-green-600"><i class="fa-solid fa-check-circle"></i> Issued</span>
                                <?php if ($reg['certificate_number']): ?>
                                <span class="text-xs text-gray-400 block"><?php echo htmlspecialchars($reg['certificate_number']); ?></span>
                                <?php endif; ?>
                                <?php else: ?>
                                <span class="text-gray-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2">
                                <?php if ($auth->hasPermission('training.edit') && $session['status'] !== 'completed'): ?>
                                <button onclick="updateStatus(<?php echo $reg['id']; ?>, '<?php echo $reg['attendance_status']; ?>')" 
                                        class="text-blue-600 hover:text-blue-800 text-sm">
                                    <i class="fa-solid fa-pencil"></i>
                                </button>
                                <?php endif; ?>
                                <?php if ($auth->hasPermission('training.delete')): ?>
                                <button onclick="removeRegistration(<?php echo $reg['id']; ?>)" 
                                        class="text-red-600 hover:text-red-800 text-sm ml-2">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <!-- Attendance Tab -->
        <?php if ($tab === 'attendance'): ?>
        <div>
            <h3 class="font-semibold text-gray-700 mb-4">Attendance Records</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Member</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Assessment</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Certificate</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php 
                        $registrations->data_seek(0);
                        while ($reg = $registrations->fetch_assoc()): 
                        ?>
                        <tr>
                            <td class="px-4 py-2 font-medium"><?php echo htmlspecialchars($reg['member_name']); ?></td>
                            <td class="px-4 py-2"><?php echo getStatusBadge($reg['attendance_status']); ?></td>
                            <td class="px-4 py-2"><?php echo $reg['assessment_score'] ? number_format($reg['assessment_score'], 1) . '%' : '-'; ?></td>
                            <td class="px-4 py-2">
                                <?php if ($reg['certificate_issued']): ?>
                                <span class="text-green-600"><i class="fa-solid fa-check-circle"></i> Yes</span>
                                <?php else: ?>
                                <span class="text-gray-400">No</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Details Tab -->
        <?php if ($tab === 'details'): ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Session Information</h3>
                <div class="info-row"><span class="info-label">Session Code</span><span class="info-value font-mono"><?php echo htmlspecialchars($session['session_code']); ?></span></div>
                <div class="info-row"><span class="info-label">Course</span><span class="info-value"><?php echo htmlspecialchars($session['course_name']); ?></span></div>
                <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($session['status']); ?></span></div>
                <div class="info-row"><span class="info-label">Start Date</span><span class="info-value"><?php echo formatDate($session['start_date']); ?></span></div>
                <div class="info-row"><span class="info-label">End Date</span><span class="info-value"><?php echo formatDate($session['end_date']); ?></span></div>
                <div class="info-row"><span class="info-label">Location</span><span class="info-value"><?php echo htmlspecialchars($session['location'] ?? '-'); ?></span></div>
            </div>
            <div>
                <h3 class="font-semibold text-gray-700 mb-3">Trainer Information</h3>
                <div class="info-row"><span class="info-label">Trainer Name</span><span class="info-value"><?php echo htmlspecialchars($session['trainer_name'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Contact</span><span class="info-value"><?php echo htmlspecialchars($session['trainer_contact'] ?? '-'); ?></span></div>
                <div class="info-row"><span class="info-label">Capacity</span><span class="info-value"><?php echo $session['capacity'] > 0 ? $session['capacity'] : 'Unlimited'; ?></span></div>
                <div class="info-row"><span class="info-label">Registered</span><span class="info-value"><?php echo $registered_count; ?></span></div>
                <div class="info-row"><span class="info-label">Created</span><span class="info-value"><?php echo formatDate($session['created_at'], 'M j, Y g:i A'); ?></span></div>
            </div>
        </div>
        <?php if ($session['notes']): ?>
        <div class="mt-4 p-4 bg-gray-50 rounded-lg">
            <h4 class="font-semibold text-gray-700 mb-1">Notes</h4>
            <p class="text-gray-600"><?php echo nl2br(htmlspecialchars($session['notes'])); ?></p>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 160px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.tab-btn { padding: 10px 20px; border-bottom: 3px solid transparent; color: #6b7280; font-weight: 500; transition: all 0.2s; }
.tab-btn:hover { color: #374151; background: #f9fafb; }
.tab-btn.active { border-bottom-color: #3b82f6; color: #1e40af; background: #eff6ff; border-radius: 8px 8px 0 0; }
</style>

<script>
function updateStatus(registrationId, currentStatus) {
    const statuses = ['registered', 'attended', 'absent', 'completed'];
    const newStatus = prompt('Enter new status (registered, attended, absent, completed):', currentStatus);
    if (newStatus && statuses.includes(newStatus)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?php echo BASE_URL; ?>/training/update_registration.php';
        form.innerHTML = `
            <input type="hidden" name="registration_id" value="${registrationId}">
            <input type="hidden" name="status" value="${newStatus}">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function removeRegistration(registrationId) {
    if (confirm('Are you sure you want to remove this registration?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?php echo BASE_URL; ?>/training/remove_registration.php';
        form.innerHTML = `
            <input type="hidden" name="registration_id" value="${registrationId}">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php
$content = ob_get_clean();
renderPage('Session Details', 'View training session details', $content);
?>