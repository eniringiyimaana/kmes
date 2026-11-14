<?php
/**
 * Helper Functions
 */

function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateReference($prefix, $length = 6) {
    $random = strtoupper(bin2hex(random_bytes($length)));
    return $prefix . '-' . date('Y') . '-' . $random;
}

function formatCurrency($amount) {
    return number_format($amount, 2);
}

/**
 * Recompute a budget's actual_spent from its line items, then cascade the
 * total up to the parent project (when the budget belongs to one), so
 * projects.actual_spent always reflects real recorded spending.
 * Returns the recomputed budget total.
 */
function recalcBudgetSpending($budget_id) {
    $db = Database::getInstance();
    $budget_id = (int)$budget_id;

    $sum = $db->prepare("SELECT COALESCE(SUM(actual_amount), 0) AS total FROM budget_items WHERE budget_id = ?");
    $sum->bind_param("i", $budget_id);
    $sum->execute();
    $actual = (float)$sum->get_result()->fetch_assoc()['total'];

    $stmt = $db->prepare("UPDATE budgets SET actual_spent = ? WHERE id = ?");
    $stmt->bind_param("di", $actual, $budget_id);
    $stmt->execute();

    // Cascade: project's actual_spent = total spending across ALL its linked budgets
    $b = $db->prepare("SELECT budget_type, source_id FROM budgets WHERE id = ?");
    $b->bind_param("i", $budget_id);
    $b->execute();
    $row = $b->get_result()->fetch_assoc();

    if ($row && $row['budget_type'] === 'project' && !empty($row['source_id'])) {
        $pid = (int)$row['source_id'];
        $psum = $db->prepare("SELECT COALESCE(SUM(actual_spent), 0) AS total
                              FROM budgets
                              WHERE budget_type = 'project' AND source_id = ?");
        $psum->bind_param("i", $pid);
        $psum->execute();
        $project_spent = (float)$psum->get_result()->fetch_assoc()['total'];

        $stmt = $db->prepare("UPDATE projects SET actual_spent = ? WHERE id = ?");
        $stmt->bind_param("di", $project_spent, $pid);
        $stmt->execute();
    }

    return $actual;
}

function formatDate($date, $format = 'Y-m-d') {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

function formatTime($time, $format = 'g:i A') {
    if (!$time) return '-';
    return date($format, strtotime($time));
}

function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', $timestamp);
}

function getStatusBadge($status) {
    $map = [
        // General
        'active' => 'bg-green-100 text-green-800',
        'inactive' => 'bg-gray-100 text-gray-800',
        'pending' => 'bg-yellow-100 text-yellow-800',
        'suspended' => 'bg-red-100 text-red-800',
        'exited' => 'bg-gray-300 text-gray-700',
        
        // Approval
        'approved' => 'bg-green-100 text-green-800',
        'rejected' => 'bg-red-100 text-red-800',
        'under_review' => 'bg-yellow-100 text-yellow-800',
        
        // Jobs
        'requested' => 'bg-gray-200 text-gray-700',
        'quoted' => 'bg-blue-100 text-blue-800',
        'in_progress' => 'bg-yellow-100 text-yellow-800',
        'completed' => 'bg-green-100 text-green-800',
        'cancelled' => 'bg-red-100 text-red-800',
        'assigned' => 'bg-purple-100 text-purple-800',
        
        // Training
        'scheduled' => 'bg-blue-100 text-blue-800',
        'ongoing' => 'bg-yellow-100 text-yellow-800',
        'held' => 'bg-green-100 text-green-800',
        'registered' => 'bg-blue-100 text-blue-800',
        'attended' => 'bg-green-100 text-green-800',
        'absent' => 'bg-red-100 text-red-800',
        
        // Documents
        'draft' => 'bg-gray-200 text-gray-600',
        'published' => 'bg-green-100 text-green-800',
        'archived' => 'bg-gray-300 text-gray-700',
        
        // Payments
        'paid' => 'bg-green-100 text-green-800',
        'partially_paid' => 'bg-yellow-100 text-yellow-800',
        
        // Attendance
        'present' => 'bg-green-100 text-green-800',
        'half_day' => 'bg-yellow-100 text-yellow-800',
        
        // Procurement
        'submitted' => 'bg-blue-100 text-blue-800',
        'reviewed' => 'bg-purple-100 text-purple-800',
        'ordered' => 'bg-indigo-100 text-indigo-800',
        'delivered' => 'bg-teal-100 text-teal-800',
        
        // Enterprises
        'proposed' => 'bg-gray-200 text-gray-700',
        'closed' => 'bg-gray-300 text-gray-700',
        
        // Projects
        'on_hold' => 'bg-orange-100 text-orange-800',
        'planned' => 'bg-blue-100 text-blue-800',
        
        // Loans
        'defaulted' => 'bg-red-100 text-red-800',
        'written_off' => 'bg-gray-300 text-gray-700',
        'disbursed' => 'bg-green-100 text-green-800',
        
        // Meetings
        'cancelled' => 'bg-red-100 text-red-800',
        
        // Membership Applications
        'withdrawn' => 'bg-gray-300 text-gray-700',
        
        // Apprenticeships
        'withdrawn' => 'bg-gray-300 text-gray-700',
        
        // General fallback
        'submitted' => 'bg-blue-100 text-blue-800'
    ];
    $class = $map[$status] ?? 'bg-gray-100 text-gray-800';
    return '<span class="px-2 py-1 text-xs rounded-full ' . $class . '">' . ucfirst(str_replace('_', ' ', $status)) . '</span>';
}

function getStatusColor($status) {
    $map = [
        'active' => 'green',
        'inactive' => 'gray',
        'pending' => 'yellow',
        'suspended' => 'red',
        'approved' => 'green',
        'rejected' => 'red',
        'completed' => 'blue',
        'in_progress' => 'yellow',
        'cancelled' => 'gray',
        'draft' => 'gray',
        'submitted' => 'blue',
        'under_review' => 'yellow',
        'exited' => 'gray',
        'published' => 'green',
        'archived' => 'gray',
        'paid' => 'green',
        'partially_paid' => 'yellow',
        'present' => 'green',
        'absent' => 'red',
        'half_day' => 'yellow',
        'scheduled' => 'blue',
        'ongoing' => 'yellow',
        'held' => 'green',
        'assigned' => 'purple',
        'requested' => 'gray',
        'quoted' => 'blue',
        'ordered' => 'indigo',
        'delivered' => 'teal',
        'reviewed' => 'purple',
        'proposed' => 'gray',
        'closed' => 'gray',
        'on_hold' => 'orange',
        'planned' => 'blue',
        'defaulted' => 'red',
        'written_off' => 'gray',
        'disbursed' => 'green',
        'withdrawn' => 'gray'
    ];
    return $map[$status] ?? 'gray';
}

function truncateText($text, $length = 50) {
    if (!$text) return '';
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . '...';
}

function getInitials($firstName, $lastName) {
    $first = $firstName ?? '';
    $last = $lastName ?? '';
    if (empty($first) && empty($last)) return 'U';
    $f = !empty($first) ? substr($first, 0, 1) : '';
    $l = !empty($last) ? substr($last, 0, 1) : '';
    return strtoupper($f . $l);
}

function generateMemberNumber() {
    $year = date('Y');
    $db = Database::getInstance();
    $sql = "SELECT COUNT(*) as count FROM members WHERE member_number LIKE '$year%'";
    $result = $db->query($sql);
    $row = $result->fetch_assoc();
    $number = ($row['count'] ?? 0) + 1;
    return $year . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
}

/**
 * Generate the next contact code for a contact type, e.g. DON-2026-00003.
 *
 * The sequence is derived from the HIGHEST existing number for that prefix and
 * year - not from a row count - because contact_code is a UNIQUE key: a count
 * based code can be handed out twice after contacts are deleted
 * (delete DON-2026-00003, add a donor, and "00003" is proposed again).
 *
 * @param string $contact_type  donor|partner|member|customer|beneficiary|volunteer|other
 * @return string               Unique contact code (also verified against the DB)
 */
function generateContactCode($contact_type) {
    $prefixes = [
        'donor'       => 'DON',
        'partner'     => 'PAR',
        'member'      => 'MEM',
        'customer'    => 'CUS',
        'beneficiary' => 'BEN',
        'volunteer'   => 'VOL',
        'other'       => 'CON',
    ];

    $prefix = $prefixes[$contact_type] ?? 'CON';
    $year   = date('Y');
    $stem   = $prefix . '-' . $year . '-';

    $db = Database::getInstance();

    // Highest sequence number already used for this prefix + year
    $stmt = $db->prepare("SELECT contact_code FROM contacts WHERE contact_code LIKE ?");
    $like = $stem . '%';
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $rows = $stmt->get_result();

    $max = 0;
    while ($row = $rows->fetch_assoc()) {
        $suffix = substr($row['contact_code'], strlen($stem));
        if ($suffix !== '' && ctype_digit($suffix)) {
            $max = max($max, (int)$suffix);
        }
    }

    // Walk forward until a free code is found (covers legacy 4/5 digit codes)
    $code = '';
    do {
        $max++;
        $code = $stem . str_pad($max, 5, '0', STR_PAD_LEFT);
        $check = $db->prepare("SELECT id FROM contacts WHERE contact_code = ?");
        $check->bind_param("s", $code);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
    } while ($exists && $max < 99999);

    return $code;
}

/**
 * Activity type codes the Activities module is allowed to store.
 *
 * The `activity_types` lookup table is the source of truth (so an admin can add
 * custom types), but while activities.activity_type is still an ENUM - i.e.
 * before db/fix_activities_module.sql has been applied - the ENUM definition
 * wins, otherwise MySQL truncates the value or fails in STRICT mode.
 *
 * 'meeting' is always excluded: meetings live in the Meetings module
 * (see activities/add.php, activities/edit.php).
 *
 * @return string[]  e.g. ['event', 'field_visit', 'training', ...]
 */
function allowedActivityTypes($db = null) {
    $db = $db ?: Database::getInstance();

    // 1. What can the column actually hold?
    $enum_values = [];
    $is_enum = false;
    try {
        $col = $db->query("SHOW COLUMNS FROM activities LIKE 'activity_type'");
        if ($col && ($row = $col->fetch_assoc())) {
            $type = strtolower((string)($row['Type'] ?? ''));
            if (strpos($type, 'enum(') === 0) {
                $is_enum = true;
                if (preg_match_all("/'([^']*)'/", $type, $m)) {
                    $enum_values = $m[1];
                }
            }
        }
    } catch (Throwable $e) {
        // activities table not migrated yet
    }

    // 2. What types has the organisation defined?
    $table_types = [];
    try {
        $res = $db->query("SELECT type_code FROM activity_types WHERE is_active = 1 ORDER BY display_order");
        while ($res && ($row = $res->fetch_assoc())) {
            $table_types[] = $row['type_code'];
        }
    } catch (Throwable $e) {
        // activity_types lookup missing
    }

    if (!$table_types) {
        $table_types = ['event', 'field_visit', 'meeting', 'training', 'workshop', 'seminar', 'conference', 'other'];
    }

    $allowed = $is_enum ? array_values(array_intersect($table_types, $enum_values)) : $table_types;
    if (!$allowed) {
        $allowed = $enum_values ?: $table_types;
    }

    return array_values(array_diff($allowed, ['meeting']));
}

/**
 * Prefix used at the start of an activity code, e.g. FLD-2026-00001.
 * Unknown (custom) types get a stable 3-letter prefix derived from their code.
 */
function activityTypePrefix($activity_type) {
    $prefixes = [
        'event'       => 'EVT',
        'field_visit' => 'FLD',
        'meeting'     => 'MTG',
        'training'    => 'TRN',
        'workshop'    => 'WRK',
        'seminar'     => 'SEM',
        'conference'  => 'CNF',
        'other'       => 'ACT',
    ];
    if (isset($prefixes[$activity_type])) {
        return $prefixes[$activity_type];
    }

    $slug = strtoupper(preg_replace('/[^A-Za-z]/', '', (string)$activity_type));
    return $slug !== '' ? substr($slug, 0, 3) : 'ACT';
}

/**
 * Generate the next unique activity code, e.g. FLD-2026-00002.
 *
 * The sequence comes from the HIGHEST existing number for that prefix + year -
 * not from a row count - because activity_code is a UNIQUE key: a count based
 * code can be handed out twice once activities are deleted.
 */
function generateActivityCode($activity_type) {
    $stem = activityTypePrefix($activity_type) . '-' . date('Y') . '-';
    $db = Database::getInstance();
    $max = 0;

    try {
        $like = $stem . '%';
        $stmt = $db->prepare("SELECT activity_code FROM activities WHERE activity_code LIKE ?");
        $stmt->bind_param("s", $like);
        $stmt->execute();
        $rows = $stmt->get_result();
        while ($row = $rows->fetch_assoc()) {
            $suffix = substr((string)$row['activity_code'], strlen($stem));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $max = max($max, (int)$suffix);
            }
        }
    } catch (Throwable $e) {
        error_log("generateActivityCode lookup failed: " . $e->getMessage());
    }

    // Walk forward until a free code is found (covers legacy 4/6 digit codes)
    $code = '';
    do {
        $max++;
        $code = $stem . str_pad($max, 5, '0', STR_PAD_LEFT);
        try {
            $check = $db->prepare("SELECT id FROM activities WHERE activity_code = ?");
            $check->bind_param("s", $code);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
        } catch (Throwable $e) {
            $exists = false;
        }
    } while ($exists && $max < 99999);

    return $code;
}

