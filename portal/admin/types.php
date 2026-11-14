<?php
/**
 * Type & Category Manager
 *
 * One page that manages every classification list in KMES. Behaviour is driven
 * by includes/lookups.php, which describes each lookup table once (16 tables
 * across four different schema shapes) - see that file for details.
 *
 *   admin/types.php          -> hub listing every available lookup
 *   admin/types.php?t=<key>  -> manage one lookup (add / edit / activate /
 *                               deactivate / delete with usage guard)
 *
 * Gated on settings.manage, matching admin/settings.php.
 */
require_once __DIR__ . '/../includes/page_start.php';
require_once __DIR__ . '/../includes/lookups.php';
$auth->requirePermission('settings.manage');

$db = Database::getInstance();

// ---------------------------------------------------------------------------
// resolve the requested lookup
// ---------------------------------------------------------------------------
$registry = availableLookups();
$key      = isset($_GET['t']) ? (string)$_GET['t'] : '';
$meta     = ($key !== '' && isset($registry[$key])) ? $registry[$key] : null;

/** Redirect back to a lookup keeping the flash message intact. */
function typesRedirect($key = '') {
    header('Location: ' . BASE_URL . '/admin/types.php' . ($key !== '' ? '?t=' . urlencode($key) : ''));
    exit;
}

/** Flash helper matching the rest of the admin pages. */
function typesFlash($message, $type = 'success') {
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type;
}

// Which columns this lookup actually has on this database. Declaring them as
// null in the registry is what lets one page span four different table shapes.
$has = ['code' => false, 'name' => false, 'desc' => false,
        'icon' => false, 'color' => false, 'active' => false, 'order' => false];
$nameCol   = null;
$extraCols = [];
if ($meta) {
    $has['code']   = !empty($meta['code'])     && dbColumnExists($meta['table'], $meta['code']);
    $nameCol       = lookupNameColumn($key);
    $has['name']   = $nameCol !== null;
    $has['desc']   = !empty($meta['desc'])     && dbColumnExists($meta['table'], $meta['desc']);
    $has['icon']   = !empty($meta['icon_col']) && dbColumnExists($meta['table'], $meta['icon_col']);
    $has['color']  = !empty($meta['color'])    && dbColumnExists($meta['table'], $meta['color']);
    $has['active'] = !empty($meta['active'])   && dbColumnExists($meta['table'], $meta['active']);
    $has['order']  = !empty($meta['order_col']) && dbColumnExists($meta['table'], $meta['order_col']);
    foreach (($meta['extra'] ?? []) as $extra) {
        if (dbColumnExists($meta['table'], $extra['col'])) { $extraCols[] = $extra; }
    }
}
$codeCol = ($meta && $has['code']) ? $meta['code'] : $nameCol;

