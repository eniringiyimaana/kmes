<?php
/**
 * Lookup / "type" registry.
 *
 * KMES keeps its classification lists in 16 different lookup tables that were
 * built in four different shapes, e.g.
 *
 *   Shape A  type_code + type_name + description + color(hex) + display_order
 *            activity_types, meeting_types, program_types, contact_types
 *   Shape B  type_key + type_name + icon + color(name) + sort_order + created_by
 *            project_types, enterprise_types, team_types, enterprise_categories
 *   Shape C  category_name + description + is_active
 *            document_categories, membership_categories, skill_categories
 *   Shape D  bespoke (service_types with rates, transaction_categories with a
 *            category_type, asset_categories with depreciation fields, ...)
 *
 * This file describes each of them once, so admin/types.php can offer full CRUD
 * for every list without 16 copies of the same page. Columns that do not exist
 * on a given database are declared as null and skipped, which is what lets one
 * page work across all four shapes.
 *
 * Every helper is defensive: missing tables/columns return empty/0 instead of
 * throwing, so the UI degrades gracefully before db/fix_lookups.sql is applied.
 */

/**
 * The registry. Keys are short stable identifiers used in ?t=<key>.
 *
 *  table      physical table name
 *  label      plural heading in the admin UI
 *  singular   used in messages/buttons
 *  module     owning module (informational)
 *  icon       Font Awesome class for the hub card
 *  code       column holding the stored value (null if the table has no code)
 *  name       column holding the display label
 *  desc       description column (null if none)
 *  icon_col   per-row icon column (null if none)
 *  color      per-row colour column (null if none)
 *  color_kind 'hex' (e.g. #3B82F6) or 'name' (e.g. blue)
 *  active     is_active column (null if the table has no such flag)
 *  order_col  ordering column (display_order / sort_order / null)
 *  extra      extra columns exposed in the form
 *  refs       [table, column, match] - rows orphaned by a delete; match is
 *             'code' (column stores the lookup code) or 'id'
 */
