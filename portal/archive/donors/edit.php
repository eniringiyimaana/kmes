<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/donors/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$donor = $stmt->get_result()->fetch_assoc();

if (!$donor) {
    $_SESSION['flash_message'] = "Donor not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/donors/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $organization_name = sanitize($_POST['organization_name'] ?? '');
    $contact_first_name = sanitize($_POST['contact_first_name'] ?? '');
    $contact_last_name = sanitize($_POST['contact_last_name'] ?? '');
    $donor_type = sanitize($_POST['donor_type'] ?? 'individual');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $website = sanitize($_POST['website'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    
    if (empty($contact_first_name) && empty($organization_name)) {
        $errors[] = 'Either organization name or contact name is required';
    }
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE donors SET organization_name=?, contact_first_name=?, contact_last_name=?, donor_type=?, email=?, phone=?, district=?, website=?, notes=?, status=? WHERE id=?");
        $stmt->bind_param("ssssssssssi", $organization_name, $contact_first_name, $contact_last_name, $donor_type, $email, $phone, $district, $website, $notes, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Donor updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/donors/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating donor';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/donors/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Donor</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Donor Information</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Organization Name</label><input type="text" name="organization_name" value="<?php echo htmlspecialchars($donor['organization_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Donor Type</label><select name="donor_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="individual" <?php echo $donor['donor_type']==='individual'?'selected':''; ?>>Individual</option><option value="organization" <?php echo $donor['donor_type']==='organization'?'selected':''; ?>>Organization</option><option value="government" <?php echo $donor['donor_type']==='government'?'selected':''; ?>>Government</option><option value="corporate" <?php echo $donor['donor_type']==='corporate'?'selected':''; ?>>Corporate</option><option value="ngo" <?php echo $donor['donor_type']==='ngo'?'selected':''; ?>>NGO</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Contact First Name</label><input type="text" name="contact_first_name" value="<?php echo htmlspecialchars($donor['contact_first_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Contact Last Name</label><input type="text" name="contact_last_name" value="<?php echo htmlspecialchars($donor['contact_last_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Contact Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($donor['email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Phone</label><input type="tel" name="phone" value="<?php echo htmlspecialchars($donor['phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">District</label><input type="text" name="district" value="<?php echo htmlspecialchars($donor['district'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="active" <?php echo $donor['status']==='active'?'selected':''; ?>>Active</option><option value="inactive" <?php echo $donor['status']==='inactive'?'selected':''; ?>>Inactive</option><option value="prospect" <?php echo $donor['status']==='prospect'?'selected':''; ?>>Prospect</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($donor['notes'] ?? ''); ?></textarea></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button>
        <a href="<?php echo BASE_URL; ?>/donors/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Edit Donor', 'Edit donor details', $content);
?>
ob_start(); ?>