/**
 * Mirror an uploaded activity resource into the Documents module, so a file
 * attached to an activity also appears in Documents > index instead of living
 * only inside the activity.
 *
 * The `documents` table exists in two shapes in this codebase - the file
 * register used by documents/add.php (document_number, category_id, file_name,
 * uploaded_by, uploaded_at, ...) and the unified one in db/kmes_clean.sql - so
 * the INSERT is assembled from the columns that actually exist at runtime.
 *
 * @return int|null  New documents.id, or null when the row could not be mirrored
 */
function mirrorActivityResourceToDocuments($db, $auth, $activity_id, $resource_name, $description, $file_path, $file_size = 0) {
    // Requires db/fix_activities_module.sql (documents.source_module/source_id).
    if (!$file_path || !dbColumnExists('documents', 'source_module')) {
        return null;
    }

    $cols  = [];
    $exprs = [];
    $bind  = [];
    $types = '';

    $add = function ($column, $value = null, $expr = '?') use (&$cols, &$exprs, &$bind, &$types) {
        if (!dbColumnExists('documents', $column)) { return false; }
        $cols[]  = $column;
        $exprs[] = $expr;
        if ($expr === '?') {
            if (is_int($value))        { $types .= 'i'; }
            elseif (is_float($value))  { $types .= 'd'; }
            else                       { $types .= 's'; }
            $bind[] = $value;
        }
        return true;
    };

    // document_number is NOT NULL + UNIQUE on the file-register variant.
    if (dbColumnExists('documents', 'document_number')) {
        $add('document_number', 'DOC-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3))));
    }

    $add('title', $resource_name);

    // category_id is NOT NULL there too: without a category the row cannot be
    // created, so skip mirroring rather than abort the resource insert.
    if (dbColumnExists('documents', 'category_id')) {
        $category_id = null;
        $access_level = 'public';
        $cat = $db->query("SELECT id, access_level FROM document_categories
                           ORDER BY (category_name = 'Activity Resources') DESC, id ASC LIMIT 1");
        if ($cat && ($row = $cat->fetch_assoc())) {
            $category_id  = (int)$row['id'];
            $access_level = !empty($row['access_level']) ? $row['access_level'] : 'public';
        }

        $required = true;
        $meta = $db->prepare("SELECT IS_NULLABLE FROM information_schema.COLUMNS
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'category_id'");
        if ($meta) {
            $meta->execute();
            $meta_row = $meta->get_result()->fetch_assoc();
            $required = (($meta_row['IS_NULLABLE'] ?? 'YES') === 'NO');
        }
        if ($category_id === null && $required) { return null; }
        if ($category_id !== null) { $add('category_id', $category_id); }

        $add('access_level', $access_level);
    }

    $add('description', $description);
    $add('file_path', $file_path);
    if (dbColumnExists('documents', 'file_name')) {
        $add('file_name', basename($file_path));
    }
    $add('file_size', (int)$file_size);
    if (dbColumnExists('documents', 'mime_type')) {
        $add('mime_type', 'application/' . strtolower(pathinfo($file_path, PATHINFO_EXTENSION)));
    }
    if (dbColumnExists('documents', 'file_type')) {
        $add('file_type', strtolower(pathinfo($file_path, PATHINFO_EXTENSION)));
    }
    $add('version_number', 1);
    $add('status', 'published');

    // uploaded_at / uploaded_by are NOT NULL on the file-register variant.
    $user_id = $auth ? ($auth->getUserId() ?: null) : null;
    if ($user_id === null) {
        // Without an acting user the row cannot be created on schemas where the
        // uploader column is NOT NULL, so do not attempt it.
        foreach (['uploaded_by', 'created_by'] as $required_user_col) {
            if (dbColumnExists('documents', $required_user_col) && !dbColumnNullable('documents', $required_user_col)) {
                return null;
            }
        }
    }
    $add('uploaded_at', null, 'NOW()');
    $add('uploaded_by', $user_id);
    $add('created_by', $user_id);

    // Provenance, so the activity (and delete.php) can clean this row up again.
    $add('source_module', 'activities');
    $add('source_id', (int)$activity_id);

    if (!$cols) { return null; }

    try {
        $sql  = "INSERT INTO documents (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $exprs) . ")";
        $stmt = $db->prepare($sql);
        if (!$stmt) { return null; }
        if ($bind) { $stmt->bind_param($types, ...$bind); }
        if (!$stmt->execute()) { return null; }
        return (int)$db->lastInsertId() ?: null;
    } catch (Throwable $e) {
        error_log("mirrorActivityResourceToDocuments failed: " . $e->getMessage());
        return null;
    }
}

/**
 * Label column for the Finance budgets dropdown.
 *
 * The live `budgets` table uses budget_ref (see db/finance_unified.sql), while
 * db/kmes_clean.sql defines budget_code - pick whichever column exists.
 *
 * @return string SQL expression aliased as budget_ref
 */
function budgetRefSql() {
    if (dbColumnExists('budgets', 'budget_ref')) { return 'budget_ref'; }
    if (dbColumnExists('budgets', 'budget_code')) { return 'budget_code AS budget_ref'; }
    return 'NULL AS budget_ref';
}

/**
 * Human-readable budget label for a <select>, e.g. "BUD-2026-001 - Q1 budget".
 */
function budgetDisplayLabel($budget) {
    if (empty($budget)) { return ''; }
    $ref   = $budget['budget_ref'] ?? '';
    $title = $budget['title'] ?? '';
    return $ref !== '' ? $ref . ' - ' . $title : $title;
}

/**
 * Human-readable label for a `contacts` row.
 *
 * Organizations win over person names, which is how the whole UI already
 * renders contacts (see contacts/index.php, finance/add.php, projects/add.php).
 *
 * @param array|null $contact  A row (or partial row) from `contacts`
 * @return string
 */
function contactDisplayName($contact) {
    if (empty($contact)) {
        return '';
    }

    $org = trim((string)($contact['organization_name'] ?? ''));
    if ($org !== '') {
        return $org;
    }

    $name = trim(($contact['contact_first_name'] ?? '') . ' ' . ($contact['contact_last_name'] ?? ''));
    if ($name !== '') {
        return $name;
    }

    return isset($contact['id']) ? ('Contact #' . $contact['id']) : '';
}

/**
 * Does the live schema contain a column? Cached per request.
 *
 * The modules that link to `contacts` were built in several passes, so some
 * columns (members.contact_id, projects.partner_id, ...) may not exist until
 * db/migrate_contacts_integration.php has been run. Everything that touches
 * them checks first instead of fataling.
 *
 * @param string $table
 * @param string $column
 * @return bool
 */
function dbColumnExists($table, $column) {
    static $cache = [];
    $key = strtolower($table . '.' . $column);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $cache[$key] = false;
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if ($stmt) {
        $stmt->bind_param("ss", $table, $column);
        $stmt->execute();
        $cache[$key] = ((int)($stmt->get_result()->fetch_assoc()['c'] ?? 0)) > 0;
    }

    return $cache[$key];
}

/**
 * Whether a column accepts NULL.
 *
 * Used to decide if a row can be created when the acting user (or another
 * optional value) is unavailable on a column that has no default.
 */
function dbColumnNullable($table, $column) {
    static $cache = [];
    $key = strtolower($table . '.' . $column);
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    // Assume NULLable unless the schema says otherwise (safest for inserts).
    $cache[$key] = true;
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT IS_NULLABLE FROM information_schema.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if ($stmt) {
        $stmt->bind_param("ss", $table, $column);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row) {
            $cache[$key] = (($row['IS_NULLABLE'] ?? 'YES') !== 'NO');
        }
    }

    return $cache[$key];
}

/**
 * Active contacts of the given types, ready for a <select> dropdown.
 * Passing an empty $types array returns every active contact.
 *
 * @param array $types  e.g. ['customer'] or ['donor']
 * @param int   $limit
 * @return mysqli_result|false
 */
function getContactOptions(array $types = [], $limit = 500) {
    $db    = Database::getInstance();
    $limit = max(1, (int)$limit);

    $where = "status = 'active'";
    if ($types) {
        $quoted = [];
        foreach ($types as $type) {
            $quoted[] = "'" . $db->escape($type) . "'";
        }
        $where .= " AND contact_type IN (" . implode(', ', $quoted) . ")";
    }

    return $db->query("SELECT id, contact_code, contact_type, organization_name,
                              contact_first_name, contact_last_name, email, phone
                       FROM contacts
                       WHERE $where
                       ORDER BY organization_name, contact_first_name
                       LIMIT $limit");
}

/**
 * SQL expression for a contact's display name, for use inside a JOINed query
 * (aliased as `contact_name`). Mirrors contactDisplayName() in SQL so jobs,
 * donations and friends can keep their existing column names.
 *
 * @param string $alias  Table alias of the contacts table (default `c`)
 * @return string
 */
function contactNameSql($alias = 'c') {
    return "COALESCE(NULLIF($alias.organization_name, ''),
                     NULLIF(TRIM(CONCAT_WS(' ', $alias.contact_first_name, $alias.contact_last_name)), ''))";
}

/**
 * The id of the `contacts` row linked to a member (0 when not linked yet).
 *
 * @param int $member_id
 * @return int
 */
function getMemberContactId($member_id) {
    $member_id = (int)$member_id;
    if ($member_id <= 0 || !dbColumnExists('members', 'contact_id')) {
        return 0;
    }

    $db   = Database::getInstance();
    $stmt = $db->prepare("SELECT contact_id FROM members WHERE id = ?");
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param("i", $member_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    return (int)($row['contact_id'] ?? 0);
}

/**
 * Keep the unified `contacts` registry in step with a member and return the
 * linked contact id.
 *
 * Members stay authoritative for membership data (member_number, category,
 * savings, loans, jobs, ...), while the contact row is the shared identity the
 * contact-aware modules link to (finance transactions, meetings, activities,
 * jobs, donations, project partners). Safe to call repeatedly: an existing link
 * is updated in place, otherwise a new contact is created and linked.
 *
 * Never throws - a failure here must not break member creation/editing.
 *
 * @param int $member_id
 * @return int  contact id, or 0 when syncing was not possible
 */
function syncMemberToContact($member_id) {
    $member_id = (int)$member_id;
    if ($member_id <= 0 || !dbColumnExists('members', 'contact_id')) {
        return 0;
    }

    try {
        $db = Database::getInstance();

        $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
        $stmt->bind_param("i", $member_id);
        $stmt->execute();
        $m = $stmt->get_result()->fetch_assoc();
        if (!$m) {
            return 0;
        }

        // members.status -> contacts.status
        $status_map = [
            'pending'   => 'prospect',
            'active'    => 'active',
            'suspended' => 'suspended',
            'inactive'  => 'inactive',
            'exited'    => 'former',
        ];
        $contact_status = $status_map[$m['status'] ?? ''] ?? 'active';

        // MySQL STRICT mode rejects '' for ENUM/DATE columns - normalise to NULL.
        $nn = function ($value) {
            $value = is_string($value) ? trim($value) : $value;
            return ($value === '' || $value === null) ? null : $value;
        };

        $first_name = $nn($m['first_name'] ?? null);
        $last_name  = $nn($m['last_name'] ?? null);
        $other_name = $nn($m['other_name'] ?? null);
        $email      = $nn($m['email'] ?? null);
        $phone      = $nn($m['phone'] ?? null);
        $alt_phone  = $nn($m['alternate_phone'] ?? null);
        $district   = $nn($m['district'] ?? null);
        $sub_county = $nn($m['sub_county'] ?? null);
        $parish     = $nn($m['parish'] ?? null);
        $village    = $nn($m['village'] ?? null);
        $dob        = $nn($m['date_of_birth'] ?? null);
        $gender     = $nn($m['gender'] ?? null);
        $education  = $nn($m['education'] ?? null);
        $occupation = $nn($m['occupation'] ?? null);
        $interests  = $nn($m['business_interests'] ?? null);
        $join_date  = $nn($m['date_joined'] ?? null);
        $photo      = $nn($m['photo'] ?? null);
        $notes      = ($other_name !== null) ? ('Other name: ' . $other_name) : null;
        $created_by = $m['created_by'] ?? null;

        $contact_id = (int)($m['contact_id'] ?? 0);

        if ($contact_id > 0) {
            $link = $db->prepare("SELECT id FROM contacts WHERE id = ?");
            $link->bind_param("i", $contact_id);
            $link->execute();
            if (!$link->get_result()->fetch_assoc()) {
                $contact_id = 0; // dangling link - recreate below
            }
        }

        if ($contact_id > 0) {
            $upd = $db->prepare("UPDATE contacts SET
                        contact_first_name = ?, contact_last_name = ?, email = ?, phone = ?,
                        phone_secondary = ?, district = ?, sub_county = ?, parish = ?, village = ?,
                        date_of_birth = ?, gender = ?, education_level = ?, occupation = ?,
                        interests = ?, join_date = ?, photo_path = ?, status = ?, notes = ?
                    WHERE id = ?");
            $upd->bind_param(
                "sssssssssssssssssi",
                $first_name, $last_name, $email, $phone,
                $alt_phone, $district, $sub_county, $parish, $village,
                $dob, $gender, $education, $occupation,
                $interests, $join_date, $photo, $contact_status, $notes,
                $contact_id
            );
            $upd->execute();

            return $contact_id;
        }

        $contact_code = generateContactCode('member');
        $ins = $db->prepare("INSERT INTO contacts
                    (contact_code, contact_type, contact_first_name, contact_last_name, email, phone,
                     phone_secondary, district, sub_county, parish, village, country, status,
                     date_of_birth, gender, education_level, occupation, interests, join_date,
                     photo_path, notes, created_by)
                VALUES (?, 'member', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Uganda', ?,
                        ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param(
            "sssssssssssssssssssi",
            $contact_code, $first_name, $last_name, $email, $phone,
            $alt_phone, $district, $sub_county, $parish, $village, $contact_status,
            $dob, $gender, $education, $occupation, $interests, $join_date,
            $photo, $notes, $created_by
        );
        $ins->execute();

        $new_contact_id = (int)$db->lastInsertId();
        if ($new_contact_id <= 0) {
            return 0;
        }

        $upd = $db->prepare("UPDATE members SET contact_id = ? WHERE id = ?");
        $upd->bind_param("ii", $new_contact_id, $member_id);
        $upd->execute();

        return $new_contact_id;
    } catch (Throwable $e) {
        error_log("syncMemberToContact($member_id) failed: " . $e->getMessage());
        return 0;
    }
}

// ============================================================
// FIXED uploadFile function - No finfo_open dependency
// ============================================================
function uploadFile($file, $path, $allowed_types = null) {
    // Default allowed file extensions
    $allowed_extensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!$allowed_types) {
        $allowed_types = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/csv',
            'text/plain',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp'
        ];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed with error code: ' . $file['error']];
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'File too large. Maximum size: ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB'];
    }
    
    // Validate file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_extensions)) {
        return ['success' => false, 'message' => 'File type not allowed. Allowed: ' . implode(', ', $allowed_extensions)];
    }
    
    // Try to get MIME type without finfo_open
    $mime_type = null;
    if (function_exists('mime_content_type')) {
        $mime_type = mime_content_type($file['tmp_name']);
    } elseif (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime_type = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }
    
    // If no MIME type detected, use the file's reported type
    if (!$mime_type) {
        $mime_type = $file['type'] ?? 'application/octet-stream';
    }
    
    // Validate MIME type if we have allowed types
    if ($allowed_types && !in_array($mime_type, $allowed_types)) {
        // For images, try getimagesize as fallback
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $image_info = @getimagesize($file['tmp_name']);
            if ($image_info) {
                $mime_types = [
                    IMAGETYPE_JPEG => 'image/jpeg',
                    IMAGETYPE_PNG => 'image/png',
                    IMAGETYPE_GIF => 'image/gif',
                    IMAGETYPE_WEBP => 'image/webp'
                ];
                $mime_type = $mime_types[$image_info[2]] ?? $mime_type;
                if (in_array($mime_type, $allowed_types)) {
                    // MIME type is valid, continue
                } else {
                    return ['success' => false, 'message' => 'File type not allowed'];
                }
            } else {
                return ['success' => false, 'message' => 'File type not allowed'];
            }
        } else {
            return ['success' => false, 'message' => 'File type not allowed. MIME: ' . $mime_type];
        }
    }
    
    // Create directory if it doesn't exist
    $full_path_dir = BASE_PATH . '/' . $path;
    if (!file_exists($full_path_dir)) {
        mkdir($full_path_dir, 0755, true);
    }
    
    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $full_path = $full_path_dir . '/' . $filename;
    
    if (!move_uploaded_file($file['tmp_name'], $full_path)) {
        return ['success' => false, 'message' => 'Failed to save file'];
    }
    
    return ['success' => true, 'filename' => $filename, 'path' => $path . '/' . $filename];
}