// ---------------------------------------------------------------------------
// POST actions (single lookup only)
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $meta) {
    CSRF::validateRequest();
    $action = sanitize($_POST['action'] ?? '');

    if ($action === 'save') {
        $row_id = (int)($_POST['row_id'] ?? 0);
        $errors = [];

        $name = $has['name'] ? sanitize($_POST['name'] ?? '') : '';
        if ($has['name'] && $name === '') { $errors[] = 'Name is required.'; }

        // Code: derived from the name when left blank, so the form stays usable
        // on lookups that store a key rather than a label.
        $code = null;
        if ($has['code']) {
            $code = strtolower(sanitize($_POST['code'] ?? ''));
            if ($code === '' && $name !== '') {
                $code = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name)), '_');
            }
            if ($code === '') {
                $errors[] = 'Code is required.';
            } elseif (!preg_match('/^[a-z0-9_\-]{1,50}$/', $code)) {
                $errors[] = 'Code may only contain letters, numbers, hyphens and underscores.';
            }
        }

        // Uniqueness (excluding the row being edited)
        if (!$errors && $has['name']) {
            $sql = "SELECT id FROM `{$meta['table']}` WHERE `$nameCol` = ?" . ($row_id ? " AND id <> ?" : "");
            $stmt = $db->prepare($sql);
            if ($stmt) {
                if ($row_id) { $stmt->bind_param("si", $name, $row_id); }
                else         { $stmt->bind_param("s", $name); }
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) { $errors[] = 'That name is already in use.'; }
            }
        }
        if (!$errors && $has['code'] && $code !== null) {
            $sql = "SELECT id FROM `{$meta['table']}` WHERE `{$meta['code']}` = ?" . ($row_id ? " AND id <> ?" : "");
            $stmt = $db->prepare($sql);
            if ($stmt) {
                if ($row_id) { $stmt->bind_param("si", $code, $row_id); }
                else         { $stmt->bind_param("s", $code); }
                $stmt->execute();
                if ($stmt->get_result()->num_rows > 0) { $errors[] = 'That code is already in use.'; }
            }
        }

        // Extra columns declared by the registry
        $extraValues = [];
        foreach ($extraCols as $extra) {
            $col  = $extra['col'];
            $type = $extra['type'] ?? 'text';
            if ($type === 'number') {
                $extraValues[$col] = ($_POST[$col] ?? '') === '' ? null : (float)$_POST[$col];
                if (!empty($extra['required']) && $extraValues[$col] === null) {
                    $errors[] = $extra['label'] . ' is required.';
                }
            } else {
                $value = sanitize($_POST[$col] ?? '');
                if ($type === 'select' && !empty($extra['options']) && $value !== ''
                    && !in_array($value, $extra['options'], true)) {
                    $value = '';
                }
                if (!empty($extra['required']) && $value === '') {
                    $errors[] = $extra['label'] . ' is required.';
                }
                $extraValues[$col] = $value === '' ? null : $value;
            }
        }

        if ($errors) {
            typesFlash(implode('<br>', array_map('htmlspecialchars', $errors)), 'error');
        } else {
            $cols   = [];
            $marks  = [];
            $params = [];
            $types  = '';

            $put = function ($column, $value, $type) use (&$cols, &$marks, &$params, &$types) {
                $cols[]  = "`$column`";
                $marks[] = ($value === null) ? 'NULL' : '?';
                if ($value !== null) { $types .= $type; $params[] = $value; }
            };

            if ($has['code'] && $code !== null) { $put($meta['code'], $code, 's'); }
            if ($has['name'])                   { $put($nameCol, $name, 's'); }
            if ($has['desc'])                   { $put($meta['desc'], sanitize($_POST['description'] ?? '') ?: null, 's'); }
            if ($has['icon'])                   { $put($meta['icon_col'], sanitize($_POST['icon'] ?? '') ?: null, 's'); }
            if ($has['color'])                  { $put($meta['color'], sanitize($_POST['color'] ?? '') ?: null, 's'); }
            if ($has['active'])                 { $put($meta['active'], isset($_POST['is_active']) ? 1 : 0, 'i'); }
            if ($has['order']) {
                $order = ($_POST['order_value'] ?? '') === '' ? lookupNextOrder($key) : (int)$_POST['order_value'];
                $put($meta['order_col'], $order, 'i');
            }
            foreach ($extraValues as $col => $value) {
                $put($col, $value, (is_float($value) || is_int($value)) ? 'd' : 's');
            }
            if (dbColumnExists($meta['table'], 'created_by') && !$row_id) {
                $put('created_by', $auth->getUserId() ?: null, 'i');
            }

            try {
                if ($row_id) {
                    $sets = [];
                    foreach ($cols as $idx => $col) {
                        $sets[] = ($marks[$idx] === 'NULL') ? "$col = NULL" : "$col = ?";
                    }
                    $stmt = $db->prepare("UPDATE `{$meta['table']}` SET " . implode(', ', $sets) . " WHERE id = ?");
                    if ($stmt) {
                        $allParams = $params;
                        $allParams[] = $row_id;
                        $stmt->bind_param($types . 'i', ...$allParams);
                        $stmt->execute();
                    }
                    logActivityAudit($db, $auth, 'updated_lookup', $row_id, ['lookup' => $key, 'name' => $name, 'code' => $code]);
                    typesFlash(htmlspecialchars($meta['singular']) . ' updated.');
                } else {
                    $stmt = $db->prepare("INSERT INTO `{$meta['table']}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $marks) . ")");
                    if ($stmt) {
                        if ($params) { $stmt->bind_param($types, ...$params); }
                        $stmt->execute();
                        logActivityAudit($db, $auth, 'created_lookup', (int)$db->lastInsertId(), ['lookup' => $key, 'name' => $name, 'code' => $code]);
                    }
                    typesFlash(htmlspecialchars($meta['singular']) . ' added.');
                }
            } catch (Throwable $e) {
                error_log("admin/types save ($key) failed: " . $e->getMessage());
                typesFlash('Could not save: ' . htmlspecialchars($e->getMessage()), 'error');
            }
        }
        typesRedirect($key);
    }

    // ---------------------------------------------------------------- toggle
    if ($action === 'toggle' && $has['active']) {
        $row_id = (int)($_POST['row_id'] ?? 0);
        $stmt = $db->prepare("UPDATE `{$meta['table']}` SET `{$meta['active']}` = 1 - COALESCE(`{$meta['active']}`, 0) WHERE id = ?");
        if ($stmt) { $stmt->bind_param("i", $row_id); $stmt->execute(); }
        logActivityAudit($db, $auth, 'toggled_lookup', $row_id, ['lookup' => $key]);
        typesFlash(htmlspecialchars($meta['singular']) . ' status changed.');
        typesRedirect($key);
    }

    // ---------------------------------------------------------------- delete
    if ($action === 'delete') {
        $row_id = (int)($_POST['row_id'] ?? 0);

        $stmt = $db->prepare("SELECT * FROM `{$meta['table']}` WHERE id = ?");
        $stmt->bind_param("i", $row_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!$row) {
            typesFlash('That record no longer exists.', 'error');
            typesRedirect($key);
        }

        // Never orphan live records: an in-use type must be deactivated instead.
        $used = lookupUsage($key, $row);
        if ($used > 0) {
            $where = implode(', ', lookupUsageBreakdown($key, $row));
            typesFlash('Cannot delete <strong>' . htmlspecialchars($row[$nameCol] ?? '') . '</strong> &mdash; it is used by '
                . $used . ' record(s)' . ($where !== '' ? ' (' . htmlspecialchars($where) . ')' : '')
                . '. Deactivate it instead.', 'error');
            typesRedirect($key);
        }

        $stmt = $db->prepare("DELETE FROM `{$meta['table']}` WHERE id = ?");
        $stmt->bind_param("i", $row_id);
        $stmt->execute();

        logActivityAudit($db, $auth, 'deleted_lookup', $row_id, null, [
            'lookup' => $key, 'name' => $row[$nameCol] ?? null, 'code' => $row[$codeCol] ?? null,
        ]);
        typesFlash(htmlspecialchars($meta['singular']) . ' deleted.');
        typesRedirect($key);
    }

    typesRedirect($key);
}
// ---------------------------------------------------------------------------
// data for the view
// ---------------------------------------------------------------------------
$rows = $meta ? lookupRows($key, false) : [];

