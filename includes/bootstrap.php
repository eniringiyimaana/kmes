<?php
declare(strict_types=1);

// Public-first layout: config.php lives one level up, inside portal/.
// The legacy location is kept as a fallback so an old checkout still boots.
$siteRoot = dirname(__DIR__);
$projectConfig = $siteRoot . '/portal/config.php';
if (!is_file($projectConfig)) {
    $projectConfig = $siteRoot . '/config.php';
}
if (!is_file($projectConfig)) {
    http_response_code(500);
    exit('The website is temporarily unavailable.');
}
require_once $projectConfig;

mysqli_report(MYSQLI_REPORT_OFF);

function public_db(): ?mysqli
{
    static $database = null;
    static $resolved = false;

    if (!$resolved) {
        $resolved = true;
        try {
            $database = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($database->connect_errno) {
                error_log('Public website database connection failed: ' . $database->connect_error);
                $database = null;
            } else {
                $database->set_charset('utf8mb4');
            }
        } catch (Throwable $exception) {
            error_log('Public website database connection failed: ' . $exception->getMessage());
            $database = null;
        }
    }

    return $database;
}

function public_table_exists(mysqli $database, string $table): bool
{
    $result = $database->query("SHOW TABLES LIKE '" . $database->real_escape_string($table) . "'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function public_url(string $path = ''): string
{
    $configuredUrl = $_SERVER['KYEDI_PUBLIC_URL'] ?? getenv('KYEDI_PUBLIC_URL');
    if (!is_string($configuredUrl) || $configuredUrl === '') {
        $configuredUrl = getenv('APP_BASE_URL');
    }
    if (is_string($configuredUrl) && $configuredUrl !== '') {
        // KYEDI_PUBLIC_URL / APP_BASE_URL are full site origins now (no /public suffix).
        $baseUrl = rtrim($configuredUrl, '/');
    } elseif (defined('PUBLIC_URL')) {
        // Shared config detected the public site root for us.
        $baseUrl = rtrim(PUBLIC_URL, '/');
    } else {
        // Last-resort auto-detect (e.g. config not loaded yet).
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $baseUrl = $scheme . '://' . $host . rtrim($dir, '/');
    }

    return $path === '' ? $baseUrl . '/' : $baseUrl . '/' . ltrim($path, '/');
}

/** Absolute URL for the authenticated portal (staff login, etc.). */
function public_portal_url(string $path = ''): string
{
    $base = defined('PORTAL_URL') ? rtrim(PORTAL_URL, '/') : rtrim(public_url(), '/') . '/portal';
    return $path === '' ? $base . '/' : $base . '/' . ltrim($path, '/');
}

/** Canonical path of the page currently being rendered (set by the header, read by the footer). */
function public_canonical_path(string $set = ''): string
{
    static $path = 'index.php';
    if ($set !== '') {
        $path = $set;
    }
    return $path;
}

function public_site_settings(): array
{
    static $settings = null;

    if ($settings !== null) {
        return $settings;
    }

    $settings = [
        'organization_name' => 'Kisala Youth Enterprise & Development Initiative',
        'tagline' => 'Young People. Shared Opportunity. Sustainable Enterprise.',
        'hero_eyebrow' => 'Youth-led · Skills · Savings · Enterprise',
        'hero_title' => 'Young people. Shared opportunity. Sustainable enterprise.',
        'hero_text' => 'KYEDI is a youth-led community organization in Luwuuna Parish, Kisala Sub-County, empowering young people through practical skills, responsible savings, enterprise and collective action.',
        'hero_video_path' => '',
        'about_summary' => 'KYEDI is a community-based, youth-focused non-profit organisation empowering young people through enterprise, practical skills, savings, innovation and community development.',
        'dashboard_figures_public' => '0',
        'contact_email' => '',
        'contact_phone' => '',
        'contact_address' => 'Luwuuna Parish, Kisala Sub-County, Ntwetwe County, Kyankwanzi District, Buganda Region, Uganda',
        'facebook_url' => '',
        'linkedin_url' => '',
        'x_url' => '',
    ];

    $database = public_db();
    if ($database && public_table_exists($database, 'public_site_settings')) {
        $result = $database->query('SELECT * FROM public_site_settings WHERE id = 1 LIMIT 1');
        if ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
            foreach ($row as $key => $value) {
                if (array_key_exists($key, $settings) && $value !== null) {
                    $settings[$key] = $value;
                }
            }
        }
    }

    return $settings;
}

function site_setting(string $key): string
{
    $settings = public_site_settings();
    return trim((string) ($settings[$key] ?? ''));
}

function public_contact_list(string $key): array
{
    // Settings store one or several contacts separated by / , ; or new lines.
    $raw = site_setting($key);
    if ($raw === '') return [];
    $parts = preg_split('#[\r\n,;/]+#', $raw) ?: [];
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '' && !in_array($part, $out, true)) $out[] = $part;
    }
    return $out;
}