// ============================================================
// INLINE PREVIEW SUPPORT
// Only PDFs and images can be shown inside the browser.
// Everything else (Word, Excel, PowerPoint, CSV, TXT, ...) must
// be downloaded and opened with a desktop application.
// ============================================================
function getInlinePreviewInfo($file_name) {
    // Whitelist: extension => [kind, content type]
    // The content type is hard-coded (never taken from user input or the
    // database) so a spoofed MIME type can never make the browser render
    // uploaded markup inline.
    $map = [
        'pdf'  => ['kind' => 'pdf',   'content_type' => 'application/pdf'],
        'jpg'  => ['kind' => 'image', 'content_type' => 'image/jpeg'],
        'jpeg' => ['kind' => 'image', 'content_type' => 'image/jpeg'],
        'png'  => ['kind' => 'image', 'content_type' => 'image/png'],
        'gif'  => ['kind' => 'image', 'content_type' => 'image/gif'],
        'webp' => ['kind' => 'image', 'content_type' => 'image/webp'],
        'bmp'  => ['kind' => 'image', 'content_type' => 'image/bmp'],
    ];

    $ext = strtolower(pathinfo((string)$file_name, PATHINFO_EXTENSION));

    return $map[$ext] ?? null;
}

// ============================================================
// EXTERNAL DOCUMENT LINKS (Google Drive, OneDrive, Dropbox...)
// A document can live on the server (source_type=file) or point at
// an external URL (source_type=link). Links are validated as http(s)
// and Drive share URLs are normalised to a direct file id.
// ============================================================
function normalizeExternalDocumentUrl($url) {
    $url = trim((string)$url);
    if ($url === '') return '';
    // Add scheme when pasted as drive.google.com/... without https://
    if (!preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
    if (!filter_var($url, FILTER_VALIDATE_URL)) return '';
    if (!preg_match('#^https?://#i', $url)) return '';
    return $url;
}

function detectExternalDocumentProvider($url) {
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    if (strpos($host, 'drive.google.com') !== false || strpos($host, 'docs.google.com') !== false) return 'google_drive';
    if (strpos($host, 'onedrive.live.com') !== false || strpos($host, 'sharepoint.com') !== false || strpos($host, '1drv.ms') !== false) return 'onedrive';
    if (strpos($host, 'dropbox.com') !== false || strpos($host, 'dropboxusercontent.com') !== false) return 'dropbox';
    return 'link';
}

function googleDriveFileId($url) {
    // /file/d/<id>/..., open?id=<id>, uc?id=<id>
    if (preg_match('#/file/d/([A-Za-z0-9_-]{10,})#', $url, $m)) return $m[1];
    $parts = parse_url($url);
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $q);
        if (!empty($q['id']) && preg_match('#^[A-Za-z0-9_-]{10,}$#', $q['id'])) return $q['id'];
    }
    return null;
}