$usage = [];
$active_count = 0;
$in_use_count = 0;
foreach ($rows as $row) {
    $n = lookupUsage($key, $row);
    $usage[(int)$row['id']] = $n;
    if ($n > 0) { $in_use_count++; }
    if (!$has['active'] || !empty($row[$meta['active'] ?? ''])) { $active_count++; }
}

// the row being edited (if any)
$edit_id  = (int)($_GET['edit'] ?? 0);
$edit_row = null;
foreach ($rows as $row) {
    if ((int)$row['id'] === $edit_id) { $edit_row = $row; break; }
}

$csrf_field    = CSRF::getTokenField();
$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type    = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$hex_palette = ['#3B82F6' => 'Blue', '#10B981' => 'Green', '#8B5CF6' => 'Purple', '#F59E0B' => 'Amber',
    '#EF4444' => 'Red', '#EC4899' => 'Pink', '#6366F1' => 'Indigo', '#14B8A6' => 'Teal',
    '#F97316' => 'Orange', '#6B7280' => 'Gray'];
$name_palette = ['blue', 'green', 'yellow', 'orange', 'red', 'purple', 'pink', 'gray', 'teal', 'indigo', 'black'];

/**
 * Colour input that adapts to the lookup's palette (hex vs Tailwind colour name).
 */
