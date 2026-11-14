<?php
require_once __DIR__ . '/../includes/page_start.php';

// Only users who may edit contacts can reach this page. The Edit button is
// hidden otherwise, but the endpoint must enforce it too.
if (!$auth->hasAnyPermission(['contacts.edit', 'manage_contacts', 'members.edit'])) {
    $auth->requirePermission('contacts.edit'); // renders the standard 403 page
}

$db = Database::getInstance();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: ' . BASE_URL . '/contacts/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM contacts WHERE id = ?");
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

$contact_types = $db->query("SELECT * FROM contact_types WHERE is_active = 1 AND type_code != 'member' ORDER BY display_order");

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contact_type = sanitize($_POST['contact_type'] ?? '');
    $organization_name = sanitize($_POST['organization_name'] ?? '');
    $contact_first_name = sanitize($_POST['contact_first_name'] ?? '');
    $contact_last_name = sanitize($_POST['contact_last_name'] ?? '');
    $contact_title = sanitize($_POST['contact_title'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $phone_secondary = sanitize($_POST['phone_secondary'] ?? '');
    $website = sanitize($_POST['website'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $sub_county = sanitize($_POST['sub_county'] ?? '');
    $parish = sanitize($_POST['parish'] ?? '');
    $village = sanitize($_POST['village'] ?? '');
    $country = sanitize($_POST['country'] ?? 'Uganda');
    $sector = sanitize($_POST['sector'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $objectives = sanitize($_POST['objectives'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $date_of_birth = sanitize($_POST['date_of_birth'] ?? '');
    $gender = sanitize($_POST['gender'] ?? '');
    $national_id = sanitize($_POST['national_id'] ?? '');
    $marital_status = sanitize($_POST['marital_status'] ?? '');
    $education_level = sanitize($_POST['education_level'] ?? '');
    $occupation = sanitize($_POST['occupation'] ?? '');
    $skills = sanitize($_POST['skills'] ?? '');
    $interests = sanitize($_POST['interests'] ?? '');
    $emergency_contact_name = sanitize($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
    $emergency_contact_relation = sanitize($_POST['emergency_contact_relation'] ?? '');
    $join_date = sanitize($_POST['join_date'] ?? '');
    $exit_date = sanitize($_POST['exit_date'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');

    // Validation
    if (empty($contact_type)) {
        $errors[] = "Contact type is required.";
    }
    if (strtolower(trim($contact_type)) === 'member') {
        $errors[] = "Formal members must be managed via the Members module, not here as a contact.";
    }
    if (empty($organization_name) && empty($contact_first_name) && empty($contact_last_name)) {
        $errors[] = "Please provide either an organization name or contact person name.";
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (empty($errors)) {
        $sql = "UPDATE contacts SET 
            contact_type = ?, organization_name = ?, contact_first_name = ?, contact_last_name = ?,
            contact_title = ?, email = ?, phone = ?, phone_secondary = ?, website = ?, address = ?, district = ?,
            sub_county = ?, parish = ?, village = ?, country = ?, sector = ?, description = ?, objectives = ?,
            status = ?, priority = ?, date_of_birth = ?, gender = ?, national_id = ?, marital_status = ?,
            education_level = ?, occupation = ?, skills = ?, interests = ?, emergency_contact_name = ?,
            emergency_contact_phone = ?, emergency_contact_relation = ?, join_date = ?, exit_date = ?,
            notes = ?
            WHERE id = ?";

        $stmt = $db->prepare($sql);
        if ($stmt === false) {
            $errors[] = "Error updating contact: " . $db->getConnection()->error;
        } else {
        $gender = ($gender !== '') ? $gender : null;
        $marital_status = ($marital_status !== '') ? $marital_status : null;
        $date_of_birth = ($date_of_birth !== '') ? $date_of_birth : null;
        $join_date = ($join_date !== '') ? $join_date : null;
        $exit_date = ($exit_date !== '') ? $exit_date : null;
        // 34 string params + the trailing id. This type string previously had
        // one character too many, so every contact update threw
        // ArgumentCountError and the edit page could never save.
        $stmt->bind_param("ssssssssssssssssssssssssssssssssssi",
            $contact_type, $organization_name, $contact_first_name, $contact_last_name,
            $contact_title, $email, $phone, $phone_secondary, $website, $address, $district,
            $sub_county, $parish, $village, $country, $sector, $description, $objectives,
            $status, $priority, $date_of_birth, $gender, $national_id, $marital_status,
            $education_level, $occupation, $skills, $interests, $emergency_contact_name,
            $emergency_contact_phone, $emergency_contact_relation, $join_date, $exit_date,
            $notes, $id
        );

        try {
        if ($stmt->execute()) {
            // Log audit (previous row vs. submitted values)
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, new_values, ip_address)
                          VALUES (?, 'updated_contact', 'contacts', ?, ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $old_values = json_encode($contact);
            $new_values = json_encode([
                'contact_type'      => $contact_type,
                'organization_name' => $organization_name,
                'contact_first_name'=> $contact_first_name,
                'contact_last_name' => $contact_last_name,
                'email'             => $email,
                'phone'             => $phone,
                'district'          => $district,
                'status'            => $status,
                'priority'          => $priority,
            ]);
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;
            // bind_param takes variables by reference - never inline calls.
            $audit_user_id = $auth->getUserId();
            $audit_stmt->bind_param("iisss", $audit_user_id, $id, $old_values, $new_values, $ip);
            $audit_stmt->execute();

            $_SESSION['flash_message'] = "Contact updated successfully.";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/contacts/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = "Error updating contact: " . $stmt->error;
        }
        } catch (mysqli_sql_exception $e) {
            error_log("contacts/edit execute failed: " . $e->getMessage());
            $errors[] = "Error updating contact: " . $e->getMessage();
        }
        }
    }
} else {
    // Populate from existing contact
    $_POST = $contact;
}

ob_start();
?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/contacts/view.php?id=<?php echo $contact['id']; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Contact</a>
    </div>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-user-pencil"></i> Edit Contact</h1>
    <p class="text-gray-500 text-sm">Update contact information</p>
</div>

<?php if (!empty($errors)): ?>
<div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
    <ul class="list-disc list-inside">
        <?php foreach ($errors as $error): ?>
        <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <!-- Contact Type & Status -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Type *</label>
            <select name="contact_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select Type</option>
                <?php while ($type = $contact_types->fetch_assoc()): ?>
                <option value="<?php echo $type['type_code']; ?>" <?php echo ($_POST['contact_type'] ?? '') === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1">For formal KYEDI members use Members module.</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="active" <?php echo ($_POST['status'] ?? 'active') === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo ($_POST['status'] ?? '') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                <option value="prospect" <?php echo ($_POST['status'] ?? '') === 'prospect' ? 'selected' : ''; ?>>Prospect</option>
                <option value="former" <?php echo ($_POST['status'] ?? '') === 'former' ? 'selected' : ''; ?>>Former</option>
                <option value="suspended" <?php echo ($_POST['status'] ?? '') === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Priority</label>
            <select name="priority" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="low" <?php echo ($_POST['priority'] ?? 'medium') === 'low' ? 'selected' : ''; ?>>Low</option>
                <option value="medium" <?php echo ($_POST['priority'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                <option value="high" <?php echo ($_POST['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option>
                <option value="strategic" <?php echo ($_POST['priority'] ?? '') === 'strategic' ? 'selected' : ''; ?>>Strategic</option>
            </select>
        </div>
    </div>

    <!-- Organization / Contact Person -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Organization / Contact Person</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Organization Name</label>
            <input type="text" name="organization_name" value="<?php echo htmlspecialchars($_POST['organization_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="For organizational contacts">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Contact Title</label>
            <input type="text" name="contact_title" value="<?php echo htmlspecialchars($_POST['contact_title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg" placeholder="Mr., Mrs., Dr., etc.">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
            <input type="text" name="contact_first_name" value="<?php echo htmlspecialchars($_POST['contact_first_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
            <input type="text" name="contact_last_name" value="<?php echo htmlspecialchars($_POST['contact_last_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Contact Information -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Contact Information</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Secondary Phone</label>
            <input type="text" name="phone_secondary" value="<?php echo htmlspecialchars($_POST['phone_secondary'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Website</label>
            <input type="text" name="website" value="<?php echo htmlspecialchars($_POST['website'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Address -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Address</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Street Address</label>
            <textarea name="address" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">District</label>
            <input type="text" name="district" value="<?php echo htmlspecialchars($_POST['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Sub-County</label>
            <input type="text" name="sub_county" value="<?php echo htmlspecialchars($_POST['sub_county'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Parish</label>
            <input type="text" name="parish" value="<?php echo htmlspecialchars($_POST['parish'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Village</label>
            <input type="text" name="village" value="<?php echo htmlspecialchars($_POST['village'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Country</label>
            <input type="text" name="country" value="<?php echo htmlspecialchars($_POST['country'] ?? 'Uganda'); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Personal Details -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Personal Details</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Date of Birth</label>
            <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
            <select name="gender" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select</option>
                <option value="male" <?php echo ($_POST['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                <option value="female" <?php echo ($_POST['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                <option value="other" <?php echo ($_POST['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">National ID</label>
            <input type="text" name="national_id" value="<?php echo htmlspecialchars($_POST['national_id'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Marital Status</label>
            <select name="marital_status" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select</option>
                <option value="single" <?php echo ($_POST['marital_status'] ?? '') === 'single' ? 'selected' : ''; ?>>Single</option>
                <option value="married" <?php echo ($_POST['marital_status'] ?? '') === 'married' ? 'selected' : ''; ?>>Married</option>
                <option value="divorced" <?php echo ($_POST['marital_status'] ?? '') === 'divorced' ? 'selected' : ''; ?>>Divorced</option>
                <option value="widowed" <?php echo ($_POST['marital_status'] ?? '') === 'widowed' ? 'selected' : ''; ?>>Widowed</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Education Level</label>
            <input type="text" name="education_level" value="<?php echo htmlspecialchars($_POST['education_level'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label>
            <input type="text" name="occupation" value="<?php echo htmlspecialchars($_POST['occupation'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Additional Information -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Additional Information</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Sector</label>
            <input type="text" name="sector" value="<?php echo htmlspecialchars($_POST['sector'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Join Date</label>
            <input type="date" name="join_date" value="<?php echo htmlspecialchars($_POST['join_date'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Skills</label>
            <textarea name="skills" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['skills'] ?? ''); ?></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Interests</label>
            <textarea name="interests" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['interests'] ?? ''); ?></textarea>
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <textarea name="description" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Objectives</label>
            <textarea name="objectives" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['objectives'] ?? ''); ?></textarea>
        </div>
    </div>

    <!-- Emergency Contact -->
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Emergency Contact</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
            <input type="text" name="emergency_contact_name" value="<?php echo htmlspecialchars($_POST['emergency_contact_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
            <input type="text" name="emergency_contact_phone" value="<?php echo htmlspecialchars($_POST['emergency_contact_phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Relationship</label>
            <input type="text" name="emergency_contact_relation" value="<?php echo htmlspecialchars($_POST['emergency_contact_relation'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
    </div>

    <!-- Notes -->
    <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
        <textarea name="notes" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
    </div>

    <!-- Submit -->
    <div class="flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update Contact</button>
        <a href="<?php echo BASE_URL; ?>/contacts/view.php?id=<?php echo $contact['id']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a>
    </div>
</form>

<?php
$content = ob_get_clean();
renderPage('Edit Contact', 'Update contact information', $content);