function externalDocumentEmbedUrl($provider, $url) {
    // Best-effort Drive preview: /file/d/<id>/preview embeds without login prompts
    if ($provider === 'google_drive') {
        $id = googleDriveFileId($url);
        if ($id) return 'https://drive.google.com/file/d/' . $id . '/preview';
    }
    return $url;
}

function externalDocumentLabel($provider) {
    return match ($provider) {
        'google_drive' => 'Google Drive',
        'onedrive' => 'OneDrive',
        'dropbox' => 'Dropbox',
        default => 'External link',
    };
}

function getInitialData($table, $order_by = 'id', $limit = 100) {
    $db = Database::getInstance();
    $sql = "SELECT * FROM $table ORDER BY $order_by DESC LIMIT $limit";
    return $db->query($sql);
}

/**
 * Write an audit log entry for the Capacity Building module.
 *
 * Used by capacity-building/add.php, edit.php, index.php (delete) and
 * participants.php so program changes show up in Dashboard > Recent Activity
 * and admin/audit.php like every other module.
 */
function logCapacityAudit($db, $auth, $action, $record_id, $values) {
    try {
        $sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address)
                VALUES (?, ?, 'capacity_building', ?, ?, ?)";
        $stmt = $db->prepare($sql);
        if (!$stmt) { return; }
        $user_id = $auth ? ($auth->getUserId() ?: null) : null;
        $json = json_encode($values);
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt->bind_param("isiss", $user_id, $action, $record_id, $json, $ip);
        $stmt->execute();
    } catch (Throwable $e) {
        error_log("logCapacityAudit($action) failed: " . $e->getMessage());
    }
}

