<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('leadership.edit');

$db = Database::getInstance();
$committee_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$committee_id) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Get committee data
$sql = "SELECT * FROM committees WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $committee_id);
$stmt->execute();
$committee = $stmt->get_result()->fetch_assoc();

if (!$committee) {
    header('Location: ' . BASE_URL . '/leadership/committees.php');
    exit;
}

// Get members for chairperson dropdown
$members = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number FROM members WHERE status = 'active' ORDER BY first_name");

$committee_types = ['standing', 'ad_hoc', 'executive', 'advisory'];
$meeting_frequencies = ['weekly', 'biweekly', 'monthly', 'quarterly', 'annually', 'as_needed'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $committee_key = sanitize(strtolower(str_replace(' ', '_', $_POST['committee_key'] ?? '')));
    $committee_name = sanitize($_POST['committee_name'] ?? '');
    $committee_type = sanitize($_POST['committee_type'] ?? 'standing');
    $description = sanitize($_POST['description'] ?? '');
    $mandate = sanitize($_POST['mandate'] ?? '');
    $chairperson_id = (int)($_POST['chairperson_id'] ?? 0) ?: null;
    $meeting_frequency = sanitize($_POST['meeting_frequency'] ?? 'monthly');
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = [];
    if (empty($committee_key)) $errors[] = 'Committee key is required';
    if (empty($committee_name)) $errors[] = 'Committee name is required';
    
    // Check duplicates (excluding current)
    if ($committee_key && $committee_key !== $committee['committee_key']) {
        $check = $db->prepare("SELECT id FROM committees WHERE committee_key = ? AND id != ?");
        $check->bind_param("si", $committee_key, $committee_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Committee key already exists';
        }
    }
    if ($committee_name && $committee_name !== $committee['committee_name']) {
        $check = $db->prepare("SELECT id FROM committees WHERE committee_name = ? AND id != ?");
        $check->bind_param("si", $committee_name, $committee_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'Committee name already exists';
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE committees SET 
                committee_key = ?, committee_name = ?, committee_type = ?,
                description = ?, mandate = ?, chairperson_id = ?,
                meeting_frequency = ?, is_active = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->bind_param(
            "sssssssii",
            $committee_key, $committee_name, $committee_type,
            $description, $mandate, $chairperson_id,
            $meeting_frequency, $is_active,
            $committee_id
        );
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Committee <strong>$committee_name</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/leadership/committees.php');
            exit;
        } else {
            $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/leadership/committees.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Committee</h1>
            <p class="text-gray-500 text-sm">Update committee details</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Committee Key *</label>
            <input type="text" name="committee_key" class="form-control" 
                   value="<?php echo htmlspecialchars($committee['committee_key']); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Committee Name *</label>
            <input type="text" name="committee_name" class="form-control" 
                   value="<?php echo htmlspecialchars($committee['committee_name']); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Committee Type</label>
            <select name="committee_type" class="form-control">
                <?php foreach ($committee_types as $type): ?>
                <option value="<?php echo $type; ?>" <?php echo $committee['committee_type'] === $type ? 'selected' : ''; ?>>
                    <?php echo ucfirst(str_replace('_', ' ', $type)); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Meeting Frequency</label>
            <select name="meeting_frequency" class="form-control">
                <?php foreach ($meeting_frequencies as $freq): ?>
                <option value="<?php echo $freq; ?>" <?php echo $committee['meeting_frequency'] === $freq ? 'selected' : ''; ?>>
                    <?php echo ucfirst(str_replace('_', ' ', $freq)); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Chairperson</label>
        <select name="chairperson_id" class="form-control">
            <option value="0">Select Chairperson</option>
            <?php while ($m = $members->fetch_assoc()): ?>
            <option value="<?php echo $m['id']; ?>" <?php echo (int)$committee['chairperson_id'] === $m['id'] ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="2" class="form-control"><?php echo htmlspecialchars($committee['description']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="form-label">Mandate / Terms of Reference</label>
        <textarea name="mandate" rows="3" class="form-control"><?php echo htmlspecialchars($committee['mandate']); ?></textarea>
    </div>
    
    <div class="form-group">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" <?php echo $committee['is_active'] ? 'checked' : ''; ?>>
            <span class="text-sm text-gray-700">Active</span>
        </label>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Committee
        </button>
        <a href="<?php echo BASE_URL; ?>/leadership/committees.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
</style>

<?php
$content = ob_get_clean();
renderPage('Edit Committee', 'Update committee details', $content);
?>