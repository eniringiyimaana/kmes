<?php
require_once __DIR__ . '/includes/page_start.php';

// Get current user data
$user = $auth->getCurrentUser();
$user_id = $auth->getUserId();

if (!$user) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$db = Database::getInstance();
$error = '';
$success = '';

// Get user details with role information - FIXED: Better join to find member
$sql = "SELECT u.*, 
               GROUP_CONCAT(r.role_name SEPARATOR ', ') as roles,
               m.id as member_id, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               m.phone as member_phone,
               m.email as member_email,
               m.photo as member_photo,
               m.date_joined as member_joined
        FROM users u
        LEFT JOIN user_roles ur ON u.id = ur.user_id
        LEFT JOIN roles r ON ur.role_id = r.id
        LEFT JOIN members m ON (u.member_id = m.id OR u.email = m.email)
        WHERE u.id = ?
        GROUP BY u.id";

$stmt = $db->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_data = $stmt->get_result()->fetch_assoc();

if (!$user_data) {
    header('Location: ' . BASE_URL . '/logout.php');
    exit;
}

// If user doesn't have a member record linked, try to find by email
if (empty($user_data['member_id']) && !empty($user_data['email'])) {
    $find_member = $db->prepare("SELECT id, first_name, last_name, photo, phone, email, date_joined, member_number FROM members WHERE email = ?");
    $find_member->bind_param("s", $user_data['email']);
    $find_member->execute();
    $member_result = $find_member->get_result()->fetch_assoc();
    if ($member_result) {
        $user_data['member_id'] = $member_result['id'];
        $user_data['member_photo'] = $member_result['photo'];
        $user_data['member_phone'] = $member_result['phone'];
        $user_data['member_email'] = $member_result['email'];
        $user_data['member_joined'] = $member_result['date_joined'];
        $user_data['member_name'] = $member_result['first_name'] . ' ' . $member_result['last_name'];
        $user_data['member_number'] = $member_result['member_number'];
        
        // Update the user record to link the member
        $update_user = $db->prepare("UPDATE users SET member_id = ? WHERE id = ?");
        $update_user->bind_param("ii", $member_result['id'], $user_id);
        $update_user->execute();
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    $submitted_token = $_POST['csrf_token'] ?? '';
    if ($submitted_token !== $_SESSION['csrf_token']) {
        $error = 'CSRF validation failed. Please refresh the page and try again.';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $first_name = sanitize($_POST['first_name'] ?? '');
        $last_name = sanitize($_POST['last_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        $errors = [];
        
        // Validate basic info
        if (empty($first_name)) $errors[] = 'First name is required';
        if (empty($last_name)) $errors[] = 'Last name is required';
        if (empty($email)) $errors[] = 'Email is required';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required';
        
        // Check if email is taken by another user
        if ($email !== $user_data['email']) {
            $check_sql = "SELECT id FROM users WHERE email = ? AND id != ?";
            $check_stmt = $db->prepare($check_sql);
            $check_stmt->bind_param("si", $email, $user_id);
            $check_stmt->execute();
            if ($check_stmt->get_result()->num_rows > 0) {
                $errors[] = 'Email already in use by another user';
            }
        }
        
        // Handle password change
        if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
            if (empty($current_password)) {
                $errors[] = 'Current password is required to change password';
            } elseif (empty($new_password)) {
                $errors[] = 'New password is required';
            } elseif (strlen($new_password) < 8) {
                $errors[] = 'New password must be at least 8 characters';
            } elseif ($new_password !== $confirm_password) {
                $errors[] = 'Passwords do not match';
            } else {
                // Verify current password
                if (!password_verify($current_password, $user_data['password_hash'])) {
                    $errors[] = 'Current password is incorrect';
                }
            }
        }
        
        // Handle photo upload
        $photo_path = $user_data['member_photo'] ?? null;
        $photo_uploaded = false;
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            
            if (!in_array($ext, $allowed)) {
                $errors[] = 'Only JPG, PNG, GIF, and WEBP images are allowed';
            } else {
                $upload_dir = BASE_PATH . '/uploads/photos/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                $dest = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    // Delete old photo if exists
                    if ($user_data['member_photo'] && file_exists(BASE_PATH . '/' . $user_data['member_photo'])) {
                        @unlink(BASE_PATH . '/' . $user_data['member_photo']);
                    }
                    $photo_path = 'uploads/photos/' . $filename;
                    $photo_uploaded = true;
                } else {
                    $errors[] = 'Failed to upload photo. Please check folder permissions.';
                }
            }
        }
        
        if (empty($errors)) {
            $db->beginTransaction();
            
            try {
                // Update user table
                $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?";
                $params = [$first_name, $last_name, $email];
                $types = "sss";
                
                // Add password update if changing
                if (!empty($new_password)) {
                    $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $sql .= ", password_hash = ?";
                    $params[] = $password_hash;
                    $types .= "s";
                }
                
                $sql .= " WHERE id = ?";
                $params[] = $user_id;
                $types .= "i";
                
                $stmt = $db->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                
                // Update or create member record
                if ($user_data['member_id']) {
                    // Update existing member
                    $member_sql = "UPDATE members SET 
                                   first_name = ?, last_name = ?, email = ?, phone = ?";
                    $member_params = [$first_name, $last_name, $email, $phone];
                    $member_types = "ssss";
                    
                    if ($photo_uploaded && $photo_path) {
                        $member_sql .= ", photo = ?";
                        $member_params[] = $photo_path;
                        $member_types .= "s";
                    }
                    
                    $member_sql .= " WHERE id = ?";
                    $member_params[] = $user_data['member_id'];
                    $member_types .= "i";
                    
                    $member_stmt = $db->prepare($member_sql);
                    $member_stmt->bind_param($member_types, ...$member_params);
                    $member_stmt->execute();
                } else {
                    // Create new member record
                    $member_number = generateMemberNumber();
                    $member_sql = "INSERT INTO members (
                        member_number, first_name, last_name, email, phone, photo, date_joined, status, created_by
                    ) VALUES (?, ?, ?, ?, ?, ?, CURDATE(), 'active', ?)";
                    $member_stmt = $db->prepare($member_sql);
                    $member_stmt->bind_param("ssssssi", $member_number, $first_name, $last_name, $email, $phone, $photo_path, $user_id);
                    $member_stmt->execute();
                    $new_member_id = $db->lastInsertId();
                    $user_data['member_id'] = $new_member_id;
                    
                    // Update user with member_id
                    $update_user = $db->prepare("UPDATE users SET member_id = ? WHERE id = ?");
                    $update_user->bind_param("ii", $new_member_id, $user_id);
                    $update_user->execute();
                }
                
                // Log audit
                $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                              VALUES (?, 'updated_profile', 'profile', ?, ?, ?)";
                $audit_stmt = $db->prepare($audit_sql);
                $new_values = json_encode([
                    'email' => $email,
                    'name' => $first_name . ' ' . $last_name,
                    'photo_updated' => $photo_uploaded
                ]);
                $audit_stmt->bind_param("iiss", $user_id, $user_id, $new_values, $_SERVER['REMOTE_ADDR']);
                $audit_stmt->execute();
                
                $db->commit();
                
                $success = "Profile updated successfully!";
                if ($photo_uploaded) {
                    $success .= " Photo updated.";
                }
                
                // Refresh user data
                $_SESSION['user_name'] = $first_name . ' ' . $last_name;
                $_SESSION['user_email'] = $email;
                if ($photo_uploaded && $photo_path) {
                    $_SESSION['user_photo'] = $photo_path;
                }
                
                // Generate new CSRF token
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                
                // Refresh data for display
                $user_data['first_name'] = $first_name;
                $user_data['last_name'] = $last_name;
                $user_data['email'] = $email;
                if ($photo_uploaded) {
                    $user_data['member_photo'] = $photo_path;
                }
                
            } catch (Exception $e) {
                $db->rollback();
                $error = 'Database error: ' . $e->getMessage();
                error_log("Profile update error: " . $e->getMessage());
            }
        }
        
        if (!empty($errors)) {
            $error = implode('<br>', $errors);
        }
    }
}