/**
 * Write an audit log entry for the Activities module.
 *
 * Used by activities/add.php, edit.php, delete.php and manage.php so activity
 * changes show up in Dashboard > Recent Activity and admin/audit.php like every
 * other module does.
 *
 * @param object|null $auth       Auth instance (for the acting user)
 * @param string      $action     e.g. 'created_activity', 'updated_activity'
 * @param int         $record_id  activities.id
 * @param array|null  $new_values Values after the change
 * @param array|null  $old_values Values before the change (deletes/updates)
 */
function logActivityAudit($db, $auth, $action, $record_id, $new_values = null, $old_values = null) {
    try {
        $sql = "INSERT INTO audit_logs (user_id, action, module, record_id, old_values, new_values, ip_address)
                VALUES (?, ?, 'activities', ?, ?, ?, ?)";
        $stmt = $db->prepare($sql);
        if (!$stmt) { return; }
        $user_id  = $auth ? ($auth->getUserId() ?: null) : null;
        $old_json = $old_values !== null ? json_encode($old_values) : null;
        $new_json = $new_values !== null ? json_encode($new_values) : null;
        $ip       = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt->bind_param("isisss", $user_id, $action, $record_id, $old_json, $new_json, $ip);
        $stmt->execute();
    } catch (Throwable $e) {
        error_log("logActivityAudit($action) failed: " . $e->getMessage());
    }
}

