<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/helpers.php';

$auth = new Auth();
$auth->requirePermission('members.edit');

// Get the current user for sidebar/header
$user = $auth->getCurrentUser();

$db = Database::getInstance();
$member_id = (int)($_GET['id'] ?? 0);

if (!$member_id) {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

// Get member data
$sql = "SELECT * FROM members WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $member_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();

if (!$member) {
    header('Location: ' . BASE_URL . '/members/index.php');
    exit;
}

// Get categories
$categories_sql = "SELECT id, category_name FROM membership_categories WHERE is_active = 1";
$categories = $db->query($categories_sql);

// Get member's current skills
$current_skills_sql = "SELECT skill_id FROM member_skills WHERE member_id = ?";
$current_skills_stmt = $db->prepare($current_skills_sql);
$current_skills_stmt->bind_param("i", $member_id);
$current_skills_stmt->execute();
$current_skills_result = $current_skills_stmt->get_result();
$current_skills = [];
while ($row = $current_skills_result->fetch_assoc()) {
    $current_skills[] = $row['skill_id'];
}

// Get all skills (schema: skill_name, description, skill_type, is_active)
$skills_sql = "SELECT id, skill_name, description, skill_type FROM skills WHERE is_active = 1 ORDER BY skill_type, skill_name";
$skills = $db->query($skills_sql);

$error = '';
$success = '';

// Generate CSRF token for the form
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // FIX: Validate CSRF token properly
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        $error = 'CSRF validation failed. Please refresh the page and try again.';
        // Generate new token for retry
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        // Sanitize input
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $other_name = sanitize($_POST['other_name'] ?? '');
        $date_of_birth = sanitize($_POST['date_of_birth'] ?? '');
        $gender = sanitize($_POST['gender'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $alternate_phone = sanitize($_POST['alternate_phone'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $village = sanitize($_POST['village'] ?? '');
        $parish = sanitize($_POST['parish'] ?? '');
        $sub_county = sanitize($_POST['sub_county'] ?? '');
        $district = sanitize($_POST['district'] ?? '');
        $education = sanitize($_POST['education'] ?? '');
        $occupation = sanitize($_POST['occupation'] ?? '');
        $previous_experience = sanitize($_POST['previous_experience'] ?? '');
        $business_interests = sanitize($_POST['business_interests'] ?? '');
        
        // FIX: Handle category_id properly - if empty or 0, set to NULL
        $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        
        $status = sanitize($_POST['status'] ?? '');
        $selected_skills = $_POST['skills'] ?? [];

        // Optional ENUM/DATE columns must be NULL, not '' - MySQL STRICT mode
        // rejects '' ("Incorrect date value: ''" / "Data truncated for column").
        $date_of_birth = ($date_of_birth !== '') ? $date_of_birth : null;
        $gender        = ($gender !== '') ? $gender : null;

        // Validate
        $errors = [];
        if (empty($first_name)) $errors[] = 'First name is required';
        if (empty($last_name)) $errors[] = 'Last name is required';
        if (empty($phone)) $errors[] = 'Phone number is required';
        
        // Check for duplicate phone/email (excluding current member)
        if ($phone && $phone !== $member['phone']) {
            $check_sql = "SELECT id FROM members WHERE phone = ? AND id != ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("si", $phone, $member_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Phone number already exists in the system';
            }
        }
        
        if ($email && $email !== $member['email']) {
            $check_sql = "SELECT id FROM members WHERE email = ? AND id != ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("si", $email, $member_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Email already exists in the system';
            }
        }
        
        // Handle photo upload
        $photo_path = $member['photo'];
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = BASE_PATH . '/uploads/photos/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $dest = $upload_dir . $filename;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                // Delete old photo if exists
                if ($member['photo'] && file_exists(BASE_PATH . '/' . $member['photo'])) {
                    unlink(BASE_PATH . '/' . $member['photo']);
                }
                $photo_path = 'uploads/photos/' . $filename;
            } else {
                $errors[] = 'Photo upload failed';
            }
        }
        
        if (empty($errors)) {
            $db->beginTransaction();
            
            try {
                // Update member - FIXED bind_param type string
                $sql = "UPDATE members SET 
                    first_name = ?, last_name = ?, other_name = ?, date_of_birth = ?, gender = ?,
                    phone = ?, alternate_phone = ?, email = ?, village = ?, parish = ?, 
                    sub_county = ?, district = ?, education = ?, occupation = ?,
                    previous_experience = ?, business_interests = ?, category_id = ?,
                    status = ?, photo = ?, updated_by = ?
                WHERE id = ?";
                
                $stmt = $db->prepare($sql);
                
                // FIX: Type string has 19 's' and 2 'i' = 21 characters matching 21 variables
                // NOTE: bind_param requires variables (by reference) — never method calls.
                $updated_by = $auth->getUserId();
                $stmt->bind_param(
                    "sssssssssssssssssssii",
                    $first_name, $last_name, $other_name, $date_of_birth, $gender,
                    $phone, $alternate_phone, $email, $village, $parish,
                    $sub_county, $district, $education, $occupation,
                    $previous_experience, $business_interests, $category_id,
                    $status, $photo_path, $updated_by,
                    $member_id
                );
                $stmt->execute();
                
                // Update skills
                $delete_skills_sql = "DELETE FROM member_skills WHERE member_id = ?";
                $delete_stmt = $db->prepare($delete_skills_sql);
                $delete_stmt->bind_param("i", $member_id);
                $delete_stmt->execute();
                
                if (!empty($selected_skills)) {
                    $skill_sql = "INSERT INTO member_skills (member_id, skill_id) VALUES (?, ?)";
                    $skill_stmt = $db->prepare($skill_sql);
                    foreach ($selected_skills as $skill_id) {
                        $skill_stmt->bind_param("ii", $member_id, $skill_id);
                        $skill_stmt->execute();
                    }
                }
                
                // Log audit - FIXED: removed duplicate bind_param call
                $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                              VALUES (?, 'updated_member', 'members', ?, ?, ?)";
                $audit_stmt = $db->prepare($audit_sql);
                $new_values = json_encode([
                    'member_id' => $member_id,
                    'name' => $first_name . ' ' . $last_name,
                    'fields' => array_keys($_POST)
                ]);
                $audit_user_id = $auth->getUserId();
                $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $audit_stmt->bind_param("iiss", $audit_user_id, $member_id, $new_values, $audit_ip);
                $audit_stmt->execute();

                // Push the edited member details onto the linked contact row
                // (name, phone, address, status, ...).
                syncMemberToContact($member_id);

                $db->commit();
                
                $success = "Member updated successfully!";
                
                // Generate new CSRF token for next submission
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                // Refresh member data
                $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
                $stmt->bind_param("i", $member_id);
                $stmt->execute();
                $member = $stmt->get_result()->fetch_assoc();
                
            } catch (Exception $e) {
                $db->rollback();
                $error = 'Database error: ' . $e->getMessage();
                error_log("Member update error: " . $e->getMessage());
            }
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        }
    }
}