function typesColorInput($meta, $value, $name_palette, $hex_palette) {
    $kind = $meta['color_kind'] ?? 'hex';
    $html = '<select name="color" class="form-control"><option value="">&mdash; none &mdash;</option>';
    if ($kind === 'hex') {
        foreach ($hex_palette as $hex => $label) {
            $sel = (strcasecmp((string)$value, $hex) === 0) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($hex) . '"' . $sel . '>'
                   . htmlspecialchars($label . ' (' . $hex . ')') . '</option>';
        }
        if ($value !== null && $value !== '' && !isset($hex_palette[$value])) {
            $html .= '<option value="' . htmlspecialchars($value) . '" selected>' . htmlspecialchars($value) . '</option>';
        }
    } else {
        foreach ($name_palette as $colour) {
            $sel = (strcasecmp((string)$value, $colour) === 0) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($colour) . '"' . $sel . '>' . ucfirst($colour) . '</option>';
        }
    }
    return $html . '</select>';
}

ob_start();
?>
<style>
    .types-nav a { text-decoration: none; }
    .types-table th { white-space: nowrap; }
    .types-table td { vertical-align: middle; }
    .swatch { display:inline-block; width:14px; height:14px; border-radius:4px; border:1px solid rgba(0,0,0,.15); vertical-align:-2px; }
    .form-group { margin-bottom: 14px; }
    .form-label { display:block; font-weight:500; color:#374151; margin-bottom:4px; font-size:.8rem; }
    .form-control { width:100%; padding:7px 11px; border:1px solid #d1d5db; border-radius:8px; font-size:.875rem; background:#fff; }
    .form-control:focus { outline:none; border-color:#3b82f6; box-shadow:0 0 0 3px rgba(59,130,246,.1); }
    .types-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(210px,1fr)); gap:12px; }
    .types-card { display:block; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:14px; transition:.15s; text-decoration:none; }
    .types-card:hover { border-color:#93c5fd; box-shadow:0 4px 14px rgba(0,0,0,.06); transform:translateY(-1px); }
    .flash-success { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; padding:12px 16px; border-radius:8px; }
    .flash-error   { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:12px 16px; border-radius:8px; }
    .flash-info    { background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:12px 16px; border-radius:8px; }
    .flash-warning { background:#fffbeb; border:1px solid #fde68a; color:#92400e; padding:12px 16px; border-radius:8px; }
</style>

<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-tags"></i> Types &amp; Lookups</h1>
            <p class="text-gray-500 text-sm">Manage the classification lists used across every module</p>
        </div>
        <?php if ($meta): ?>
        <a href="<?php echo BASE_URL; ?>/admin/types.php" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i> All Types
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if ($flash_message): ?>
<div class="flash-<?php echo htmlspecialchars($flash_type); ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<?php if (!$meta): ?>
    <?php
    // ---------------------------------------------------------------------
    // HUB: every available lookup, grouped by owning module
    // ---------------------------------------------------------------------
    $groups = [];
    foreach ($registry as $rkey => $r) {
        $groups[$r['module'] ?? 'other'][] = [$rkey, $r];
    }
    ksort($groups);
    ?>
    <div class="bg-white rounded-lg border border-gray-200 p-4 mb-6">
        <p class="text-sm text-gray-600">
            <i class="fa-solid fa-circle-info text-blue-500"></i>
            <?php echo count($registry); ?> classification lists found on this database.
            Each list feeds the dropdowns in its module.
        </p>
    </div>

    <?php foreach ($groups as $module => $items): ?>
    <div class="mb-6">
        <div style="color:#6b7280; font-size:.7rem; text-transform:uppercase; font-weight:600; margin-bottom:8px;">
            <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $module))); ?>
        </div>
        <div class="types-grid types-nav">
            <?php foreach ($items as [$rkey, $r]): ?>
            <a class="types-card" href="<?php echo BASE_URL; ?>/admin/types.php?t=<?php echo urlencode($rkey); ?>">
                <div class="flex items-start justify-between gap-2">
                    <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                        <i class="fa-solid <?php echo htmlspecialchars($r['icon'] ?? 'fa-tags'); ?>"></i>
                    </div>
                    <span class="text-xs text-gray-400"><?php echo count(lookupRows($rkey, false)); ?></span>
                </div>
                <p class="font-semibold text-gray-800 mt-2 text-sm"><?php echo htmlspecialchars($r['label']); ?></p>
                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($r['table']); ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>

