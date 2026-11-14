<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/grants/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM grants WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$grant = $stmt->get_result()->fetch_assoc();

if (!$grant) {
    $_SESSION['flash_message'] = "Grant not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/grants/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $funder_name = sanitize($_POST['funder_name'] ?? '');
    $grant_type = sanitize($_POST['grant_type'] ?? 'other');
    $amount_requested = floatval($_POST['amount_requested'] ?? 0);
    $amount_awarded = floatval($_POST['amount_awarded'] ?? 0);
    $status = sanitize($_POST['status'] ?? 'researching');
    $priority = sanitize($_POST['priority'] ?? 'medium');
    $notes = sanitize($_POST['notes'] ?? '');
    
    if (empty($title)) $errors[] = 'Title is required';
    if (empty($funder_name)) $errors[] = 'Funder name is required';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE grants SET title=?, funder_name=?, grant_type=?, amount_requested=?, amount_awarded=?, status=?, priority=?, notes=? WHERE id=?");
        $stmt->bind_param("sssdddssi", $title, $funder_name, $grant_type, $amount_requested, $amount_awarded, $status, $priority, $notes, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Grant updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/grants/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating grant';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); 
?>
<div class="mb-6">
    <a href="<?php echo BASE_URL; ?>/grants/view.php?id=<?php echo $id; ?>" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-4"><i class="fa-solid fa-pencil"></i> Edit Grant</h1>
</div>
<?php if (!empty($errors)): ?>
<div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6"><ul class="text-red-600"><?php foreach ($errors as $error): ?><li><?php echo $error; ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<form method="POST" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" value="<?php echo htmlspecialchars($grant['title'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Funder Name *</label><input type="text" name="funder_name" value="<?php echo htmlspecialchars($grant['funder_name'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Grant Type</label><select name="grant_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="government" <?php echo $grant['grant_type']==='government'?'selected':''; ?>>Government</option><option value="foundation" <?php echo $grant['grant_type']==='foundation'?'selected':''; ?>>Foundation</option><option value="corporate" <?php echo $grant['grant_type']==='corporate'?'selected':''; ?>>Corporate</option></select></div>
        </div>
        <div class="space-y-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Amount Requested</label><input type="number" step="0.01" name="amount_requested" value="<?php echo htmlspecialchars($grant['amount_requested'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Amount Awarded</label><input type="number" step="0.01" name="amount_awarded" value="<?php echo htmlspecialchars($grant['amount_awarded'] ?? ''); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg"><option value="researching" <?php echo $grant['status']==='researching'?'selected':''; ?>>Researching</option><option value="active" <?php echo $grant['status']==='active'?'selected':''; ?>>Active</option><option value="completed" <?php echo $grant['status']==='completed'?'selected':''; ?>>Completed</option><option value="rejected" <?php echo $grant['status']==='rejected'?'selected':''; ?>>Rejected</option></select></div>
        </div>
    </div>
    <div class="mt-6 flex gap-4">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-save"></i> Update</button>
        <a href="<?php echo BASE_URL; ?>/grants/view.php?id=<?php echo $id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg">Cancel</a>
    </div>
</form>
<?php
$content = ob_get_clean();
renderPage('Edit Grant', 'Edit grant details', $content);
?>