function public_contact_phones(): array
{
    return public_contact_list('contact_phone');
}

function public_contact_emails(): array
{
    $emails = [];
    foreach (public_contact_list('contact_email') as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_EMAIL)) $emails[] = $candidate;
    }
    return $emails;
}

function public_impact_figures(): array
{
    $database = public_db();
    if (!$database) {
        return [];
    }

    $definitions = [
        'projects' => [
            'table' => 'projects',
            'sql' => "SELECT COUNT(*) AS total FROM projects WHERE status <> 'cancelled'",
        ],
        'members' => [
            'table' => 'members',
            'sql' => "SELECT COUNT(*) AS total FROM members WHERE status = 'active'",
        ],
        'programmes' => [
            'table' => 'training_programs',
            'sql' => "SELECT COUNT(*) AS total FROM training_programs WHERE status <> 'cancelled'",
        ],
        'connections' => [
            'table' => 'contacts',
            'sql' => "SELECT COUNT(*) AS total FROM contacts WHERE status = 'active' AND contact_type <> 'member'",
        ],
    ];

    $figures = [];
    foreach ($definitions as $key => $definition) {
        if (!public_table_exists($database, $definition['table'])) {
            continue;
        }

        $result = $database->query($definition['sql']);
        if (!$result) {
            continue;
        }

        $row = $result->fetch_assoc();
        $total = filter_var($row['total'] ?? null, FILTER_VALIDATE_INT);
        if ($total !== false) {
            $figures[$key] = max(0, $total);
        }
    }

    return $figures;
}

function public_story_author_column(mysqli $database): bool
{
    try {
        $result = $database->query("SHOW COLUMNS FROM `public_updates` LIKE 'author_name'");
    } catch (Throwable $exception) {
        return false;
    }
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function public_programs(): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_programs')) {
        return [];
    }

    $result = $database->query(
        "SELECT id, title, category, description, features, status_label
         FROM public_programs
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    if (!$result instanceof mysqli_result) {
        return [];
    }

    $programs = [];
    while ($row = $result->fetch_assoc()) {
        $features = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', (string) ($row['features'] ?? ''))
        )));
        $programs[] = [
            'id' => (int) ($row['id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'category' => (string) ($row['category'] ?? 'agriculture'),
            'description' => (string) ($row['description'] ?? ''),
            'features' => $features,
            'status_label' => (string) ($row['status_label'] ?? 'Active & Operating'),
        ];
    }

    return $programs;
}

