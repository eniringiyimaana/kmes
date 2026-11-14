<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('members.create');

$db = Database::getInstance();
$error = '';
$success = '';

// Get membership categories for dropdown
$categories_sql = "SELECT id, category_name FROM membership_categories WHERE is_active = 1 ORDER BY category_name";
$categories = $db->query($categories_sql);

// Get skills for multi-select (schema: skill_name, description, skill_type, is_active)
$skills_sql = "SELECT id, skill_name, description, skill_type FROM skills WHERE is_active = 1 ORDER BY skill_type, skill_name";
$skills = $db->query($skills_sql);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Debug - log the token
    error_log("POST CSRF Token: " . ($_POST['csrf_token'] ?? 'NOT SET'));
    error_log("Session CSRF Token: " . ($_SESSION['csrf_token'] ?? 'NOT SET'));
    
    // Validate CSRF token
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        die('CSRF validation failed. Please refresh the page and try again.');
    }
    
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
    $category_id = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
        $status = sanitize($_POST['status'] ?? 'pending');
    $date_joined = sanitize($_POST['date_joined'] ?? date('Y-m-d'));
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
    if (empty($date_joined)) $errors[] = 'Join date is required';
    if (empty($category_id)) $errors[] = 'Membership Category is required';
    
    // Check for duplicate phone/email
    if ($phone) {
        $check_sql = "SELECT id FROM members WHERE phone = ?";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->bind_param("s", $phone);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $errors[] = 'Phone number already exists in the system';
        }
    }
    
    if ($email) {
        $check_sql = "SELECT id FROM members WHERE email = ?";
        $check_stmt = $db->prepare($check_sql);
        $check_stmt->bind_param("s", $email);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists in the system';
        }
    }
    
    // Handle photo upload
    $photo_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = BASE_PATH . '/uploads/photos/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
            $photo_path = 'uploads/photos/' . $filename;
        } else {
            $errors[] = 'Photo upload failed';
        }
    }
    
    if (empty($errors)) {
        $member_number = generateMemberNumber();
        
        $db->beginTransaction();
        
        try {
            $sql = "INSERT INTO members (
                member_number, first_name, last_name, other_name, date_of_birth, gender,
                phone, alternate_phone, email, village, parish, sub_county, district,
                education, occupation, previous_experience, business_interests,
                category_id, status, date_joined, photo, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $db->prepare($sql);
            $created_by = $auth->getUserId();
            
            $stmt->bind_param(
                "sssssssssssssssssssssi",
                $member_number,
                $first_name,
                $last_name,
                $other_name,
                $date_of_birth,
                $gender,
                $phone,
                $alternate_phone,
                $email,
                $village,
                $parish,
                $sub_county,
                $district,
                $education,
                $occupation,
                $previous_experience,
                $business_interests,
                $category_id,
                $status,
                $date_joined,
                $photo_path,
                $created_by
            );
            $stmt->execute();
            $member_id = $db->lastInsertId();

            // Link the member to the unified contacts registry, so the
            // contact-aware modules (finance, meetings, activities, jobs,
            // donations, project partners) can see them. No-op if the
            // migration has not been run yet.
            syncMemberToContact($member_id);

            // Insert skills
            if (!empty($selected_skills)) {
                $skill_sql = "INSERT INTO member_skills (member_id, skill_id, created_at) VALUES (?, ?, NOW())";
                $skill_stmt = $db->prepare($skill_sql);
                foreach ($selected_skills as $skill_id) {
                    $skill_stmt->bind_param("ii", $member_id, $skill_id);
                    $skill_stmt->execute();
                }
            }
            
            // Create savings account
            $account_number = 'SAV-' . date('Y') . '-' . str_pad($member_id, 6, '0', STR_PAD_LEFT);
            $account_sql = "INSERT INTO savings_accounts (
                member_id, account_number, account_name, opening_balance, current_balance, opened_date, created_by
            ) VALUES (?, ?, ?, 0, 0, ?, ?)";
            $account_stmt = $db->prepare($account_sql);
            $account_name = $first_name . ' ' . $last_name;
            $account_created_by = $auth->getUserId();
            $account_stmt->bind_param("isssi", $member_id, $account_number, $account_name, $date_joined, $account_created_by);
            $account_stmt->execute();
            
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'created_member', 'members', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $new_values = json_encode(['member_number' => $member_number, 'name' => $first_name . ' ' . $last_name]);
            $audit_user_id = $auth->getUserId();
            $audit_ip = $_SERVER['REMOTE_ADDR'] ?? null;
            $audit_stmt->bind_param("iiss", $audit_user_id, $member_id, $new_values, $audit_ip);
            $audit_stmt->execute();
            
            $db->commit();
            
            $success = "Member <strong>$first_name $last_name</strong> has been created successfully! Member Number: <strong>$member_number</strong>";
            
            // Clear form data
            $_POST = [];
            
            // Generate new CSRF token for next submission
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            
        } catch (Exception $e) {
            $db->rollback();
            $errors[] = 'Database error: ' . $e->getMessage();
            error_log("Member creation error: " . $e->getMessage());
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}

