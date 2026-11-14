<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

// Access control: modern contacts.* keys, the legacy keys (view_contacts /
// manage_contacts) and the members.* fallback this module has always used, so
// existing Manager/Staff access is preserved.
if (!$auth->hasAnyPermission(['contacts.view', 'view_contacts', 'manage_contacts', 'members.view'])) {
    $auth->requirePermission('contacts.view'); // renders the standard 403 page
}

$table_check = $db->query("SHOW TABLES LIKE 'contacts'");
$table_exists = $table_check && $table_check->num_rows > 0;

// NOTE: deleting happens in contacts/delete.php (POST + CSRF + permission check).

$search = sanitize($_GET['search'] ?? '');
$status = sanitize($_GET['status'] ?? '');
$contact_type = sanitize($_GET['contact_type'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$where_conditions = [];
$params = [];
$types = '';

if ($search) {
    $where_conditions[] = "(c.contact_code LIKE ? OR c.organization_name LIKE ? OR c.contact_first_name LIKE ? OR c.contact_last_name LIKE ? OR c.email LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param, $search_param]);
    $types .= 'sssss';
}

if ($status) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status;
    $types .= 's';
}

if ($contact_type) {
    $where_conditions[] = "c.contact_type = ?";
    $params[] = $contact_type;
    $types .= 's';
}

$where = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$count_sql = "SELECT COUNT(*) as total FROM contacts c $where";
$count_stmt = $db->prepare($count_sql);
if ($params) { $count_stmt->bind_param($types, ...$params); }
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total / $limit);

$contacts = null;
if ($table_exists) {
    $sql = "SELECT c.*, CONCAT(u.first_name, ' ', u.last_name) as creator_name 
            FROM contacts c 
            LEFT JOIN users u ON c.created_by = u.id 
            $where 
            ORDER BY c.created_at DESC 
            LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types .= 'ii';
    
    $stmt = $db->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $contacts = $stmt->get_result();
}

$total_contacts = 0;
$active_contacts = 0;
$type_counts = [];