function public_gallery_items(array $fallback = []): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_gallery')) {
        return $fallback;
    }

    $result = $database->query(
        "SELECT category, label, title, date_label, location, description, detail, impact, members, image_url, fallback_url
         FROM public_gallery
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    if (!$result instanceof mysqli_result || $result->num_rows === 0) {
        return $fallback;
    }

    $items = [];
    $n = 0;
    while ($row = $result->fetch_assoc()) {
        $members = array_values(array_filter(array_map(
            'trim',
            preg_split('/[\r\n,;]+/', (string) ($row['members'] ?? ''))
        )));
        $items[] = [
            'id' => 'gallery-' . $n,
            'category' => (string) ($row['category'] ?? 'agriculture'),
            'label' => (string) ($row['label'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'date' => (string) ($row['date_label'] ?? ''),
            'location' => (string) ($row['location'] ?? ''),
            'desc' => (string) ($row['description'] ?? ''),
            'detail' => (string) ($row['detail'] ?? ''),
            'impact' => (string) ($row['impact'] ?? ''),
            'members' => $members,
            'image' => (string) ($row['image_url'] ?? ''),
            'fallback' => (string) ($row['fallback_url'] ?? ''),
        ];
        $n++;
    }

    return $items;
}


/* ------------------------------------------------------------------------- *
 * Leadership team & Board of Directors                                    *
 * ------------------------------------------------------------------------- */

function public_leadership_entries(string $page, string $kind): array
{
    $page = $page === 'board' ? 'board' : 'team';
    $kind = $kind === 'role' ? 'role' : 'person';
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_leadership')) {
        return [];
    }

    $statement = $database->prepare(
        "SELECT office, monogram, name, outside_title, responsibility, bio, photo_path, sort_order, consent_confirmed
         FROM public_leadership
         WHERE page = ? AND kind = ? AND is_published = 1
         ORDER BY sort_order ASC, id ASC"
    );
    if (!$statement) {
        return [];
    }
    $statement->bind_param('ss', $page, $kind);
    $statement->execute();
    $result = $statement->get_result();

    $entries = [];
    while ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
        $consent = ((int) ($row['consent_confirmed'] ?? 0)) === 1;
        // Person entries gate personal data behind consent; role entries
        // (programmes, committees) carry no personal data so their photo
        // and text always show once published.
        $isRole = $kind === 'role';
        $entries[] = [
            'office' => (string) ($row['office'] ?? ''),
            'monogram' => (string) ($row['monogram'] ?? ''),
            'name' => ($isRole || $consent) ? (string) ($row['name'] ?? '') : '',
            'outside_title' => ($isRole || $consent) ? (string) ($row['outside_title'] ?? '') : '',
            'responsibility' => (string) ($row['responsibility'] ?? ''),
            'bio' => ($isRole || $consent) ? (string) ($row['bio'] ?? '') : '',
            'photo_path' => ($isRole || $consent) ? (string) ($row['photo_path'] ?? '') : '',
            'consent' => $consent,
        ];
    }

    return $entries;
}

function public_leadership_monogram(string $office, string $monogram): string
{
    $monogram = trim($monogram);
    if ($monogram !== '') return $monogram;
    $words = preg_split('/\s+/', trim($office));
    $initials = '';
    foreach ((array) $words as $word) {
        $letter = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
        if ($letter !== '' && preg_match('/[A-Za-z0-9]/u', $letter)) $initials .= strtoupper($letter);
        if (strlen($initials) >= 2) break;
    }
    return $initials !== '' ? substr($initials, 0, 2) : 'KY';
}


/* ------------------------------------------------------------------------- *
 * Community Marketplace & Enterprise Order Booking Desk                     *
 * ------------------------------------------------------------------------- */

function public_marketplace_categories(): array
{
    return [
        'brick'   => ['label' => 'Brick Works', 'icon' => '▦', 'blurb' => 'Burnt clay bricks & interlocking blocks from the Luwuuna kiln.'],
        'poultry' => ['label' => 'Poultry & Fertilizer', 'icon' => '◍', 'blurb' => 'Table eggs and organic manure from the Buleega demo unit.'],
        'labour'  => ['label' => 'Farm Labour Brigades', 'icon' => '⚒', 'blurb' => 'Youth brigades for ox-ploughing, clearing and weeding.'],
        'digital' => ['label' => 'Digital Hub', 'icon' => '▤', 'blurb' => 'Typing, binding and e-citizen submissions at the bureau.'],
        'crafts'  => ['label' => 'Handicrafts Guild', 'icon' => '❋', 'blurb' => 'Handwoven banana-fibre totes and baskets from Kasozi.'],
    ];
}