// Regenerate CSRF token for the form
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .sidebar { background: #0d2b3e; min-height: 100vh; width: 260px; position: fixed; top: 0; left: 0; overflow-y: auto; z-index: 50; }
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; background: #f1f5f9; }
        .sidebar-link { display: flex; align-items: center; padding: 10px 20px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin: 2px 8px; }
        .sidebar-link:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar-link.active { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .sidebar-link i { width: 24px; margin-right: 12px; text-align: center; }
        .sidebar-section { padding: 8px 16px; color: #64748b; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 12px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .main-content { margin-left: 0; } .mobile-toggle { display: block !important; } }
        .mobile-toggle { display: none; }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
        .form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
        .form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="container mx-auto px-4 max-w-3xl">
        <!-- Page Header -->
        <div class="flex items-center gap-4 mb-6">
            <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $member_id; ?>" class="text-gray-600 hover:text-gray-800">
                <i class="fa-solid fa-arrow-left text-xl"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Member</h1>
                <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($member['first_name'] . ' ' . $member['last_name']); ?> (#<?php echo htmlspecialchars($member['member_number']); ?>)</p>
            </div>
        </div>
        
        <!-- Alerts -->
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4">
            <i class="fa-solid fa-circle-exclamation mr-2"></i> <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4">
            <i class="fa-solid fa-circle-check mr-2"></i> <?php echo $success; ?>
        </div>
        <?php endif; ?>
        
        <!-- Form -->
        <form method="POST" enctype="multipart/form-data" class="bg-white rounded-lg border border-gray-200 p-6">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            
            <!-- Personal Information -->
            <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Personal Information</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">First Name *</label>
                    <input type="text" name="first_name" class="form-control" 
                           value="<?php echo htmlspecialchars($member['first_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Last Name *</label>
                    <input type="text" name="last_name" class="form-control"
                           value="<?php echo htmlspecialchars($member['last_name']); ?>" required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Other Name</label>
                    <input type="text" name="other_name" class="form-control"
                           value="<?php echo htmlspecialchars($member['other_name']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Date of Birth</label>
                    <input type="date" name="date_of_birth" class="form-control"
                           value="<?php echo htmlspecialchars($member['date_of_birth'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-control">
                        <option value="">Select Gender</option>
                        <option value="male" <?php echo $member['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo $member['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                        <option value="other" <?php echo $member['gender'] === 'other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Photo</label>
                    <input type="file" name="photo" accept="image/*" class="form-control">
                    <?php if ($member['photo']): ?>
                    <p class="text-xs text-gray-500 mt-1">Current photo uploaded. Choose new to replace.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Contact Information -->
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Contact Information</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="phone" class="form-control"
                           value="<?php echo htmlspecialchars($member['phone']); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Alternate Phone</label>
                    <input type="tel" name="alternate_phone" class="form-control"
                           value="<?php echo htmlspecialchars($member['alternate_phone']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?php echo htmlspecialchars($member['email']); ?>">
            </div>
            
            <!-- Location -->
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Location</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Village</label>
                    <input type="text" name="village" class="form-control"
                           value="<?php echo htmlspecialchars($member['village']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Parish</label>
                    <input type="text" name="parish" class="form-control"
                           value="<?php echo htmlspecialchars($member['parish']); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Sub-county</label>
                    <input type="text" name="sub_county" class="form-control"
                           value="<?php echo htmlspecialchars($member['sub_county']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">District</label>
                    <input type="text" name="district" class="form-control"
                           value="<?php echo htmlspecialchars($member['district']); ?>">
                </div>
            </div>
            
            <!-- Background -->
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Background</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Education</label>
                    <input type="text" name="education" class="form-control"
                           value="<?php echo htmlspecialchars($member['education']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Occupation</label>
                    <input type="text" name="occupation" class="form-control"
                           value="<?php echo htmlspecialchars($member['occupation']); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Previous Experience</label>
                <textarea name="previous_experience" rows="3" class="form-control"><?php echo htmlspecialchars($member['previous_experience']); ?></textarea>
            </div>
            
            <div class="form-group">
                <label class="form-label">Business Interests</label>
                <textarea name="business_interests" rows="3" class="form-control"><?php echo htmlspecialchars($member['business_interests']); ?></textarea>
            </div>
            
            <!-- Membership Details -->
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Membership Details</h2>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Membership Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">Select Category</option>
                        <?php 
                        $categories->data_seek(0);
                        while ($cat = $categories->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $cat['id']; ?>" 
                                <?php echo (int)$member['category_id'] === $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Leave blank to remove category</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        <option value="pending" <?php echo $member['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="active" <?php echo $member['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo $member['status'] === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                        <option value="inactive" <?php echo $member['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        <option value="exited" <?php echo $member['status'] === 'exited' ? 'selected' : ''; ?>>Exited</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Member Number</label>
                <input type="text" class="form-control bg-gray-100" value="<?php echo htmlspecialchars($member['member_number']); ?>" disabled>
                <p class="text-xs text-gray-500 mt-1">Member number is auto-generated and cannot be changed.</p>
            </div>
            
            <!-- Skills -->
            <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Skills</h2>
            
            <div class="form-group">
                <label class="form-label">Select Skills</label>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-2 p-3 border border-gray-200 rounded-lg max-h-60 overflow-y-auto">
                    <?php 
                    $skills->data_seek(0);
                    while ($skill = $skills->fetch_assoc()): 
                        $checked = in_array($skill['id'], $current_skills);
                    ?>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="skills[]" value="<?php echo $skill['id']; ?>"
                               <?php echo $checked ? 'checked' : ''; ?>>
                        <?php echo htmlspecialchars($skill['skill_name']); ?>
                        <span class="text-xs text-gray-400">(<?php echo htmlspecialchars($skill['skill_type']); ?>)</span>
                    </label>
                    <?php endwhile; ?>
                </div>
            </div>
            
            <!-- Submit -->
            <div class="flex gap-3 mt-6 pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition">
                    <i class="fa-solid fa-save"></i> Update Member
                </button>
                <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo $member_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium transition">
                    Cancel
                </a>
            </div>
        </form>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
</div>

<script>
document.getElementById('mobileToggle')?.addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});
</script>

</body>
</html>