if ($table_exists) {
    $total_contacts = getCount('contacts');
    $active_contacts = getCount('contacts', "status = 'active'");
    
    $type_result = $db->query("SELECT contact_type, COUNT(*) as count FROM contacts GROUP BY contact_type");
    while ($row = $type_result->fetch_assoc()) {
        $type_counts[$row['contact_type']] = $row['count'];
    }
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_create = $auth->hasAnyPermission(['contacts.create', 'manage_contacts', 'members.create']);
$can_edit = $auth->hasAnyPermission(['contacts.edit', 'manage_contacts', 'members.edit']);
$can_delete = $auth->hasAnyPermission(['contacts.delete', 'manage_contacts', 'members.delete']);

// Get contact types for filter (excluding formal members - managed in Members module)
$contact_types = $db->query("SELECT * FROM contact_types WHERE is_active = 1 AND type_code != 'member' ORDER BY display_order");

ob_start(); 
?>
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-users"></i> Contacts</h1>
            <p class="text-gray-500 text-sm">Manage external contacts: donors, partners, customers, beneficiaries, and volunteers. Formal members are managed in Members module.</p>
        </div>
        <?php if ($can_create): ?>
        <a href="<?php echo BASE_URL; ?>/contacts/add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
            <i class="fa-solid fa-plus-circle"></i> Add Contact
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-4 mb-6">
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-blue-100 flex items-center justify-center"><i class="fa-solid fa-users text-blue-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $total_contacts; ?></p><p class="text-xs text-gray-500">Total</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-green-100 flex items-center justify-center"><i class="fa-solid fa-user-tie text-green-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['donor'] ?? 0; ?></p><p class="text-xs text-gray-500">Donors</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center"><i class="fa-solid fa-handshake text-purple-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['partner'] ?? 0; ?></p><p class="text-xs text-gray-500">Partners</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-orange-100 flex items-center justify-center"><i class="fa-solid fa-shopping-cart text-orange-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['customer'] ?? 0; ?></p><p class="text-xs text-gray-500">Customers</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-pink-100 flex items-center justify-center"><i class="fa-solid fa-heart text-pink-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['beneficiary'] ?? 0; ?></p><p class="text-xs text-gray-500">Beneficiaries</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-teal-100 flex items-center justify-center"><i class="fa-solid fa-hand-holding-heart text-teal-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $type_counts['volunteer'] ?? 0; ?></p><p class="text-xs text-gray-500">Volunteers</p></div></div></div>
    <div class="stat-card"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center"><i class="fa-solid fa-check-circle text-gray-600"></i></div><div><p class="text-2xl font-bold text-gray-800"><?php echo $active_contacts; ?></p><p class="text-xs text-gray-500">Active</p></div></div></div>
</div>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="search" placeholder="Search by code, name, or email..." value="<?php echo htmlspecialchars($search); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <select name="contact_type" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Types</option>
            <?php while ($type = $contact_types->fetch_assoc()): ?>
            <option value="<?php echo $type['type_code']; ?>" <?php echo $contact_type === $type['type_code'] ? 'selected' : ''; ?>><?php echo $type['type_name']; ?></option>
            <?php endwhile; ?>
        </select>
        <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg">
            <option value="">All Status</option>
            <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
            <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            <option value="prospect" <?php echo $status === 'prospect' ? 'selected' : ''; ?>>Prospect</option>
            <option value="former" <?php echo $status === 'former' ? 'selected' : ''; ?>>Former</option>
            <option value="suspended" <?php echo $status === 'suspended' ? 'selected' : ''; ?>>Suspended</option>
        </select>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-filter"></i> Filter</button>
        <a href="<?php echo BASE_URL; ?>/contacts/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Contacts Table -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Phone</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (!$table_exists): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-database text-4xl block mb-2 text-gray-300"></i>Contacts table not set up yet. Run the migration first.</td></tr>
                <?php elseif (!$contacts || $contacts->num_rows === 0): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-users text-4xl block mb-2 text-gray-300"></i>No contacts found.</td></tr>
                <?php else: ?>
                <?php while ($contact = $contacts->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($contact['contact_code']); ?></td>
                    <td class="px-4 py-3">
                        <div>
                            <p class="font-medium text-gray-800">
                                <?php echo htmlspecialchars($contact['organization_name'] ?: ($contact['contact_first_name'] . ' ' . $contact['contact_last_name'])); ?>
                            </p>
                            <?php if($contact['district']): ?>
                            <p class="text-xs text-gray-400"><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($contact['district']); ?></p>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-1 text-xs rounded-full <?php 
                            echo $contact['contact_type'] === 'donor' ? 'bg-green-100 text-green-600' : 
                                ($contact['contact_type'] === 'partner' ? 'bg-purple-100 text-purple-600' : 
                                ($contact['contact_type'] === 'customer' ? 'bg-orange-100 text-orange-600' : 
                                ($contact['contact_type'] === 'beneficiary' ? 'bg-pink-100 text-pink-600' : 
                                ($contact['contact_type'] === 'volunteer' ? 'bg-teal-100 text-teal-600' : 'bg-gray-100 text-gray-600')))); 
                        ?>"><?php echo ucfirst($contact['contact_type']); ?></span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($contact['email'] ?? '-'); ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($contact['phone'] ?? '-'); ?></td>
                    <td class="px-4 py-3"><span class="px-2 py-1 text-xs rounded-full <?php echo $contact['status'] === 'active' ? 'bg-green-100 text-green-600' : ($contact['status'] === 'inactive' ? 'bg-gray-100 text-gray-600' : 'bg-yellow-100 text-yellow-600'); ?>"><?php echo ucfirst($contact['status']); ?></span></td>
                    <td class="px-4 py-3 text-center"><div class="flex justify-center gap-2"><a href="<?php echo BASE_URL; ?>/contacts/view.php?id=<?php echo $contact['id']; ?>" class="text-blue-600 hover:text-blue-800 p-1" title="View"><i class="fa-regular fa-eye"></i></a><?php if ($can_edit): ?><a href="<?php echo BASE_URL; ?>/contacts/edit.php?id=<?php echo $contact['id']; ?>" class="text-green-600 hover:text-green-800 p-1" title="Edit"><i class="fa-solid fa-pencil"></i></a><?php endif; ?><?php if ($can_delete): ?><form method="POST" action="<?php echo BASE_URL; ?>/contacts/delete.php" class="inline" onsubmit="return confirm('Delete this contact? This cannot be undone.');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>"><button type="submit" class="text-red-600 hover:text-red-800 p-1" title="Delete"><i class="fa-solid fa-trash-can"></i></button></form><?php endif; ?></div></td>
                </tr>
                <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Contacts', 'Manage all contacts', $content);