function public_marketplace_products(): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_marketplace_products')) {
        return [];
    }

    $result = $database->query(
        "SELECT id, category, title, slug, short_desc, detail, unit, price, min_qty, delivery_fee, image_url, fallback_url
         FROM public_marketplace_products
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    if (!$result instanceof mysqli_result) {
        return [];
    }

    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int) ($row['id'] ?? 0),
            'category' => (string) ($row['category'] ?? 'brick'),
            'title' => (string) ($row['title'] ?? ''),
            'slug' => (string) ($row['slug'] ?? ''),
            'short_desc' => (string) ($row['short_desc'] ?? ''),
            'detail' => (string) ($row['detail'] ?? ''),
            'unit' => (string) ($row['unit'] ?? 'Units'),
            'price' => (float) ($row['price'] ?? 0),
            'min_qty' => max(1, (int) ($row['min_qty'] ?? 1)),
            'delivery_fee' => (float) ($row['delivery_fee'] ?? 0),
            'image' => (string) ($row['image_url'] ?? ''),
            'fallback' => (string) ($row['fallback_url'] ?? ''),
        ];
    }

    return $products;
}

function public_marketplace_recent_orders(int $limit = 6): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_marketplace_orders')) {
        return [];
    }

    $limit = max(1, min($limit, 25));
    $statement = $database->prepare(
        "SELECT order_reference, product_title, category, quantity, unit, total_amount, client_name, village, status, created_at
         FROM public_marketplace_orders
         WHERE status <> 'cancelled'
         ORDER BY created_at DESC, id DESC
         LIMIT ?"
    );
    if (!$statement) {
        return [];
    }
    $statement->bind_param('i', $limit);
    $statement->execute();
    $result = $statement->get_result();

    $orders = [];
    while ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
        $orders[] = [
            'reference' => (string) ($row['order_reference'] ?? ''),
            'product_title' => (string) ($row['product_title'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'quantity' => (int) ($row['quantity'] ?? 0),
            'unit' => (string) ($row['unit'] ?? ''),
            'total_amount' => (float) ($row['total_amount'] ?? 0),
            'client_name' => (string) ($row['client_name'] ?? ''),
            'village' => (string) ($row['village'] ?? ''),
            'status' => (string) ($row['status'] ?? 'received'),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ];
    }

    return $orders;
}

function public_marketplace_client_label(string $name): string
{
    // Data-protection: public dispatch list shows initials only, never full names.
    $name = trim(preg_replace('/\s+/', ' ', $name));
    if ($name === '') {
        return 'Client';
    }
    $parts = explode(' ', $name);
    $initials = '';
    foreach ($parts as $part) {
        $letter = function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
        if ($letter !== '') {
            $initials .= strtoupper($letter) . '. ';
        }
        if (strlen($initials) >= 6) {
            break;
        }
    }
    return 'Client ' . trim($initials);
}

function public_marketplace_order_by_reference(string $reference): ?array
{
    $reference = strtoupper(trim($reference));
    if ($reference === '' || strlen($reference) > 40) {
        return null;
    }

    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_marketplace_orders')) {
        return null;
    }

    $statement = $database->prepare(
        "SELECT order_reference, product_title, category, quantity, unit, unit_price, subtotal,
                delivery_mode, delivery_fee, total_amount, client_name, village, required_date, status, created_at
         FROM public_marketplace_orders
         WHERE order_reference = ?
         LIMIT 1"
    );
    if (!$statement) {
        return null;
    }
    $statement->bind_param('s', $reference);
    $statement->execute();
    $result = $statement->get_result();
    $row = $result instanceof mysqli_result ? $result->fetch_assoc() : null;

    return $row ?: null;
}

function public_marketplace_generate_reference(mysqli $database): string
{
    $year = date('Y');
    $prefix = 'KYEDI-ORD-' . $year . '-';
    $sequence = 0;

    $statement = $database->prepare(
        "SELECT order_reference FROM public_marketplace_orders
         WHERE order_reference LIKE ?
         ORDER BY order_reference DESC LIMIT 1"
    );
    if ($statement) {
        $like = $prefix . '%';
        $statement->bind_param('s', $like);
        $statement->execute();
        $result = $statement->get_result();
        if ($result instanceof mysqli_result && ($row = $result->fetch_assoc())) {
            $suffix = substr((string) $row['order_reference'], strlen($prefix));
            if (ctype_digit($suffix)) {
                $sequence = (int) $suffix;
            }
        }
    }

    $sequence++;
    return $prefix . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
}

function public_marketplace_status_label(string $status): string
{
    return match ($status) {
        'received' => 'Received',
        'processing' => 'Processing',
        'ready_dispatch' => 'Ready for Dispatch',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        default => 'Received',
    };
}