function lookupRegistry() {
    static $registry = null;
    if ($registry !== null) { return $registry; }

    $hex = ['#3B82F6', '#10B981', '#8B5CF6', '#F59E0B', '#EF4444', '#EC4899', '#6366F1', '#6B7280'];

    $registry = [

        // ---------------- Activities / Meetings / Contacts ----------------
        'activity_types' => [
            'table' => 'activity_types', 'label' => 'Activity Types', 'singular' => 'Activity Type',
            'module' => 'activities', 'icon' => 'fa-person-running',
            'code' => 'type_code', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => null, 'color' => 'color', 'color_kind' => 'hex',
            'active' => 'is_active', 'order_col' => 'display_order',
            'extra' => [],
            'refs' => [['activities', 'activity_type', 'code'], ['contact_activities', 'activity_type', 'code']],
            'seed' => [
                ['event', 'Event', 'General events and gatherings', $hex[0], 1],
                ['field_visit', 'Field Visit', 'Field monitoring and evaluation visits', $hex[1], 2],
                ['meeting', 'Meeting', 'Internal or external meetings', $hex[2], 3],
                ['training', 'Training', 'Training sessions and capacity building', $hex[3], 4],
                ['workshop', 'Workshop', 'Workshops and hands-on sessions', $hex[4], 5],
                ['seminar', 'Seminar', 'Seminars and presentations', $hex[5], 6],
                ['conference', 'Conference', 'Conferences and large gatherings', $hex[6], 7],
                ['other', 'Other', 'Other activity types', $hex[7], 8],
            ],
        ],

        'meeting_types' => [
            'table' => 'meeting_types', 'label' => 'Meeting Types', 'singular' => 'Meeting Type',
            'module' => 'meetings', 'icon' => 'fa-calendar-days',
            'code' => 'type_code', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => null, 'color' => 'color', 'color_kind' => 'hex',
            'active' => 'is_active', 'order_col' => 'display_order',
            'extra' => [],
            'refs' => [['meetings', 'meeting_type', 'code']],
            'seed' => [
                ['meeting', 'Meeting', 'Ordinary meeting', $hex[0], 1],
                ['resolution', 'Resolution', 'Resolution session', $hex[1], 2],
                ['board_meeting', 'Board Meeting', 'Board of directors meeting', $hex[2], 3],
                ['team_meeting', 'Team Meeting', 'Internal team meeting', $hex[3], 4],
                ['stakeholder', 'Stakeholder Meeting', 'External stakeholder meeting', $hex[4], 5],
                ['other', 'Other', 'Other meeting types', $hex[7], 6],
            ],
        ],

        'contact_types' => [
            'table' => 'contact_types', 'label' => 'Contact Types', 'singular' => 'Contact Type',
            'module' => 'contacts', 'icon' => 'fa-address-book',
            'code' => 'type_code', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => null, 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => 'display_order',
            'extra' => [],
            'refs' => [['contacts', 'contact_type', 'code']],
            'seed' => [
                ['donor', 'Donor', 'Individual or organisation that gives', null, 1],
                ['partner', 'Partner', 'Partner organisation', null, 2],
                ['member', 'Member', 'Registered member', null, 3],
                ['customer', 'Customer', 'Customer of an enterprise', null, 4],
                ['beneficiary', 'Beneficiary', 'Programme beneficiary', null, 5],
                ['volunteer', 'Volunteer', 'Volunteer', null, 6],
                ['other', 'Other', 'Other contacts', null, 7],
            ],
        ],

        // ---------------- Programmes / Projects / Teams ----------------
        'program_types' => [
            'table' => 'program_types', 'label' => 'Program Types', 'singular' => 'Program Type',
            'module' => 'capacity-building', 'icon' => 'fa-graduation-cap',
            'code' => 'type_code', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => null, 'color' => 'color', 'color_kind' => 'hex',
            'active' => 'is_active', 'order_col' => 'display_order',
            'extra' => [],
            'refs' => [['training_programs', 'program_type', 'code']],
            'seed' => [],
        ],

        'project_types' => [
            'table' => 'project_types', 'label' => 'Project Types', 'singular' => 'Project Type',
            'module' => 'projects', 'icon' => 'fa-folder-tree',
            'code' => 'type_key', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => 'icon', 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => 'sort_order',
            'extra' => [['col' => 'category', 'label' => 'Category', 'type' => 'text']],
            'refs' => [['projects', 'project_type', 'code'], ['enterprise_projects', 'project_type', 'code']],
            'seed' => [],
        ],

        'team_types' => [
            'table' => 'team_types', 'label' => 'Team Types', 'singular' => 'Team Type',
            'module' => 'teams', 'icon' => 'fa-people-group',
            'code' => 'type_key', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => 'icon', 'color' => 'color', 'color_kind' => 'name',
            'active' => 'is_active', 'order_col' => 'sort_order',
            'extra' => [],
            'refs' => [['teams', 'team_type_id', 'id']],
            'seed' => [],
        ],

        // ---------------- Enterprises ----------------
        'enterprise_types' => [
            'table' => 'enterprise_types', 'label' => 'Enterprise Types', 'singular' => 'Enterprise Type',
            'module' => 'enterprises', 'icon' => 'fa-building',
            'code' => 'type_key', 'name' => 'type_name', 'desc' => 'description',
            'icon_col' => 'icon', 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => 'sort_order',
            'extra' => [['col' => 'category', 'label' => 'Category', 'type' => 'text']],
            'refs' => [['enterprises', 'enterprise_type_id', 'id']],
            'seed' => [],
        ],

        'enterprise_categories' => [
            'table' => 'enterprise_categories', 'label' => 'Enterprise Categories', 'singular' => 'Enterprise Category',
            'module' => 'enterprises', 'icon' => 'fa-layer-group',
            'code' => 'category_key', 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => 'icon', 'color' => 'color', 'color_kind' => 'name',
            'active' => 'is_active', 'order_col' => 'sort_order',
            'extra' => [],
            'refs' => [],
            'seed' => [],
        ],

        // ---------------- Jobs / Services ----------------
        'service_types' => [
            'table' => 'service_types', 'label' => 'Service Types', 'singular' => 'Service Type',
            'module' => 'jobs', 'icon' => 'fa-screwdriver-wrench',
            'code' => null, 'name' => 'service_name', 'name_alt' => 'name', 'desc' => 'description',
            'icon_col' => null, 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => null,
            'extra' => [
                ['col' => 'base_rate', 'label' => 'Base Rate', 'type' => 'number'],
                ['col' => 'rate_type', 'label' => 'Rate Type', 'type' => 'select',
                 'options' => ['fixed', 'per_hour', 'per_day', 'per_project']],
                ['col' => 'category', 'label' => 'Category', 'type' => 'text'],
            ],
            'refs' => [['jobs', 'service_type_id', 'id']],
            'seed' => [],
        ],

        // ---------------- Documents / Membership / Skills ----------------
        'document_categories' => [
            'table' => 'document_categories', 'label' => 'Document Categories', 'singular' => 'Document Category',
            'module' => 'documents', 'icon' => 'fa-folder-open',
            'code' => null, 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => null, 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => null,
            'extra' => [['col' => 'access_level', 'label' => 'Access Level', 'type' => 'select',
                         'options' => ['public', 'protected', 'private']]],
            'refs' => [['documents', 'category_id', 'id']],
            'seed' => [],
        ],

        'membership_categories' => [
            'table' => 'membership_categories', 'label' => 'Membership Categories', 'singular' => 'Membership Category',
            'module' => 'members', 'icon' => 'fa-id-card',
            'code' => null, 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => null, 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => null,
            'extra' => [],
            'refs' => [['members', 'category_id', 'id'], ['membership_applications', 'category_id', 'id']],
            'seed' => [],
        ],

        'skill_categories' => [
            'table' => 'skill_categories', 'label' => 'Skill Categories', 'singular' => 'Skill Category',
            'module' => 'capacity-building', 'icon' => 'fa-lightbulb',
            'code' => null, 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => null, 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => null,
            'extra' => [],
            'refs' => [['skills', 'category_id', 'id']],
            'seed' => [],
        ],

        // ---------------- Finance / Assets / Inventory ----------------
        'transaction_categories' => [
            'table' => 'transaction_categories', 'label' => 'Transaction Categories', 'singular' => 'Transaction Category',
            'module' => 'finance', 'icon' => 'fa-money-bill-transfer',
            'code' => 'category_code', 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => null, 'color' => null, 'color_kind' => null,
            'active' => 'is_active', 'order_col' => null,
            'extra' => [['col' => 'category_type', 'label' => 'Applies To', 'type' => 'select',
                         'options' => ['income', 'expense'], 'required' => true]],
            'refs' => [['financial_transactions', 'category', 'code'], ['transactions', 'category', 'code']],
            'seed' => [],
        ],

        'asset_categories' => [
            'table' => 'asset_categories', 'label' => 'Asset Categories', 'singular' => 'Asset Category',
            'module' => 'assets', 'icon' => 'fa-boxes-stacked',
            'code' => 'category_code', 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => 'icon', 'color' => 'color', 'color_kind' => 'hex',
            'active' => 'is_active', 'order_col' => 'display_order',
            'extra' => [
                ['col' => 'depreciation_rate', 'label' => 'Depreciation Rate (%)', 'type' => 'number'],
                ['col' => 'useful_life_years', 'label' => 'Useful Life (years)', 'type' => 'number'],
            ],
            'refs' => [['assets', 'category', 'code']],
            'seed' => [],
        ],

        'inventory_categories' => [
            'table' => 'inventory_categories', 'label' => 'Inventory Categories', 'singular' => 'Inventory Category',
            'module' => 'assets', 'icon' => 'fa-warehouse',
            'code' => 'category_key', 'name' => 'category_name', 'desc' => 'description',
            'icon_col' => 'icon', 'color' => 'color', 'color_kind' => 'name',
            'active' => 'is_active', 'order_col' => 'sort_order',
            'extra' => [],
            'refs' => [['inventory_items', 'category', 'code']],
            'seed' => [],
        ],
    ];

    return $registry;
}

