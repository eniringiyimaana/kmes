<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/volunteers/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM volunteers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$volunteer = $stmt->get_result()->fetch_assoc();

if (!$volunteer) {
    $_SESSION['flash_message'] = "Volunteer not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/volunteers/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $gender = sanitize($_POST['gender'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $occupation = sanitize($_POST['occupation'] ?? '');
    $availability = sanitize($_POST['availability'] ?? 'as_needed');
    $notes = sanitize($_POST['notes'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    
    if (empty($first_name)) $errors[] = 'First name is required';
    if (empty($last_name)) $errors[] = 'Last name is required';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE volunteers SET first_name=?,last_name=?,gender=?,phone=?,email=?,occupation=?,availability=?,notes=?,status=? WHERE id=?");
        $stmt->bind_param("sssssssssi", $first_name, $last_name, $gender, $phone, $email, $occupation, $availability, $notes, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Volunteer updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/volunteers/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating volunteer';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>

<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/volunteers/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Volunteer</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Personal Information</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">First Name *</label><input type="text" name="first_name" required value="<?php echo htmlspecialchars($volunteer['first_name']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Last Name *</label><input type="text" name="last_name" required value="<?php echo htmlspecialchars($volunteer['last_name']); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Gender</label><select name="gender" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="">Select</option><option value="male" <?php echo $volunteer['gender']==='male'?'selected':''; ?>>Male</option><option value="female" <?php echo $volunteer['gender']==='female'?'selected':''; ?>>Female</option><option value="other" <?php echo $volunteer['gender']==='other'?'selected':''; ?>>Other</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Phone</label><input type="tel" name="phone" value="<?php echo htmlspecialchars($volunteer['phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Volunteer Information</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($volunteer['email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Occupation</label><input type="text" name="occupation" value="<?php echo htmlspecialchars($volunteer['occupation'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Availability</label><select name="availability" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="as_needed" <?php echo $volunteer['availability']==='as_needed'?'selected':''; ?>>As Needed</option><option value="weekdays" <?php echo $volunteer['availability']==='weekdays'?'selected':''; ?>>Weekdays</option><option value="weekends" <?php echo $volunteer['availability']==='weekends'?'selected':''; ?>>Weekends</option><option value="evenings" <?php echo $volunteer['availability']==='evenings'?'selected':''; ?>>Evenings</option><option value="full_time" <?php echo $volunteer['availability']==='full_time'?'selected':''; ?>>Full Time</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="active" <?php echo $volunteer['status']==='active'?'selected':''; ?>>Active</option><option value="inactive" <?php echo $volunteer['status']==='inactive'?'selected':''; ?>>Inactive</option><option value="alumni" <?php echo $volunteer['status']==='alumni'?'selected':''; ?>>Alumni</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($volunteer['notes'] ?? ''); ?></textarea></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button>
        <a href="<?php echo BASE_URL; ?>/volunteers/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Edit Volunteer', 'Edit volunteer details', $content);
?>