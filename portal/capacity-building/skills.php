<?php
/**
 * Capacity Building - Skills Register (management)
 *
 * The unified capacity building module merged training, apprenticeships and
 * skills (see db/capacity_building_unified.sql). This page is the register
 * where skills are created/edited/deactivated and awarded to contacts.
 * Awards are written to contact_skills (Contacts > Skills) and mirrored into
 * member_skills when the contact is also a registered member.
 */
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$can_create = $auth->hasPermission('skills.create');
$can_edit   = $auth->hasPermission('skills.edit');
$can_delete = $auth->hasPermission('skills.delete');
$can_award  = $can_edit || $auth->hasPermission('training.edit') || $auth->hasPermission('apprenticeships.edit');

$errors = [];
$skill_levels = ['beginner', 'intermediate', 'advanced', 'expert'];

// ------------------------------------------------------------
// POST actions
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();

    $action = sanitize($_POST['action'] ?? '');

    // ---- create -------------------------------------------------
    if ($action === 'add_skill') {
        if (!$can_create) { $auth->requirePermission('skills.create'); }

        $skill_name = sanitize($_POST['skill_name'] ?? '');
        $skill_type = sanitize($_POST['skill_type'] ?? '');
        $skill_category = sanitize($_POST['skill_category'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $category_id = (int)($_POST['category_id'] ?? 0) ?: null;

        if ($skill_name === '') { $errors[] = 'Skill name is required.'; }

        if (empty($errors)) {
            $dupe = $db->prepare("SELECT id FROM skills WHERE skill_name = ?");
            $dupe->bind_param("s", $skill_name);
            $dupe->execute();
            if ($dupe->get_result()->num_rows > 0) {
                $errors[] = "A skill named \"$skill_name\" already exists.";
            }
        }

        if (empty($errors)) {
            $sql = "INSERT INTO skills (skill_name, skill_type, skill_category, description, is_active, category_id)
                    VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssssii", $skill_name, $skill_type, $skill_category, $description, $is_active, $category_id);
            if ($stmt->execute()) {
                $new_skill_id = $db->lastInsertId();
                logCapacityAudit($db, $auth, 'created_skill', $new_skill_id, [
                    'skill_name' => $skill_name, 'skill_type' => $skill_type, 'is_active' => $is_active,
                ]);
                $_SESSION['flash_message'] = "Skill \"$skill_name\" created.";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . BASE_URL . '/capacity-building/skills.php');
                exit;
            }
            $errors[] = 'Error creating skill: ' . $stmt->error;
        }

    // ---- update -------------------------------------------------
    } elseif ($action === 'update_skill') {
        if (!$can_edit) { $auth->requirePermission('skills.edit'); }

        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $skill_name = sanitize($_POST['skill_name'] ?? '');
        $skill_type = sanitize($_POST['skill_type'] ?? '');
        $skill_category = sanitize($_POST['skill_category'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $category_id = (int)($_POST['category_id'] ?? 0) ?: null;

        if ($skill_name === '') { $errors[] = 'Skill name is required.'; }

        if (empty($errors)) {
            $dupe = $db->prepare("SELECT id FROM skills WHERE skill_name = ? AND id <> ?");
            $dupe->bind_param("si", $skill_name, $skill_id);
            $dupe->execute();
            if ($dupe->get_result()->num_rows > 0) {
                $errors[] = "Another skill is already named \"$skill_name\".";
            }
        }

        if (empty($errors)) {
            $sql = "UPDATE skills SET skill_name = ?, skill_type = ?, skill_category = ?, description = ?, is_active = ?, category_id = ?
                    WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->bind_param("ssssiii", $skill_name, $skill_type, $skill_category, $description, $is_active, $category_id, $skill_id);
            if ($stmt->execute()) {
                logCapacityAudit($db, $auth, 'updated_skill', $skill_id, [
                    'skill_name' => $skill_name, 'skill_type' => $skill_type, 'is_active' => $is_active,
                ]);
                $_SESSION['flash_message'] = "Skill \"$skill_name\" updated.";
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = 'Error updating skill: ' . $stmt->error;
                $_SESSION['flash_type'] = 'error';
            }
            header('Location: ' . BASE_URL . '/capacity-building/skills.php?skill_id=' . $skill_id);
            exit;
        }

    // ---- activate / deactivate ----------------------------------
    } elseif ($action === 'toggle_skill') {
        if (!$can_edit) { $auth->requirePermission('skills.edit'); }

        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $cur = $db->prepare("SELECT skill_name, is_active FROM skills WHERE id = ?");
        $cur->bind_param("i", $skill_id);
        $cur->execute();
        $skill = $cur->get_result()->fetch_assoc();

        if (!$skill) {
            $_SESSION['flash_message'] = 'Skill not found.';
            $_SESSION['flash_type'] = 'error';
        } else {
            $new_state = (int)$skill['is_active'] === 1 ? 0 : 1;
            $stmt = $db->prepare("UPDATE skills SET is_active = ? WHERE id = ?");
            $stmt->bind_param("ii", $new_state, $skill_id);
            $stmt->execute();
            logCapacityAudit($db, $auth, 'toggled_skill', $skill_id, [
                'skill_name' => $skill['skill_name'], 'is_active' => $new_state,
            ]);
            $_SESSION['flash_message'] = 'Skill "' . $skill['skill_name'] . '" ' . ($new_state ? 'activated' : 'deactivated') . '.';
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/capacity-building/skills.php');
        exit;

    // ---- delete -------------------------------------------------
    } elseif ($action === 'delete_skill') {
        if (!$can_delete) { $auth->requirePermission('skills.delete'); }

        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $cur = $db->prepare("SELECT skill_name FROM skills WHERE id = ?");
        $cur->bind_param("i", $skill_id);
        $cur->execute();
        $skill = $cur->get_result()->fetch_assoc();

        if (!$skill) {
            $_SESSION['flash_message'] = 'Skill not found.';
            $_SESSION['flash_type'] = 'error';
        } else {
            // contact_skills / member_skills rows go with it (ON DELETE CASCADE).
            $stmt = $db->prepare("DELETE FROM skills WHERE id = ?");
            $stmt->bind_param("i", $skill_id);
            if ($stmt->execute()) {
                logCapacityAudit($db, $auth, 'deleted_skill', $skill_id, ['skill_name' => $skill['skill_name']]);
                $_SESSION['flash_message'] = 'Skill "' . $skill['skill_name'] . '" deleted.';
                $_SESSION['flash_type'] = 'success';
            } else {
                $_SESSION['flash_message'] = 'Error deleting skill: ' . $stmt->error;
                $_SESSION['flash_type'] = 'error';
            }
        }
        header('Location: ' . BASE_URL . '/capacity-building/skills.php');
        exit;

    // ---- award a skill to a contact -----------------------------
    } elseif ($action === 'award_skill') {
        if (!$can_award) { $auth->requirePermission('skills.edit'); }

        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $contact_id = (int)($_POST['contact_id'] ?? 0);
        $level = sanitize($_POST['skill_level'] ?? 'beginner');
        if (!in_array($level, $skill_levels, true)) { $level = 'beginner'; }

        if (!$skill_id || !$contact_id) {
            $errors[] = 'Select a contact to award this skill to.';
        } else {
            awardSkillToContact($db, $contact_id, $skill_id, $level);
            logCapacityAudit($db, $auth, 'awarded_skill', $skill_id, [
                'contact_id' => $contact_id, 'skill_level' => $level,
            ]);
            $_SESSION['flash_message'] = 'Skill awarded to the contact.';
            $_SESSION['flash_type'] = 'success';
        }
        header('Location: ' . BASE_URL . '/capacity-building/skills.php?skill_id=' . $skill_id);
        exit;

    // ---- remove an award ---------------------------------------
    } elseif ($action === 'remove_award') {
        if (!$can_award) { $auth->requirePermission('skills.edit'); }

        $skill_id = (int)($_POST['skill_id'] ?? 0);
        $contact_id = (int)($_POST['contact_id'] ?? 0);

        if (removeSkillFromContact($db, $contact_id, $skill_id)) {
            logCapacityAudit($db, $auth, 'removed_skill_award', $skill_id, ['contact_id' => $contact_id]);
            $_SESSION['flash_message'] = 'Skill award removed from the contact.';
            $_SESSION['flash_type'] = 'success';
        } else {
            $_SESSION['flash_message'] = 'That contact does not hold this skill.';
            $_SESSION['flash_type'] = 'error';
        }
        header('Location: ' . BASE_URL . '/capacity-building/skills.php?skill_id=' . $skill_id);
        exit;
    }
}

// ------------------------------------------------------------
// Page data
// ------------------------------------------------------------
$skill_id = (int)($_GET['skill_id'] ?? 0);
$edit_id  = (int)($_GET['edit'] ?? 0);
$q        = sanitize($_GET['q'] ?? '');
$cq       = sanitize($_GET['cq'] ?? '');

// Skill being edited (loads into the form)
$edit_skill = null;
if ($edit_id > 0) {
    $es = $db->prepare("SELECT * FROM skills WHERE id = ?");
    $es->bind_param("i", $edit_id);
    $es->execute();
    $edit_skill = $es->get_result()->fetch_assoc();
    if (!$edit_skill) {
        $errors[] = 'That skill no longer exists.';
        $edit_id = 0;
    }
}

// Optional skill_categories lookup (the table exists but is unreferenced by app code)
$categories = [];
$cat_result = $db->query("SELECT id, category_name FROM skill_categories WHERE is_active = 1 ORDER BY category_name");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) { $categories[] = $row; }
}

// Distinct values already in use, offered as suggestions in the form
$type_suggestions = [];
$type_result = $db->query("SELECT DISTINCT skill_type FROM skills WHERE skill_type IS NOT NULL AND skill_type <> '' ORDER BY skill_type");
if ($type_result) { while ($r = $type_result->fetch_assoc()) { $type_suggestions[] = $r['skill_type']; } }
$category_suggestions = [];
$csug = $db->query("SELECT DISTINCT skill_category FROM skills WHERE skill_category IS NOT NULL AND skill_category <> '' ORDER BY skill_category");
if ($csug) { while ($r = $csug->fetch_assoc()) { $category_suggestions[] = $r['skill_category']; } }

// ------------------------------------------------------------
// Stats
// ------------------------------------------------------------
$total_skills     = getCount('skills', 'is_active = 1');
$inactive_skills  = getCount('skills', 'is_active = 0');
$contact_holders  = getCount('contact_skills');
$member_holders   = getCount('member_skills');
$certified_count  = getCount('contact_skills', 'certified = 1');

// ------------------------------------------------------------
// Skills register
// ------------------------------------------------------------
$skills_sql = "SELECT s.id, s.skill_name, s.skill_category, s.skill_type, s.description, s.is_active,
                      (SELECT COUNT(*) FROM contact_skills cs WHERE cs.skill_id = s.id) AS contact_count,
                      (SELECT COUNT(*) FROM member_skills ms WHERE ms.skill_id = s.id) AS member_count
               FROM skills s";
$skills_params = [];
$skills_types = '';
if ($q !== '') {
    $skills_sql .= " WHERE s.skill_name LIKE ? OR s.skill_type LIKE ? OR s.skill_category LIKE ?";
    $like = '%' . $q . '%';
    $skills_params = [$like, $like, $like];
    $skills_types = 'sss';
}
$skills_sql .= " ORDER BY s.is_active DESC, s.skill_type, s.skill_name";

$skills_stmt = $db->prepare($skills_sql);
if ($skills_params) { $skills_stmt->bind_param($skills_types, ...$skills_params); }
$skills_stmt->execute();
$skills_result = $skills_stmt->get_result();
$skill_rows = [];
while ($row = $skills_result->fetch_assoc()) { $skill_rows[] = $row; }

$in_use_skills = 0;
foreach ($skill_rows as $row) {
    if ((int)$row['contact_count'] > 0) { $in_use_skills++; }
}

// ------------------------------------------------------------
// Holders of the selected skill (contacts, plus the member record when the
// contact is also a registered member)
// ------------------------------------------------------------
$holders = [];
$selected_skill = null;
if ($skill_id > 0) {
    $skill_stmt = $db->prepare("SELECT id, skill_name, skill_type, skill_category, is_active FROM skills WHERE id = ?");
    $skill_stmt->bind_param("i", $skill_id);
    $skill_stmt->execute();
    $selected_skill = $skill_stmt->get_result()->fetch_assoc();

    if ($selected_skill) {
        $holder_sql = "SELECT cs.id, cs.proficiency_level, cs.certified, cs.notes, cs.created_at,
                              c.id AS contact_id, c.contact_code,
                              COALESCE(NULLIF(c.organization_name, ''), CONCAT_WS(' ', NULLIF(c.contact_first_name, ''), NULLIF(c.contact_last_name, ''))) AS contact_name,
                              m.id AS member_id, m.member_number, ms.verified
                       FROM contact_skills cs
                       JOIN contacts c ON cs.contact_id = c.id
                       LEFT JOIN members m ON m.contact_id = c.id
                       LEFT JOIN member_skills ms ON ms.member_id = m.id AND ms.skill_id = cs.skill_id
                       WHERE cs.skill_id = ?
                       ORDER BY contact_name";
        $holder_stmt = $db->prepare($holder_sql);
        $holder_stmt->bind_param("i", $skill_id);
        $holder_stmt->execute();
        $holder_result = $holder_stmt->get_result();
        while ($row = $holder_result->fetch_assoc()) { $holders[] = $row; }
    } else {
        $errors[] = 'That skill no longer exists.';
        $skill_id = 0;
    }
}

// Contacts that do not hold the selected skill yet (for the award form)
$contact_list = null;
if ($selected_skill && $can_award) {
    $contact_sql = "SELECT c.id, c.contact_code, c.contact_type, c.organization_name, c.contact_first_name, c.contact_last_name
                    FROM contacts c
                    WHERE c.status = 'active'
                      AND NOT EXISTS (SELECT 1 FROM contact_skills cs WHERE cs.contact_id = c.id AND cs.skill_id = ?)";
    $contact_params = [$skill_id];
    $contact_types_str = 'i';
    if ($cq !== '') {
        $contact_sql .= " AND (c.contact_code LIKE ? OR c.organization_name LIKE ? OR c.contact_first_name LIKE ? OR c.contact_last_name LIKE ?)";
        $like = '%' . $cq . '%';
        $contact_params = array_merge($contact_params, [$like, $like, $like, $like]);
        $contact_types_str .= 'ssss';
    }
    $contact_sql .= " ORDER BY c.organization_name, c.contact_first_name, c.contact_last_name LIMIT 300";
    $contact_stmt = $db->prepare($contact_sql);
    $contact_stmt->bind_param($contact_types_str, ...$contact_params);
    $contact_stmt->execute();
    $contact_list = $contact_stmt->get_result();
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$level_colors = [
    'beginner'     => 'bg-gray-100 text-gray-600',
    'intermediate' => 'bg-blue-100 text-blue-600',
    'advanced'     => 'bg-purple-100 text-purple-600',
    'expert'       => 'bg-green-100 text-green-600',
];

// Values shown in the add/edit form (prefer what was just submitted, else the skill being edited)
$f_name = $_POST['skill_name'] ?? ($edit_skill['skill_name'] ?? '');
$f_type = $_POST['skill_type'] ?? ($edit_skill['skill_type'] ?? '');
$f_cat  = $_POST['skill_category'] ?? ($edit_skill['skill_category'] ?? '');
$f_desc = $_POST['description'] ?? ($edit_skill['description'] ?? '');
$f_cat_id = (int)($_POST['category_id'] ?? ($edit_skill['category_id'] ?? 0));
$f_active = isset($_POST['skill_name']) ? isset($_POST['is_active']) : ((int)($edit_skill['is_active'] ?? 1) === 1);

ob_start();
?>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a href="<?php echo BASE_URL; ?>/capacity-building/index.php" class="text-gray-500 hover:text-gray-700"><i class="fa-solid fa-arrow-left"></i> Back to Capacity Building</a>
            <h1 class="text-2xl font-bold text-gray-800 mt-2"><i class="fa-solid fa-lightbulb"></i> Skills Register</h1>
            <p class="text-gray-500 text-sm">Create skills, award them to contacts and track who holds what</p>
        </div>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="mb-4 p-4 rounded-lg <?php echo $flash_type === 'success' ? 'bg-green-50 border border-green-200 text-green-700' : ($flash_type === 'error' ? 'bg-red-50 border border-red-200 text-red-700' : 'bg-blue-50 border border-blue-200 text-blue-700'); ?>">
    <?php echo htmlspecialchars($flash_message); ?>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="mb-4 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
    <ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul>
</div>
<?php endif; ?>

<div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mb-6">
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $total_skills; ?></p><p class="text-xs text-gray-500">Active Skills</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $inactive_skills; ?></p><p class="text-xs text-gray-500">Inactive</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $in_use_skills; ?></p><p class="text-xs text-gray-500">Skills in Use</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $contact_holders; ?></p><p class="text-xs text-gray-500">Contact Awards</p></div>
    <div class="stat-card"><p class="text-2xl font-bold text-gray-800"><?php echo $certified_count; ?></p><p class="text-xs text-gray-500">Certified</p></div>
</div>

<?php if ($can_create || $can_edit): ?>
<!-- Add / edit skill -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">
        <i class="fa-solid <?php echo $edit_skill ? 'fa-pen-to-square' : 'fa-plus-circle'; ?>"></i>
        <?php echo $edit_skill ? 'Edit Skill: ' . htmlspecialchars($edit_skill['skill_name']) : 'Add Skill'; ?>
    </h3>

    <?php if (!$edit_skill && !$can_create): ?>
    <p class="text-gray-500 text-sm">You do not have permission to create skills.</p>
    <?php else: ?>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="<?php echo $edit_skill ? 'update_skill' : 'add_skill'; ?>">
        <?php if ($edit_skill): ?><input type="hidden" name="skill_id" value="<?php echo (int)$edit_skill['id']; ?>"><?php endif; ?>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Skill Name *</label>
            <input type="text" name="skill_name" value="<?php echo htmlspecialchars($f_name); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
            <input type="text" name="skill_type" value="<?php echo htmlspecialchars($f_type); ?>" list="skillTypeList" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            <datalist id="skillTypeList">
                <?php foreach ($type_suggestions as $t): ?><option value="<?php echo htmlspecialchars($t); ?>"></option><?php endforeach; ?>
            </datalist>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Category (text)</label>
            <input type="text" name="skill_category" value="<?php echo htmlspecialchars($f_cat); ?>" list="skillCatList" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
            <datalist id="skillCatList">
                <?php foreach ($category_suggestions as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"></option><?php endforeach; ?>
            </datalist>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Category (lookup)</label>
            <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="0">Uncategorised</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?php echo (int)$cat['id']; ?>" <?php echo $f_cat_id === (int)$cat['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat['category_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-3">
            <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
            <input type="text" name="description" value="<?php echo htmlspecialchars($f_desc); ?>" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="is_active" value="1" <?php echo $f_active ? 'checked' : ''; ?> class="w-4 h-4 text-blue-600 rounded"> Active
            </label>
        </div>
        <div class="md:col-span-4 flex gap-3">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                <i class="fa-solid fa-save"></i> <?php echo $edit_skill ? 'Update Skill' : 'Add Skill'; ?>
            </button>
            <?php if ($edit_skill): ?>
            <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg"><i class="fa-solid fa-times"></i> Cancel</a>
            <?php endif; ?>
        </div>
    </form>
    <?php endif; ?>
</div>
<?php if ($selected_skill): ?>
<!-- Holders of the selected skill -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4 border-b pb-2">
        <h3 class="text-lg font-semibold text-gray-800">
            <i class="fa-solid fa-user-check"></i> Holders of <?php echo htmlspecialchars($selected_skill['skill_name']); ?>
            <?php if ((int)$selected_skill['is_active'] !== 1): ?><span class="text-xs bg-gray-200 text-gray-600 px-2 py-1 rounded ml-2">Inactive</span><?php endif; ?>
        </h3>
        <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php" class="text-sm text-gray-500 hover:text-gray-700"><i class="fa-solid fa-xmark"></i> Clear</a>
    </div>

    <?php if ($can_award): ?>
    <form method="GET" class="flex flex-wrap gap-3 mb-4">
        <input type="hidden" name="skill_id" value="<?php echo (int)$skill_id; ?>">
        <div class="flex-1 min-w-[220px]">
            <input type="text" name="cq" value="<?php echo htmlspecialchars($cq); ?>" placeholder="Filter contacts by name or code..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-magnifying-glass"></i> Filter</button>
    </form>

    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-5 pb-5 border-b border-gray-100">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="award_skill">
        <input type="hidden" name="skill_id" value="<?php echo (int)$skill_id; ?>">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Award to Contact *</label>
            <select name="contact_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <option value="">Select Contact</option>
                <?php
                $shown = 0;
                while ($c = $contact_list->fetch_assoc()):
                    $shown++;
                    $label = trim(($c['organization_name'] ? $c['organization_name'] . ' - ' : '') . trim(($c['contact_first_name'] ?? '') . ' ' . ($c['contact_last_name'] ?? '')), ' -');
                    if ($label === '') { $label = $c['contact_code']; }
                ?>
                <option value="<?php echo (int)$c['id']; ?>"><?php echo htmlspecialchars($label . ' (' . ucfirst($c['contact_type']) . ' - ' . $c['contact_code'] . ')'); ?></option>
                <?php endwhile; ?>
            </select>
            <p class="text-xs text-gray-500 mt-1"><?php echo $shown; ?> active contact(s) do not hold this skill yet.</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Proficiency Level</label>
            <select name="skill_level" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                <?php foreach ($skill_levels as $lvl): ?>
                <option value="<?php echo $lvl; ?>"><?php echo ucfirst($lvl); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="md:col-span-3">
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg"><i class="fa-solid fa-award"></i> Award Skill</button>
        </div>
    </form>
    <?php endif; ?>
<?php endif; ?>

    <?php if (empty($holders)): ?>
    <p class="text-gray-500 text-sm">No contact holds this skill yet.</p>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Contact</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Level</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Certified</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Member</th>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Awarded</th>
                    <?php if ($can_award): ?><th class="px-4 py-2 text-center text-xs font-medium text-gray-500 uppercase">Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach ($holders as $h): ?>
                <tr class="hover:bg-gray-50 transition">
                    <td class="px-4 py-2">
                        <a href="<?php echo BASE_URL; ?>/contacts/view.php?id=<?php echo (int)$h['contact_id']; ?>" class="text-blue-600 hover:underline font-medium">
                            <?php echo htmlspecialchars($h['contact_name'] ?: $h['contact_code']); ?>
                        </a>
                        <span class="text-xs text-gray-400 block"><?php echo htmlspecialchars($h['contact_code']); ?></span>
                    </td>
                    <td class="px-4 py-2">
                        <span class="px-2 py-1 text-xs rounded-full <?php echo $level_colors[$h['proficiency_level']] ?? 'bg-gray-100 text-gray-600'; ?>">
                            <?php echo ucfirst(htmlspecialchars((string)$h['proficiency_level'])); ?>
                        </span>
                    </td>
                    <td class="px-4 py-2 text-sm">
                        <?php echo (int)$h['certified'] === 1 ? '<span class="text-green-600"><i class="fa-solid fa-certificate"></i> Yes</span>' : '<span class="text-gray-400">No</span>'; ?>
                    </td>
                    <td class="px-4 py-2 text-sm">
                        <?php if ($h['member_id']): ?>
                        <a href="<?php echo BASE_URL; ?>/members/view.php?id=<?php echo (int)$h['member_id']; ?>" class="text-blue-600 hover:underline"><?php echo htmlspecialchars($h['member_number']); ?></a>
                        <?php echo $h['verified'] ? ' <i class="fa-solid fa-circle-check text-green-600" title="Verified"></i>' : ''; ?>
                        <?php else: ?>
                        <span class="text-gray-400">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-2 text-sm text-gray-600"><?php echo $h['created_at'] ? date('d M Y', strtotime($h['created_at'])) : '-'; ?></td>
                    <?php if ($can_award): ?>
                    <td class="px-4 py-2 text-center">
                        <form method="POST" class="inline" onsubmit="return confirm('Remove this skill award from the contact?');">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="remove_award">
                            <input type="hidden" name="skill_id" value="<?php echo (int)$skill_id; ?>">
                            <input type="hidden" name="contact_id" value="<?php echo (int)$h['contact_id']; ?>">
                            <button type="submit" class="text-red-600 hover:text-red-800 text-sm"><i class="fa-solid fa-user-minus"></i> Remove</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="bg-white rounded-lg p-4 border border-gray-200 mb-6">
    <form method="GET" class="flex flex-wrap gap-3">
        <div class="flex-1 min-w-[220px]">
            <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search skills by name, type or category..." class="w-full px-3 py-2 border border-gray-300 rounded-lg">
        </div>
        <button type="submit" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
        <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg"><i class="fa-solid fa-undo"></i> Reset</a>
    </form>
</div>

<!-- Skills -->
<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Skill</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Contacts</th>
                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Members</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php if (empty($skill_rows)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500"><i class="fa-solid fa-lightbulb text-4xl block mb-2 text-gray-300"></i>No skills found.</td></tr>
                <?php else: ?>
                <?php foreach ($skill_rows as $s): ?>
                <tr class="hover:bg-gray-50 transition <?php echo (int)$s['is_active'] === 1 ? '' : 'bg-gray-50/50'; ?>">
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-800"><?php echo htmlspecialchars($s['skill_name']); ?></p>
                        <?php if ($s['skill_category']): ?><span class="text-xs text-gray-400"><?php echo htmlspecialchars($s['skill_category']); ?></span><?php endif; ?>
                        <?php if ($s['description']): ?><span class="text-xs text-gray-400 block"><?php echo htmlspecialchars($s['description']); ?></span><?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600"><?php echo htmlspecialchars($s['skill_type'] ?: '-'); ?></td>
                    <td class="px-4 py-3 text-right text-sm <?php echo (int)$s['contact_count'] > 0 ? 'text-gray-800 font-medium' : 'text-gray-400'; ?>"><?php echo (int)$s['contact_count']; ?></td>
                    <td class="px-4 py-3 text-right text-sm <?php echo (int)$s['member_count'] > 0 ? 'text-gray-800 font-medium' : 'text-gray-400'; ?>"><?php echo (int)$s['member_count']; ?></td>
                    <td class="px-4 py-3">
                        <?php if ((int)$s['is_active'] === 1): ?>
                        <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-600">Active</span>
                        <?php else: ?>
                        <span class="px-2 py-1 text-xs rounded-full bg-gray-200 text-gray-600">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap items-center justify-center gap-3">
                            <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php?skill_id=<?php echo (int)$s['id']; ?><?php echo $q !== '' ? '&amp;q=' . urlencode($q) : ''; ?>" class="text-blue-600 hover:text-blue-800 text-sm" title="View holders"><i class="fa-regular fa-eye"></i> Holders</a>

                            <?php if ($can_edit): ?>
                            <a href="<?php echo BASE_URL; ?>/capacity-building/skills.php?edit=<?php echo (int)$s['id']; ?><?php echo $q !== '' ? '&amp;q=' . urlencode($q) : ''; ?>" class="text-green-600 hover:text-green-800 text-sm" title="Edit skill"><i class="fa-solid fa-pencil"></i> Edit</a>

                            <form method="POST" class="inline">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="toggle_skill">
                                <input type="hidden" name="skill_id" value="<?php echo (int)$s['id']; ?>">
                                <button type="submit" class="text-gray-600 hover:text-gray-900 text-sm" title="<?php echo (int)$s['is_active'] === 1 ? 'Deactivate skill' : 'Activate skill'; ?>">
                                    <i class="fa-solid <?php echo (int)$s['is_active'] === 1 ? 'fa-toggle-on' : 'fa-toggle-off'; ?>"></i>
                                    <?php echo (int)$s['is_active'] === 1 ? 'Deactivate' : 'Activate'; ?>
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if ($can_delete): ?>
                            <form method="POST" class="inline" onsubmit="return confirm('Delete this skill?\n\n<?php echo (int)$s['contact_count']; ?> contact award(s) and <?php echo (int)$s['member_count']; ?> member record(s) will be removed. This cannot be undone.');">
                                <?php echo CSRF::getTokenField(); ?>
                                <input type="hidden" name="action" value="delete_skill">
                                <input type="hidden" name="skill_id" value="<?php echo (int)$s['id']; ?>">
                                <button type="submit" class="text-red-600 hover:text-red-800 text-sm" title="Delete skill"><i class="fa-solid fa-trash-can"></i> Delete</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderPage('Skills Register', 'Manage skills and who holds them', $content);