/**
 * @return array|null Registry entry for a key, or null when unknown.
 */
function lookupMeta($key) {
    $registry = lookupRegistry();
    return $registry[$key] ?? null;
}

/**
 * Registry entries that actually have a table on this database.
 *
 * @return array<string,array>
 */
function availableLookups() {
    $db = Database::getInstance();
    $out = [];
    foreach (lookupRegistry() as $key => $meta) {
        $exists = false;
        try {
            $res = $db->query("SHOW TABLES LIKE '" . $db->escape($meta['table']) . "'");
            $exists = $res && $res->num_rows > 0;
        } catch (Throwable $e) {
            $exists = false;
        }
        if ($exists) { $out[$key] = $meta; }
    }
    return $out;
}

/**
 * All rows for a lookup.
 *
 * @param string $key
 * @param bool   $activeOnly
 * @return array<int,array>
 */
function lookupRows($key, $activeOnly = false) {
    $meta = lookupMeta($key);
    if (!$meta) { return []; }

    $db = Database::getInstance();
    $sql = "SELECT * FROM `{$meta['table']}`";
    if ($activeOnly && !empty($meta['active'])) {
        $sql .= " WHERE `{$meta['active']}` = 1";
    }
    $order = [];
    if (!empty($meta['order_col'])) { $order[] = "`{$meta['order_col']}` ASC"; }
    if (!empty($meta['name']))      { $order[] = "`{$meta['name']}` ASC"; }
    if ($order) { $sql .= ' ORDER BY ' . implode(', ', $order); }

    $rows = [];
    try {
        $res = $db->query($sql);
        while ($res && ($row = $res->fetch_assoc())) { $rows[] = $row; }
    } catch (Throwable $e) {
        error_log("lookupRows($key) failed: " . $e->getMessage());
    }
    return $rows;
}