function public_stories(int $limit = 12): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_updates')) {
        return [];
    }

    $limit = max(1, min($limit, 1000));
    $statement = $database->prepare(
        "SELECT id, slug, title, excerpt, category, published_at
         FROM public_updates
         WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()
         ORDER BY published_at DESC
         LIMIT ?"
    );
    if (!$statement) {
        return [];
    }
    $statement->bind_param('i', $limit);
    $statement->execute();
    $result = $statement->get_result();

    return $result instanceof mysqli_result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function public_team_openings(): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_team_openings')) {
        return [];
    }

    $result = $database->query(
        "SELECT id, unit_label, engagement_type, title, location, intake_label, terms, responsibilities, eligibility
         FROM public_team_openings
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC"
    );
    if (!$result instanceof mysqli_result) {
        return [];
    }

    $openings = [];
    while ($row = $result->fetch_assoc()) {
        $lines = static function ($text) {
            $out = [];
            foreach (preg_split('/\r\n|\r|\n/', (string) $text) as $line) {
                $line = trim($line);
                if ($line !== '') $out[] = $line;
            }
            return $out;
        };
        $openings[] = [
            'id' => (int) ($row['id'] ?? 0),
            'unit_label' => (string) ($row['unit_label'] ?? ''),
            'engagement_type' => (string) ($row['engagement_type'] ?? 'enterprise'),
            'title' => (string) ($row['title'] ?? ''),
            'location' => (string) ($row['location'] ?? ''),
            'intake_label' => (string) ($row['intake_label'] ?? ''),
            'terms' => (string) ($row['terms'] ?? ''),
            'responsibilities' => $lines($row['responsibilities'] ?? ''),
            'eligibility' => $lines($row['eligibility'] ?? ''),
        ];
    }

    return $openings;
}

function public_media_url(string $filePath): string
{
    $filePath = str_replace('\\', '/', trim($filePath));
    if (!preg_match('#^media/[A-Za-z0-9._/-]+\.(?:jpe?g|png|gif|webp|avif|mp4|webm|ogv|mov)$#i', $filePath) || str_contains($filePath, '..')) {
        return '';
    }

    return public_url($filePath);
}

function public_story_media(int $updateId): array
{
    $database = public_db();
    if ($updateId < 1 || !$database || !public_table_exists($database, 'public_update_media')) {
        return [];
    }

    $statement = $database->prepare(
        "SELECT id, media_type, file_path, mime_type, alt_text, caption, sort_order
         FROM public_update_media
         WHERE update_id=?
         ORDER BY sort_order, id"
    );
    if (!$statement) {
        return [];
    }
    $statement->bind_param('i', $updateId);
    $statement->execute();
    $result = $statement->get_result();
    if (!($result instanceof mysqli_result)) {
        return [];
    }

    $media = [];
    while ($row = $result->fetch_assoc()) {
        $row['url'] = public_media_url((string) ($row['file_path'] ?? ''));
        if ($row['url'] === '') {
            continue;
        }
        $media[] = $row;
    }
    $result->free();

    return $media;
}

function public_story_caption(array $story, ?array $cover): string
{
    $candidates = [
        (string) ($cover['caption'] ?? ''),
        (string) ($cover['alt_text'] ?? ''),
        (string) ($story['category'] ?? ''),
    ];

    foreach ($candidates as $candidate) {
        $candidate = trim($candidate);
        if ($candidate !== '') {
            return $candidate;
        }
    }

    return '';
}

function public_registry_categories(): array
{
    return [
        'constitution' => 'Constitution & Bylaws',
        'audit' => 'Audit & Financial',
        'resolutions' => 'Governance Resolutions',
        'forms' => 'Offline Forms',
        'handbooks' => 'Farmer Handbooks',
    ];
}

function public_registry_lines(string $text): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $line) {
        $line = trim($line);
        if ($line !== '') {
            $out[] = $line;
        }
    }
    return $out;
}