// Generate CSRF token for the form
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/members/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-plus"></i> Add New Member</h1>
            <p class="text-gray-500 text-sm">Register a new member in the KYEDI system</p>
        </div>
    </div>
</div>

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

<form method="POST" enctype="multipart/form-data" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <!-- Personal Information -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Personal Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">First Name *</label>
            <input type="text" name="first_name" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Last Name *</label>
            <input type="text" name="last_name" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Other Name</label>
            <input type="text" name="other_name" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['other_name'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Date of Birth</label>
            <input type="date" name="date_of_birth" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-control">
                <option value="">Select Gender</option>
                <option value="male" <?php echo ($_POST['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                <option value="female" <?php echo ($_POST['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                <option value="other" <?php echo ($_POST['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Photo</label>
            <input type="file" name="photo" accept="image/*" class="form-control">
            <p class="text-xs text-gray-500 mt-1">Max size: 10MB. JPEG, PNG, GIF</p>
        </div>
    </div>
    
    <!-- Contact Information -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Contact Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Phone Number *</label>
            <input type="tel" name="phone" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Alternate Phone</label>
            <input type="tel" name="alternate_phone" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['alternate_phone'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control"
               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
    </div>
    
    <!-- Location -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Location</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Village</label>
            <input type="text" name="village" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['village'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Parish</label>
            <input type="text" name="parish" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['parish'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Sub-county</label>
            <input type="text" name="sub_county" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['sub_county'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">District</label>
            <input type="text" name="district" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>">
        </div>
    </div>
    
    <!-- Background -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Background</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Education</label>
            <input type="text" name="education" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['education'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <label class="form-label">Occupation</label>
            <input type="text" name="occupation" class="form-control"
                   value="<?php echo htmlspecialchars($_POST['occupation'] ?? ''); ?>">
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Previous Experience</label>
        <textarea name="previous_experience" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['previous_experience'] ?? ''); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Business Interests</label>
        <textarea name="business_interests" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['business_interests'] ?? ''); ?></textarea>
    </div>
    
    <!-- Membership Details -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Membership Details</h2>
    
        <div class="form-row">
        <div class="form-group">
            <label class="form-label">Membership Category</label>
            <select name="category_id" class="form-control" required>
                <option value="">Select Category</option>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>" 
                        <?php echo ((int)($_POST['category_id'] ?? 0)) === $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="pending" <?php echo ($_POST['status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="active" <?php echo ($_POST['status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="suspended" <?php echo ($_POST['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
                <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Date Joined *</label>
        <input type="date" name="date_joined" class="form-control"
               value="<?php echo htmlspecialchars($_POST['date_joined'] ?? date('Y-m-d')); ?>" required>
    </div>
    
    <!-- Skills -->
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">Skills</h2>
    
    <div class="form-group">
        <label class="form-label">Select Skills</label>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-2 p-3 border border-gray-200 rounded-lg">
            <?php 
            $skills->data_seek(0);
            while ($skill = $skills->fetch_assoc()): 
                $skill_id = (string)$skill['id'];
                $checked = isset($_POST['skills']) && in_array($skill_id, $_POST['skills']);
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
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Save Member
        </button>
        <a href="<?php echo BASE_URL; ?>/members/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Add New Member', 'Register a new member in the KYEDI system', $content);
?>