// Get CSRF token
$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

// Get user activity stats
$login_count = 0;
$last_login = $user_data['last_login'] ?? null;
$member_since = $user_data['member_joined'] ?? $user_data['created_at'] ?? null;

// Safely get login count
try {
    $login_count_result = $db->query("SELECT COUNT(*) as count FROM audit_logs WHERE user_id = $user_id AND action = 'login'");
    if ($login_count_result) {
        $login_count = $login_count_result->fetch_assoc()['count'] ?? 0;
    }
} catch (Exception $e) {
    $login_count = 0;
}

ob_start();
?>

<div class="container mx-auto px-4 py-6 max-w-5xl">
    <!-- Page Header -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-user-gear"></i> My Profile</h1>
        <p class="text-gray-500 text-sm">Manage your account settings and preferences</p>
    </div>

    <!-- Flash Messages -->
    <?php if ($error): ?>
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-3">
        <i class="fa-solid fa-circle-exclamation mt-1"></i>
        <div><?php echo $error; ?></div>
    </div>
    <?php endif; ?>

    <?php if ($success): ?>
    <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-start gap-3">
        <i class="fa-solid fa-circle-check mt-1"></i>
        <div><?php echo $success; ?></div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Sidebar - User Info -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg border border-gray-200 p-6 text-center">
                <!-- Avatar -->
                <div class="relative inline-block">
                    <?php 
                    $photo_url = $user_data['member_photo'] ?? null;
                    if ($photo_url && file_exists(BASE_PATH . '/' . $photo_url)):
                    ?>
                    <img src="<?php echo BASE_URL . '/' . htmlspecialchars($photo_url); ?>" 
                         class="w-32 h-32 rounded-full object-cover border-4 border-gray-200 mx-auto"
                         alt="Profile Photo"
                         id="profilePhoto">
                    <?php else: ?>
                    <div class="w-32 h-32 rounded-full bg-blue-600 flex items-center justify-center text-white text-4xl font-bold mx-auto border-4 border-gray-200">
                        <?php echo getInitials($user_data['first_name'] ?? 'U', $user_data['last_name'] ?? ''); ?>
                    </div>
                    <?php endif; ?>
                </div>

                <h2 class="text-xl font-bold text-gray-800 mt-4">
                    <?php echo htmlspecialchars(($user_data['first_name'] ?? '') . ' ' . ($user_data['last_name'] ?? '')); ?>
                </h2>
                
                <p class="text-gray-500 text-sm">
                    <i class="fa-regular fa-envelope"></i> <?php echo htmlspecialchars($user_data['email'] ?? ''); ?>
                </p>
                
                <?php if (!empty($user_data['member_number'])): ?>
                <p class="text-gray-500 text-sm mt-1">
                    <i class="fa-regular fa-id-card"></i> Member #<?php echo htmlspecialchars($user_data['member_number']); ?>
                </p>
                <?php endif; ?>

                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <?php 
                    $status_class = ($user_data['status'] ?? '') === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700';
                    ?>
                    <span class="px-3 py-1 text-xs rounded-full <?php echo $status_class; ?>">
                        <?php echo ucfirst($user_data['status'] ?? 'Pending'); ?>
                    </span>
                    <?php if (!empty($user_data['roles'])): ?>
                    <span class="px-3 py-1 text-xs rounded-full bg-blue-100 text-blue-700">
                        <?php echo htmlspecialchars($user_data['roles']); ?>
                    </span>
                    <?php endif; ?>
                </div>

                <div class="mt-6 pt-6 border-t border-gray-200 text-left text-sm">
                    <div class="flex justify-between py-1">
                        <span class="text-gray-500">Member Since</span>
                        <span class="text-gray-800"><?php echo $member_since ? date('M j, Y', strtotime($member_since)) : 'N/A'; ?></span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-gray-500">Last Login</span>
                        <span class="text-gray-800"><?php echo $last_login ? date('M j, Y g:i A', strtotime($last_login)) : 'Never'; ?></span>
                    </div>
                    <div class="flex justify-between py-1">
                        <span class="text-gray-500">Total Logins</span>
                        <span class="text-gray-800"><?php echo number_format($login_count); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Content - Edit Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg border border-gray-200 p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">
                    <i class="fa-solid fa-pencil"></i> Edit Profile
                </h3>

                <form method="POST" enctype="multipart/form-data" id="profileForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">

                    <!-- Personal Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="form-group">
                            <label class="form-label">First Name *</label>
                            <input type="text" name="first_name" class="form-control" 
                                   value="<?php echo htmlspecialchars($user_data['first_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name *</label>
                            <input type="text" name="last_name" class="form-control"
                                   value="<?php echo htmlspecialchars($user_data['last_name'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control"
                               value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" class="form-control"
                               value="<?php echo htmlspecialchars($user_data['member_phone'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Profile Photo</label>
                        <input type="file" name="photo" accept="image/*" class="form-control" id="photoInput">
                        <p class="text-xs text-gray-500 mt-1">Max size: 5MB. JPEG, PNG, GIF, WEBP</p>
                        <?php 
                        $photo_exists = !empty($user_data['member_photo']) && file_exists(BASE_PATH . '/' . $user_data['member_photo']);
                        if ($photo_exists): 
                        ?>
                        <p class="text-xs text-green-600 mt-1">
                            <i class="fa-solid fa-check-circle"></i> Current photo uploaded
                        </p>
                        <?php else: ?>
                        <p class="text-xs text-gray-400 mt-1">
                            <i class="fa-regular fa-image"></i> No photo uploaded
                        </p>
                        <?php endif; ?>
                        <!-- Preview -->
                        <div id="photoPreview" class="mt-2 hidden">
                            <img id="previewImage" src="#" alt="Preview" class="w-20 h-20 rounded-full object-cover border-2 border-gray-300">
                            <p class="text-xs text-gray-500 mt-1">Preview</p>
                        </div>
                    </div>

                    <!-- Change Password Section -->
                    <div class="mt-6 pt-6 border-t border-gray-200">
                        <h4 class="font-semibold text-gray-800 mb-3">
                            <i class="fa-solid fa-key"></i> Change Password
                            <span class="text-xs font-normal text-gray-500">(leave blank to keep current)</span>
                        </h4>

                        <div class="form-group">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" 
                                   placeholder="Enter current password to change it">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" 
                                       placeholder="Minimum 8 characters">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-control" 
                                       placeholder="Re-enter new password">
                            </div>
                        </div>
                        <p class="text-xs text-gray-500">Password must be at least 8 characters long.</p>
                    </div>

                    <!-- Submit -->
                    <div class="flex gap-3 mt-6 pt-4 border-t">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium transition flex items-center gap-2">
                            <i class="fa-solid fa-save"></i> Update Profile
                        </button>
                        <a href="<?php echo BASE_URL; ?>/dashboard.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium transition">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>

            <!-- Account Actions -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 mt-6">
                <h4 class="font-semibold text-gray-800 mb-3">
                    <i class="fa-solid fa-shield"></i> Account Actions
                </h4>
                <div class="flex flex-wrap gap-3">
                    <a href="<?php echo BASE_URL; ?>/logout.php" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                    <?php if (isset($auth) && $auth->hasPermission('audit_logs.view')): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/audit.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm transition flex items-center gap-2">
                        <i class="fa-solid fa-clipboard"></i> View Audit Logs
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Photo preview
document.getElementById('photoInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('photoPreview');
            const img = document.getElementById('previewImage');
            img.src = e.target.result;
            preview.classList.remove('hidden');
            
            // Also update the profile photo preview
            const profilePhoto = document.getElementById('profilePhoto');
            if (profilePhoto) {
                profilePhoto.src = e.target.result;
            }
        };
        reader.readAsDataURL(file);
    }
});
</script>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
input[type="file"].form-control { padding: 6px; }
</style>

<?php
$content = ob_get_clean();
renderPage('My Profile', 'Manage your account settings', $content);
?>