/**
 * The column that provides the value stored by other tables.
 * Falls back to the name column for lookups that have no code.
 */
function lookupCodeColumn($meta) {
    return $meta['code'] ?: $meta['name'];
}

/**
 * The display-label column, honouring the name_alt fallback used by
 * service_types (which has both service_name and name).
 *
 * @return string|null
 */
function lookupNameColumn($key) {
    $meta = lookupMeta($key);
    if (!$meta) { return null; }
    foreach ([$meta['name'] ?? null, $meta['name_alt'] ?? null] as $col) {
        if ($col && dbColumnExists($meta['table'], $col)) { return $col; }
    }
    return null;
}

/**
 * Resolve the value other tables store for one lookup row.
 *
 * @return array{0:string,1:mixed,2:string}|null  [column in the referencing
 *         table, value to match, bind type] or null when not applicable.
 */
function lookupRefTarget($meta, $row, $column, $match) {
    if ($match === 'id') {
        $value = (int)($row['id'] ?? 0);
        return $value ? [$column, $value, 'i'] : null;
    }
    $value = $row[lookupCodeColumn($meta)] ?? null;
    if ($value === null || $value === '') { return null; }
    return [$column, (string)$value, 's'];
}

/**
 * Count rows in $table where $column = the value of $row.
 */