function public_registry_documents(?string $search = null, ?string $category = null): array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_registry_documents')) {
        return [];
    }

    $where = ["is_published = 1"];
    $params = [];
    $types = '';
    if ($category !== null && $category !== '' && $category !== 'all'
        && array_key_exists($category, public_registry_categories())) {
        $where[] = 'category = ?';
        $params[] = $category;
        $types .= 's';
    }
    $search = trim((string) $search);
    if ($search !== '') {
        $where[] = '(title LIKE ? OR registry_code LIKE ? OR signatory LIKE ? OR summary LIKE ?)';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= 'ssss';
    }

    $sql = 'SELECT id, registry_code, category, title, summary, provisions,'
        . ' file_format, file_size_label, page_count, page_label, publish_label,'
        . ' signatory, file_url, extract_text, sort_order'
        . ' FROM public_registry_documents WHERE ' . implode(' AND ', $where)
        . ' ORDER BY sort_order ASC, id ASC LIMIT 200';
    $statement = $database->prepare($sql);
    if (!$statement) {
        return [];
    }
    if ($params) {
        $statement->bind_param($types, ...$params);
    }
    $statement->execute();
    $result = $statement->get_result();
    if (!($result instanceof mysqli_result)) {
        return [];
    }

    $docs = [];
    while ($row = $result->fetch_assoc()) {
        $row['provisions_list'] = public_registry_lines((string) ($row['provisions'] ?? ''));
        $docs[] = $row;
    }
    return $docs;
}

function public_registry_document(string $code): ?array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_registry_documents')) {
        return null;
    }
    $statement = $database->prepare(
        'SELECT id, registry_code, category, title, summary, provisions,'
        . ' file_format, file_size_label, page_count, page_label, publish_label,'
        . ' signatory, file_url, extract_text, sort_order'
        . ' FROM public_registry_documents WHERE registry_code = ? AND is_published = 1 LIMIT 1'
    );
    if (!$statement) {
        return null;
    }
    $statement->bind_param('s', $code);
    $statement->execute();
    $result = $statement->get_result();
    $row = $result instanceof mysqli_result ? $result->fetch_assoc() : null;
    if (!$row) {
        return null;
    }
    $row['provisions_list'] = public_registry_lines((string) ($row['provisions'] ?? ''));
    return $row;
}

function public_registry_category_meta(): array
{
    // Brand-mapped meaning per category: color is the card accent + chip,
    // blurb tells the public what that shelf of the registry is for.
    return [
        'constitution' => [
            'label' => 'Constitution & Bylaws',
            'color' => '#0b3d7b',
            'tint' => '#e8eef7',
            'blurb' => 'The supreme rules of KYEDI — who we are, how we are governed, and what every member signs up to.',
        ],
        'audit' => [
            'label' => 'Audit & Financial',
            'color' => '#0a8a3d',
            'tint' => '#e3f2e7',
            'blurb' => 'Independently checked money records — savings reconciled, enterprise income verified, every shilling vouched.',
        ],
        'resolutions' => [
            'label' => 'Governance Resolutions',
            'color' => '#e67a0c',
            'tint' => '#fdf0e0',
            'blurb' => 'Binding decisions of the General Assembly and Board — who may hold funds, and under what controls.',
        ],
        'forms' => [
            'label' => 'Offline Forms',
            'color' => '#10294a',
            'tint' => '#e9edf2',
            'blurb' => 'Printable papers for members without internet — apply, guarantee, and verify at the Secretariat.',
        ],
        'handbooks' => [
            'label' => 'Farmer Handbooks',
            'color' => '#0a6e52',
            'tint' => '#e0f0e8',
            'blurb' => 'Step-by-step field manuals — poultry, bricks, and farm work written for youth farmers in Luwuuna.',
        ],
    ];
}

function public_story_cards(int $limit = 12): array
{
    $cards = [];

    foreach (public_stories($limit) as $story) {
        $media = public_story_media((int) ($story['id'] ?? 0));
        $cover = null;
        foreach ($media as $mediaItem) {
            if (($mediaItem['media_type'] ?? '') === 'image') {
                $cover = $mediaItem;
                break;
            }
        }

        $cards[] = [
            'story' => $story,
            'media' => $media,
            'cover' => $cover,
            'caption' => public_story_caption($story, $cover),
        ];
    }

    return $cards;
}