<?php else: ?>
    <!-- stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="stat-card">
            <p class="text-gray-500 text-sm">Total</p>
            <p class="text-2xl font-bold text-blue-600"><?php echo number_format(count($rows)); ?></p>
            <p class="text-xs text-gray-400"><?php echo htmlspecialchars($meta['label']); ?></p>
        </div>
        <div class="stat-card">
            <p class="text-gray-500 text-sm">Active</p>
            <p class="text-2xl font-bold text-green-600"><?php echo number_format($active_count); ?></p>
            <p class="text-xs text-gray-400"><?php echo $has['active'] ? 'Available in forms' : 'No active flag'; ?></p>
        </div>
        <div class="stat-card">
            <p class="text-gray-500 text-sm">In Use</p>
            <p class="text-2xl font-bold text-purple-600"><?php echo number_format($in_use_count); ?></p>
            <p class="text-xs text-gray-400">Locked from deletion</p>
        </div>
        <div class="stat-card">
            <p class="text-gray-500 text-sm">Table</p>
            <p class="text-base font-bold text-gray-700 font-mono break-all"><?php echo htmlspecialchars($meta['table']); ?></p>
        </div>
    </div>

    <?php if (in_array($meta['module'], ['activities', 'meetings'], true)): ?>
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4 text-sm text-blue-800">
        <i class="fa-solid fa-circle-info"></i>
        Changes here are picked up immediately by the <?php echo htmlspecialchars(ucfirst($meta['module'])); ?> module forms and calendar colours.
    </div>
    <?php endif; ?>

    <!-- add / edit form -->
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fa-solid fa-<?php echo $edit_row ? 'pencil' : 'plus-circle'; ?>"></i>
            <?php echo $edit_row ? 'Edit ' : 'Add '; ?><?php echo htmlspecialchars($meta['singular']); ?>
        </h3>
        <form method="POST" action="<?php echo BASE_URL; ?>/admin/types.php?t=<?php echo urlencode($key); ?>">
            <?php echo $csrf_field; ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="row_id" value="<?php echo $edit_row ? (int)$edit_row['id'] : 0; ?>">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <?php if ($has['code']): ?>
                <div class="form-group">
                    <label class="form-label">Code <?php echo $has['name'] ? '' : '*'; ?></label>
                    <input type="text" name="code" class="form-control"
                           value="<?php echo htmlspecialchars($edit_row[$meta['code']] ?? ''); ?>"
                           placeholder="e.g. field_visit">
                    <p class="text-xs text-gray-500 mt-1">Stored value. Leave blank to derive it from the name.</p>
                </div>
                <?php endif; ?>

                <?php if ($has['name']): ?>
                <div class="form-group">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?php echo htmlspecialchars($edit_row[$nameCol] ?? ''); ?>"
                           placeholder="e.g. Field Visit">
                </div>
                <?php endif; ?>

                <?php if ($has['icon']): ?>
                <div class="form-group">
                    <label class="form-label">Icon (Font Awesome)</label>
                    <input type="text" name="icon" class="form-control"
                           value="<?php echo htmlspecialchars($edit_row[$meta['icon_col']] ?? 'fa-tag'); ?>"
                           placeholder="fa-tag">
                </div>
                <?php endif; ?>

                <?php if ($has['color']): ?>
                <div class="form-group">
                    <label class="form-label">Colour</label>
                    <?php echo typesColorInput($meta, $edit_row[$meta['color']] ?? null, $name_palette, $hex_palette); ?>
                </div>
                <?php endif; ?>

                <?php if ($has['order']): ?>
                <div class="form-group">
                    <label class="form-label">Sort Order</label>
                    <input type="number" name="order_value" class="form-control"
                           value="<?php echo htmlspecialchars($edit_row[$meta['order_col']] ?? lookupNextOrder($key)); ?>">
                    <p class="text-xs text-gray-500 mt-1">Lower numbers appear first.</p>
                </div>
                <?php endif; ?>

                <?php foreach ($extraCols as $extra): ?>
                <div class="form-group">
                    <label class="form-label"><?php echo htmlspecialchars($extra['label']); ?><?php echo !empty($extra['required']) ? ' *' : ''; ?></label>
                    <?php $current = $edit_row[$extra['col']] ?? ''; ?>
                    <?php if (($extra['type'] ?? 'text') === 'select'): ?>
                    <select name="<?php echo htmlspecialchars($extra['col']); ?>" class="form-control">
                        <option value="">&mdash; none &mdash;</option>
                        <?php foreach ($extra['options'] as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>" <?php echo (string)$current === (string)$opt ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $opt))); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php else: ?>
                    <input type="<?php echo ($extra['type'] ?? 'text') === 'number' ? 'number' : 'text'; ?>"
                           step="any" name="<?php echo htmlspecialchars($extra['col']); ?>" class="form-control"
                           value="<?php echo htmlspecialchars((string)$current); ?>">
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>

                <?php if ($has['active']): ?>
                <div class="form-group flex items-end">
                    <label class="flex items-center gap-2 pb-2">
                        <input type="checkbox" name="is_active" value="1"
                               <?php echo (!$edit_row || !empty($edit_row[$meta['active']])) ? 'checked' : ''; ?>>
                        <span class="text-sm text-gray-700">Active</span>
                    </label>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($has['desc']): ?>
            <div class="form-group">
                <label class="form-label">Description</label>
                <textarea name="description" rows="2" class="form-control"><?php echo htmlspecialchars($edit_row[$meta['desc']] ?? ''); ?></textarea>
            </div>
            <?php endif; ?>

            <div class="flex gap-3 mt-4 pt-4 border-t">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
                    <i class="fa-solid fa-save"></i> <?php echo $edit_row ? 'Update' : 'Add'; ?> <?php echo htmlspecialchars($meta['singular']); ?>
                </button>
                <?php if ($edit_row): ?>
                <a href="<?php echo BASE_URL; ?>/admin/types.php?t=<?php echo urlencode($key); ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- rows -->
    <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
        <div class="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-semibold text-gray-700">
                <i class="fa-solid fa-list"></i> <?php echo htmlspecialchars($meta['label']); ?> (<?php echo count($rows); ?>)
            </h3>
            <span class="text-xs text-gray-400">Sorted by <?php echo $has['order'] ? 'sort order' : 'name'; ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full types-table">
                <thead class="bg-gray-50">
                    <tr>
                        <?php if ($has['code']): ?><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th><?php endif; ?>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                        <?php if ($has['color']): ?><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Colour</th><?php endif; ?>
                        <?php if ($has['desc']): ?><th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th><?php endif; ?>
                        <?php if ($has['order']): ?><th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Order</th><?php endif; ?>
                        <?php if ($has['active']): ?><th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Active</th><?php endif; ?>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">In Use</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if (!$rows): ?>
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-inbox text-3xl block mb-2 text-gray-300"></i>
                        Nothing defined yet. Use the form above to add the first one.
                    </td></tr>
                    <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                    <?php
                        $rid    = (int)$row['id'];
                        $used   = $usage[$rid] ?? 0;
                        $is_act = !$has['active'] || !empty($row[$meta['active']]);
                    ?>
                    <tr class="hover:bg-gray-50 transition <?php echo $is_act ? '' : 'opacity-60'; ?>">
                        <?php if ($has['code']): ?>
                        <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars($row[$meta['code']] ?? ''); ?></td>
                        <?php endif; ?>
                        <td class="px-4 py-3 text-sm font-medium text-gray-800">
                            <?php if ($has['icon'] && !empty($row[$meta['icon_col']])): ?>
                            <i class="fa-solid <?php echo htmlspecialchars($row[$meta['icon_col']]); ?> text-gray-400 mr-1"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($row[$nameCol] ?? ''); ?>
                        </td>
                        <?php if ($has['color']): ?>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php $colour = (string)($row[$meta['color']] ?? ''); ?>
                            <?php if ($colour !== ''): ?>
                            <span class="swatch" style="background:<?php echo htmlspecialchars($colour); ?>"></span>
                            <span class="text-xs ml-1"><?php echo htmlspecialchars($colour); ?></span>
                            <?php else: ?><span class="text-gray-300">&mdash;</span><?php endif; ?>
                        </td>
                        <?php endif; ?>
<?php if ($has['desc']): ?>
                        <td class="px-4 py-3 text-sm text-gray-500"><?php echo htmlspecialchars(truncateText((string)($row[$meta['desc']] ?? ''), 60)); ?></td>
                        <?php endif; ?>
                        <?php if ($has['order']): ?>
                        <td class="px-4 py-3 text-sm text-center text-gray-600"><?php echo (int)($row[$meta['order_col']] ?? 0); ?></td>
                        <?php endif; ?>
                        <?php if ($has['active']): ?>
                        <td class="px-4 py-3 text-center">
                            <form method="POST" class="inline">
                                <?php echo $csrf_field; ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="row_id" value="<?php echo $rid; ?>">
                                <button type="submit" title="Toggle active" class="text-lg leading-none">
                                    <?php echo $is_act ? '&#9989;' : '&#11036;'; ?>
                                </button>
                            </form>
                        </td>
                        <?php endif; ?>
                        <td class="px-4 py-3 text-center">
                            <?php if ($used > 0): ?>
                            <?php $where = implode(', ', lookupUsageBreakdown($key, $row)); ?>
                            <span class="text-xs bg-purple-50 text-purple-700 border border-purple-200 px-2 py-0.5 rounded-full"
                                  title="Used by <?php echo htmlspecialchars($where); ?>"><?php echo $used; ?></span>
                            <?php else: ?>
                            <span class="text-xs text-gray-400">0</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex justify-center gap-3">
                                <a href="<?php echo BASE_URL; ?>/admin/types.php?t=<?php echo urlencode($key); ?>&amp;edit=<?php echo $rid; ?>"
                                   class="text-green-600 hover:text-green-800" title="Edit"><i class="fa-solid fa-pencil"></i></a>
                                <?php if ($used > 0): ?>
                                <span class="text-gray-300" title="In use - deactivate instead of deleting"><i class="fa-solid fa-lock"></i></span>
                                <?php else: ?>
                                <form method="POST" class="inline" onsubmit="return confirm('Delete this <?php echo htmlspecialchars($meta['singular']); ?>?');">
                                    <?php echo $csrf_field; ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="row_id" value="<?php echo $rid; ?>">
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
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
<?php endif; ?>

<?php
$content = ob_get_clean();
renderPage('Types & Lookups',
    $meta ? htmlspecialchars($meta['label']) : 'Manage classification lists',
    $content);