function lookupRefCount($db, $table, $column, $value, $type) {
    try {
        $stmt = $db->prepare("SELECT COUNT(*) AS c FROM `$table` WHERE `$column` = ?");
        if (!$stmt) { return 0; }
        $stmt->bind_param($type, $value);
        $stmt->execute();
        return (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    } catch (Throwable $e) {
        // Table/column missing on this database - treat as unreferenced.
        return 0;
    }
}

/**
 * How many records reference this lookup row.
 *
 * Used as a delete guard: a type that is in use must be deactivated rather
 * than deleted, or records pointing at it are left with a dangling value.
 *
 * @return int
 */
function lookupUsage($key, $row) {
    $meta = lookupMeta($key);
    if (!$meta || empty($meta['refs'])) { return 0; }

    $db = Database::getInstance();
    $total = 0;
    foreach ($meta['refs'] as $ref) {
        [$table, $column, $match] = array_pad($ref, 3, 'code');
        if (!dbColumnExists($table, $column)) { continue; }
        $target = lookupRefTarget($meta, $row, $column, $match);
        if (!$target) { continue; }
        $total += lookupRefCount($db, $table, $target[0], $target[1], $target[2]);
    }
    return $total;
}

/**
 * Where a lookup row is used, e.g. ['3 Activities', '1 Contact Activities'].
 *
 * @return array<int,string> only tables with a non-zero count
 */
function lookupUsageBreakdown($key, $row) {
    $meta = lookupMeta($key);
    if (!$meta || empty($meta['refs'])) { return []; }

    $db = Database::getInstance();
    $out = [];
    foreach ($meta['refs'] as $ref) {
        [$table, $column, $match] = array_pad($ref, 3, 'code');
        if (!dbColumnExists($table, $column)) { continue; }
        $target = lookupRefTarget($meta, $row, $column, $match);
        if (!$target) { continue; }
        $count = lookupRefCount($db, $table, $target[0], $target[1], $target[2]);
        if ($count > 0) {
            $out[] = $count . ' ' . ucfirst(str_replace('_', ' ', $table));
        }
    }
    return $out;
}

/**
 * Next free sort/display order for a lookup (max + 1).
 */
function lookupNextOrder($key) {
    $meta = lookupMeta($key);
    if (!$meta || empty($meta['order_col']) || !dbColumnExists($meta['table'], $meta['order_col'])) {
        return 0;
    }
    $db = Database::getInstance();
    try {
        $res = $db->query("SELECT COALESCE(MAX(`{$meta['order_col']}`), 0) + 1 AS n FROM `{$meta['table']}`");
        if ($res && ($row = $res->fetch_assoc())) { return (int)$row['n']; }
    } catch (Throwable $e) {
        // ignore
    }
    return 0;
}

/**
 * Whitelist of codes a form may store in a lookup-backed column.
 *
 * Generalises the activity-type rule: the lookup table is the source of truth
 * (so administrators can add their own values), but while the target column is
 * still an ENUM the ENUM definition wins - otherwise MySQL truncates the value
 * or fails outright in STRICT mode.
 *
 * @param string $lookupKey     Registry key, e.g. 'meeting_types'
 * @param string $targetTable   Table owning the enum column, e.g. 'meetings'
 * @param string $targetColumn  Column, e.g. 'meeting_type'
 * @param array  $exclude       Codes to always refuse
 * @return string[]
 */
function allowedLookupCodes($lookupKey, $targetTable, $targetColumn, array $exclude = []) {
    $meta = lookupMeta($lookupKey);
    $db   = Database::getInstance();

    // 1. What can the target column actually hold right now?
    $enum_values = [];
    $is_enum = false;
    try {
        $col = $db->query("SHOW COLUMNS FROM `$targetTable` LIKE '" . $db->escape($targetColumn) . "'");
        if ($col && ($row = $col->fetch_assoc())) {
            $type = strtolower((string)($row['Type'] ?? ''));
            if (strpos($type, 'enum(') === 0) {
                $is_enum = true;
                if (preg_match_all("/'([^']*)'/", $type, $m)) { $enum_values = $m[1]; }
            }
        }
    } catch (Throwable $e) {
        // target table not migrated yet
    }

    // 2. What has the organisation defined?
    $defined = [];
    if ($meta) {
        $codeCol = lookupCodeColumn($meta);
        foreach (lookupRows($lookupKey, true) as $row) {
            $value = $row[$codeCol] ?? null;
            if ($value !== null && $value !== '') { $defined[] = (string)$value; }
        }
    }
    if (!$defined && $enum_values) { $defined = $enum_values; }

    $allowed = $is_enum ? array_values(array_intersect($defined, $enum_values)) : $defined;
    if (!$allowed) { $allowed = $enum_values ?: $defined; }

    return $allowed ? array_values(array_diff($allowed, $exclude)) : [];
}

/**
 * Readable label for a stored lookup code, e.g. 'field_visit' -> 'Field Visit'.
 * Returns the prettified code when the lookup has no matching record.
 */
function lookupLabelFor($lookupKey, $code) {
    static $map = [];
    if ($code === null || $code === '') { return ''; }
    $code = (string)$code;

    if (!isset($map[$lookupKey])) {
        $map[$lookupKey] = [];
        $meta = lookupMeta($lookupKey);
        if ($meta) {
            $codeCol = lookupCodeColumn($meta);
            $nameCol = lookupNameColumn($lookupKey);
            if ($nameCol) {
                foreach (lookupRows($lookupKey, false) as $row) {
                    if (isset($row[$codeCol])) {
                        $map[$lookupKey][(string)$row[$codeCol]] = $row[$nameCol];
                    }
                }
            }
        }
    }

    return $map[$lookupKey][$code] ?? ucfirst(str_replace('_', ' ', $code));
}

/**
 * Optional accent colour for a stored lookup code.
 * Blank when the lookup has no colour column.
 */
function lookupColorFor($lookupKey, $code) {
    $meta = lookupMeta($lookupKey);
    if (!$meta || empty($meta['color']) || $code === null || $code === '') { return ''; }

    $codeCol = lookupCodeColumn($meta);
    foreach (lookupRows($lookupKey, false) as $row) {
        if ((string)($row[$codeCol] ?? '') === (string)$code) {
            return (string)($row[$meta['color']] ?? '');
        }
    }
    return '';
}

/**
 * Turn a stored colour into CSS-safe values for a calendar chip.
 *
 * Handles both '#3B82F6' (hex) and 'blue' (Tailwind name) so one calendar can
 * render every lookup that has a colour column.
 *
 * @return array{bg:string,fg:string,border:string}
 */
function lookupColorStyle($color) {
    $fallback = ['bg' => '#EFF6FF', 'fg' => '#1D4ED8', 'border' => '#BFDBFE'];
    if ($color === null || $color === '') { return $fallback; }

    $color = trim($color);

    if ($color[0] === '#' && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color)) {
        $hex = ltrim($color, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        // Very light tint of the colour for the background, the colour itself
        // for text and border.
        $tint = sprintf('rgb(%d,%d,%d)', (int)round($r + (255 - $r) * 0.86), (int)round($g + (255 - $g) * 0.86), (int)round($b + (255 - $b) * 0.86));
        return ['bg' => $tint, 'fg' => $color, 'border' => $color];
    }

    $named = [
        'blue'   => ['#EFF6FF', '#1D4ED8'], 'green'  => ['#ECFDF5', '#047857'],
        'yellow' => ['#FFFBEB', '#B45309'], 'orange' => ['#FFF7ED', '#C2410C'],
        'red'    => ['#FEF2F2', '#B91C1C'], 'purple' => ['#F5F3FF', '#6D28D9'],
        'pink'   => ['#FDF2F8', '#BE185D'], 'gray'   => ['#F9FAFB', '#374151'],
        'grey'   => ['#F9FAFB', '#374151'], 'teal'   => ['#F0FDFA', '#0F766E'],
        'indigo' => ['#EEF2FF', '#4338CA'], 'black'  => ['#F3F4F6', '#111827'],
    ];
    $key = strtolower($color);
    if (isset($named[$key])) {
        return ['bg' => $named[$key][0], 'fg' => $named[$key][1], 'border' => $named[$key][1]];
    }

    return $fallback;
}
