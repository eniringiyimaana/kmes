<?php
require_once __DIR__ . '/../includes/page_start.php';
$db = Database::getInstance();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    $organization_name = sanitize($_POST['organization_name'] ?? '');
    $partner_type = sanitize($_POST['partner_type'] ?? 'other');
    $contact_first_name = sanitize($_POST['contact_first_name'] ?? '');
    $contact_last_name = sanitize($_POST['contact_last_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $sector = sanitize($_POST['sector'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');

    if (empty($organization_name)) $errors[] = 'Organization name is required';

    if (empty($errors)) {
        $count_result = $db->query("SELECT COUNT(*) as count FROM partners");
        $count = $count_result->fetch_assoc()['count'] + 1;
        $partner_number = 'PTR-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        
        $stmt = $db->prepare("INSERT INTO partners (partner_number, organization_name, partner_type, contact_first_name, contact_last_name, email, phone, sector, description, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssssi", $partner_number, $organization_name, $partner_type, $contact_first_name, $contact_last_name, $email, $phone, $sector, $description, $auth->getUserId());
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Partner created successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/partners/index.php');
            exit;
        } else {
            $errors[] = 'Error creating partner';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;
ob_start(); ?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/partners/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-plus-circle"></i> Add Partner</h1>
</div>
<?php if (!empty($errors)): ?><div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Organization Details</h3>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Organization Name *</label><input type="text" name="organization_name" required value="<?php echo htmlspecialchars($_POST['organization_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Partner Type</label><select name="partner_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="government">Government</option><option value="ngo">NGO</option><option value="private">Private</option><option value="international">International</option><option value="other">Other</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Sector</label><input type="text" name="sector" value="<?php echo htmlspecialchars($_POST['sector'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
        <div class="space-y-4">
            <h3 class="font-semibold text-gray-800 border-b pb-2">Contact Information</h3>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">First Name</label><input type="text" name="contact_first_name" value="<?php echo htmlspecialchars($_POST['contact_first_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Last Name</label><input type="text" name="contact_last_name" value="<?php echo htmlspecialchars($_POST['contact_last_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Phone</label><input type="tel" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
        </div>
    </div>
    <div class="mt-6"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea></div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Save</button>
        <a href="<?php echo BASE_URL; ?>/partners/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php $content = ob_get_clean(); renderPage('Add Partner', 'Register a new partner organization', $content); ?>