function public_story(string $slug): ?array
{
    $database = public_db();
    if (!$database || !public_table_exists($database, 'public_updates')) {
        return null;
    }

    $statement = $database->prepare(
        "SELECT id, slug, title, excerpt, content, category, published_at
         FROM public_updates
         WHERE slug = ? AND status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()
         LIMIT 1"
    );
    if (!$statement) {
        return null;
    }
    $statement->bind_param('s', $slug);
    $statement->execute();
    $result = $statement->get_result();
    $story = $result instanceof mysqli_result ? $result->fetch_assoc() : null;

    return $story ?: null;
}

function public_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Never try to start a session once output has begun: PHP cannot send the
    // Set-Cookie header then, which silently breaks every public form's CSRF.
    if (headers_sent($sentFile, $sentLine)) {
        error_log('Public session skipped: output started at ' . $sentFile . ':' . $sentLine);
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    // Keep the cookie scoped to this site's folder instead of the whole host.
    $cookiePath = '/';
    if (defined('PUBLIC_URL')) {
        $detectedPath = parse_url(PUBLIC_URL, PHP_URL_PATH);
        if (is_string($detectedPath) && trim($detectedPath, '/') !== '') {
            $cookiePath = '/' . trim($detectedPath, '/');
        }
    }

    session_name('KYEDI_PUBLIC');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function public_csrf_token(): string
{
    public_start_session();
    if (empty($_SESSION['public_csrf_token'])) {
        $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['public_csrf_token'];
}

function public_csrf_is_valid(string $token): bool
{
    public_start_session();
    return !empty($_SESSION['public_csrf_token']) && hash_equals((string) $_SESSION['public_csrf_token'], $token);
}

function public_dispatch_state(): array
{
    public_start_session();
    $state = [
        'status' => (string) ($_SESSION['dispatch_status'] ?? ''),
        'message' => (string) ($_SESSION['dispatch_message'] ?? ''),
        'old' => [
            'name' => (string) ($_SESSION['dispatch_old']['name'] ?? ''),
            'email' => (string) ($_SESSION['dispatch_old']['email'] ?? ''),
            'topic' => (string) ($_SESSION['dispatch_old']['topic'] ?? 'all'),
        ],
    ];
    unset($_SESSION['dispatch_status'], $_SESSION['dispatch_message'], $_SESSION['dispatch_old']);
    return $state;
}

function public_story_url(string $slug): string
{
    return public_url('story.php?slug=' . rawurlencode($slug));
}

function public_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : '';
}

function public_clean_text(mixed $value, int $maxLength): string
{
    $text = trim(strip_tags((string) $value));
    return function_exists('mb_substr') ? mb_substr($text, 0, $maxLength, 'UTF-8') : substr($text, 0, $maxLength);
}

function public_text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

/**
 * Search only public-facing tables. Internal member, finance, loan and staff
 * records are never queried from the website.
 */
function public_search_results(string $query, int $perType = 8): array
{
    $query = trim($query);
    if ($query === '' || public_text_length($query) < 2) {
        return [];
    }

    $database = public_db();
    if (!$database) {
        return [];
    }

    $needle = '%' . $query . '%';
    $results = [];

    $searchRows = static function (
        string $table,
        string $columns,
        array $likeColumns,
        string $extraWhere,
        string $orderBy,
        string $type,
        callable $urlBuilder,
        callable $summaryBuilder,
        callable $metaBuilder
    ) use ($database, $needle, $perType, &$results): void {
        if (!public_table_exists($database, $table)) {
            return;
        }

        $likeClauses = [];
        foreach ($likeColumns as $column) {
            $likeClauses[] = $column . ' LIKE ?';
        }
        $conditions = ['(' . implode(' OR ', $likeClauses) . ')'];
        if ($extraWhere !== '') {
            $conditions[] = $extraWhere;
        }

        $params = array_fill(0, count($likeColumns), $needle);
        $params[] = max(1, min($perType, 20));
        $types = str_repeat('s', count($params) - 1) . 'i';
        $sql = 'SELECT ' . $columns . ' FROM `' . $table . '` WHERE '
            . implode(' AND ', $conditions) . ' ORDER BY ' . $orderBy . ' LIMIT ?';

        try {
            $statement = $database->prepare($sql);
            if (!$statement) {
                return;
            }
            $statement->bind_param($types, ...$params);
            $statement->execute();
            $rows = $statement->get_result();
            if (!($rows instanceof mysqli_result)) {
                return;
            }
            while ($row = $rows->fetch_assoc()) {
                $url = (string) $urlBuilder($row);
                if ($url === '') {
                    continue;
                }
                $results[] = [
                    'type' => $type,
                    'title' => public_clean_text((string) ($row['title'] ?? $row['registry_code'] ?? 'Result'), 160),
                    'summary' => public_clean_text((string) $summaryBuilder($row), 260),
                    'meta' => public_clean_text((string) $metaBuilder($row), 120),
                    'url' => $url,
                ];
            }
        } catch (Throwable $exception) {
            error_log('Public search skipped ' . $table . ': ' . $exception->getMessage());
        }
    };

    $searchRows(
        'public_updates',
        'slug,title,excerpt,content,category,published_at',
        ['title', 'excerpt', 'content', 'category'],
        "status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()",
        'published_at DESC',
        'Story',
        static fn (array $row): string => public_story_url((string) $row['slug']),
        static fn (array $row): string => (string) ($row['excerpt'] ?? ''),
        static fn (array $row): string => (string) ($row['category'] ?? '') . ' · ' . public_date((string) ($row['published_at'] ?? ''))
    );

    $searchRows(
        'public_programs',
        'title,description,features,category,status_label',
        ['title', 'description', 'features', 'category'],
        'is_active = 1',
        'sort_order ASC, id ASC',
        'Programme',
        static fn (array $row): string => public_url('work.php#kyedi-pathway'),
        static fn (array $row): string => (string) ($row['description'] ?? ''),
        static fn (array $row): string => (string) ($row['status_label'] ?? 'Active')
    );

    $searchRows(
        'public_registry_documents',
        'registry_code,title,summary,category,extract_text',
        ['title', 'registry_code', 'summary', 'extract_text'],
        'is_published = 1',
        'sort_order ASC, id ASC',
        'Registry',
        static fn (array $row): string => public_url('program-dashboard.php?extract=' . rawurlencode((string) $row['registry_code']) . '#registry-extract'),
        static fn (array $row): string => (string) ($row['summary'] ?? ''),
        static fn (array $row): string => (string) ($row['registry_code'] ?? '') . ' · ' . ucwords(str_replace('_', ' ', (string) ($row['category'] ?? '')))
    );

    $searchRows(
        'public_marketplace_products',
        'slug,title,short_desc,detail,category',
        ['title', 'short_desc', 'detail'],
        'is_active = 1',
        'sort_order ASC, id ASC',
        'Marketplace',
        static fn (array $row): string => public_url('marketplace.php'),
        static fn (array $row): string => (string) ($row['short_desc'] ?? ''),
        static fn (array $row): string => ucwords(str_replace('_', ' ', (string) ($row['category'] ?? '')))
    );

    $searchRows(
        'public_gallery',
        'title,description,location,category,detail',
        ['title', 'description', 'location', 'detail'],
        'is_active = 1',
        'sort_order ASC, id ASC',
        'Field media',
        static fn (array $row): string => public_url('gallery.php'),
        static fn (array $row): string => (string) ($row['description'] ?? ''),
        static fn (array $row): string => (string) ($row['location'] ?? 'Luwuuna Parish')
    );

    $searchRows(
        'public_team_openings',
        'title,unit_label,engagement_type,responsibilities,eligibility',
        ['title', 'unit_label', 'responsibilities', 'eligibility'],
        'is_active = 1',
        'sort_order ASC, id ASC',
        'Opportunity',
        static fn (array $row): string => public_url('opportunities.php#openings'),
        static fn (array $row): string => (string) ($row['unit_label'] ?? ''),
        static fn (array $row): string => ucwords(str_replace('_', ' ', (string) ($row['engagement_type'] ?? 'enterprise')))
    );

    return array_slice($results, 0, 48);
}

// Every public page renders the "Community Dispatches" form in its footer, so
// the CSRF session must exist BEFORE any HTML is written. bootstrap.php is
// always included at the very top of a page, which makes this the safe place.
public_start_session();