/**
 * Award a skill to a contact (Capacity Building module).
 *
 * Writes contact_skills - the table the Contacts module reads for its "Skills"
 * panel - and mirrors the award into member_skills when the contact is linked
 * to a registered member, so Members and Contacts stay consistent.
 * Shared by capacity-building/participants.php and capacity-building/skills.php.
 */
function awardSkillToContact($db, $contact_id, $skill_id, $level = 'beginner') {
    $levels = ['beginner', 'intermediate', 'advanced', 'expert'];
    if (!in_array($level, $levels, true)) { $level = 'beginner'; }

    $existing = $db->prepare("SELECT id FROM contact_skills WHERE contact_id = ? AND skill_id = ?");
    $existing->bind_param("ii", $contact_id, $skill_id);
    $existing->execute();
    $row = $existing->get_result()->fetch_assoc();

    if ($row) {
        $stmt = $db->prepare("UPDATE contact_skills SET proficiency_level = ?, certified = 1 WHERE id = ?");
        $stmt->bind_param("si", $level, $row['id']);
        $stmt->execute();
    } else {
        $stmt = $db->prepare("INSERT INTO contact_skills (contact_id, skill_id, proficiency_level, certified) VALUES (?, ?, ?, 1)");
        $stmt->bind_param("iis", $contact_id, $skill_id, $level);
        $stmt->execute();
    }

    // Mirror into member_skills when this contact is a registered member.
    $member_stmt = $db->prepare("SELECT id FROM members WHERE contact_id = ? LIMIT 1");
    $member_stmt->bind_param("i", $contact_id);
    $member_stmt->execute();
    $member = $member_stmt->get_result()->fetch_assoc();
    if ($member) {
        $mirror = $db->prepare("INSERT INTO member_skills (member_id, skill_id, skill_level, training_completed, certification)
                                VALUES (?, ?, ?, 1, 'Capacity building program')
                                ON DUPLICATE KEY UPDATE skill_level = VALUES(skill_level), training_completed = 1");
        $mirror->bind_param("iis", $member['id'], $skill_id, $level);
        $mirror->execute();
    }
}

/**
 * Remove a contact's skill award (contact_skills row only).
 *
 * A member_skills row is deliberately left alone: it may have been entered
 * through the Members module, so removing it here could destroy data the
 * register does not own.
 */
function removeSkillFromContact($db, $contact_id, $skill_id) {
    $stmt = $db->prepare("DELETE FROM contact_skills WHERE contact_id = ? AND skill_id = ?");
    $stmt->bind_param("ii", $contact_id, $skill_id);
    return $stmt->execute() && $stmt->affected_rows > 0;
}

function getCount($table, $where = '', $params = []) {
    $db = Database::getInstance();
    $sql = "SELECT COUNT(*) as count FROM $table";
    if ($where) {
        $sql .= " WHERE $where";
    }
    try {
        $stmt = $db->prepare($sql);
        if ($params) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return (int)($row['count'] ?? 0);
    } catch (Throwable $e) {
        error_log("getCount error on table '$table': " . $e->getMessage());
        return 0;
    }
}

function getSum($table, $field, $where = '', $params = []) {
    $db = Database::getInstance();
    $sql = "SELECT SUM($field) as total FROM $table";
    if ($where) {
        $sql .= " WHERE $where";
    }
    try {
        $stmt = $db->prepare($sql);
        if ($params) {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return (float)($row['total'] ?? 0);
    } catch (Throwable $e) {
        error_log("getSum error on table '$table': " . $e->getMessage());
        return 0;
    }
}
?>