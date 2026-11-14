<?php
/**
 * KYEDI Management & Enterprise System (KMES)
 * Shared configuration file.
 *
 * Public-first layout (since Nov 2026):
 *   <site root>/          = public website (index.php, about.php, assets/, media/, includes/)
 *   <site root>/portal/   = authenticated KMES application (this file lives here)
 *
 * Both halves load this file, so the DB credentials live in ONE place.
 */

// Defence in depth: never render this file when requested directly over HTTP.
// (On hosts without .htaccess support this is the only thing standing between
//  the browser and the configuration constants.)
if (isset($_SERVER['SCRIPT_FILENAME'])
    && realpath($_SERVER['SCRIPT_FILENAME']) !== false
    && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

// Prevent multiple includes
if (defined('CONFIG_LOADED')) {
    return;
}
define('CONFIG_LOADED', true);

// ============================================================
// ERROR REPORTING - errors to log file, never to the browser
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/error.log');

// ============================================================
// SESSION CONFIGURATION - ONLY if no session exists
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    // Session not started, safe to configure
    ini_set('session.cookie_httponly', 1);
    $kmesHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.cookie_secure', $kmesHttps ? 1 : 0);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', 7200);
    session_name('KYEDI_SESSID');
}

// Simple .env loader: real environment wins, then .env file, then default.
function kmes_env($key, $default = null) {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return $val;
    }
    static $dotenv = null;
    if ($dotenv === null) {
        $dotenv = [];
        $envFile = __DIR__ . '/.env';
        if (is_readable($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#') {
                    continue;
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $k = trim(substr($line, 0, $pos));
                $v = trim(substr($line, $pos + 1));
                if (strlen($v) >= 2 && (($v[0] === '"' && substr($v, -1) === '"') || ($v[0] === "'" && substr($v, -1) === "'"))) {
                    $v = substr($v, 1, -1);
                }
                $dotenv[$k] = $v;
            }
        }
    }
    return array_key_exists($key, $dotenv) ? $dotenv[$key] : $default;
}

// ============================================================
// DATABASE CONFIGURATION (env-overridable, XAMPP defaults kept)
// ============================================================
define('DB_HOST', kmes_env('DB_HOST', 'localhost'));
define('DB_USER', kmes_env('DB_USER', 'root'));
define('DB_PASS', kmes_env('DB_PASS', ''));
define('DB_NAME', kmes_env('DB_NAME', 'kyedi_db'));

// ============================================================
// APPLICATION + URL CONFIGURATION
// ============================================================
define('APP_NAME', kmes_env('APP_NAME', 'KYEDI Management & Enterprise System'));
define('APP_SHORT', kmes_env('APP_SHORT', 'KMES'));
define('APP_VERSION', '1.0.0');

/**
 * Work out the URL of the PUBLIC website root, even on shared hosts where
 * DOCUMENT_ROOT is not a prefix of __DIR__. The result never contains the
 * /portal segment, so it is the same on public pages and internal pages.
 */
function kmes_detect_site_url(string $portalSegment): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $rawDocRoot = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
    $realDocRoot = $rawDocRoot !== '' ? realpath($rawDocRoot) : false;
    $docRoot = rtrim(str_replace('\\', '/', (string) ($realDocRoot ?: $rawDocRoot)), '/');
    $appRoot = str_replace('\\', '/', (string) (realpath(__DIR__) ?: __DIR__));

    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $installDir = rtrim(substr($appRoot, strlen($docRoot)), '/'); // e.g. /kmes/portal
        $suffix = '/' . $portalSegment;
        if (substr($installDir, -strlen($suffix)) === $suffix) {
            $installDir = substr($installDir, 0, -strlen($suffix));
        }
    } else {
        // Fallback: locate /portal/ in the request path instead of trusting DOCUMENT_ROOT.
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
        $needle = '/' . $portalSegment . '/';
        $pos = strpos($script, $needle);
        $installDir = $pos !== false ? substr($script, 0, $pos) : '';
    }

    return $scheme . '://' . $host . rtrim($installDir, '/');
}

// APP_BASE_URL is now the PUBLIC site root (e.g. https://kyedi.org), not the app folder.
// Leave it empty to auto-detect; set it on hosts that sit behind a reverse proxy.
$kmesSite = rtrim((string) kmes_env('APP_BASE_URL', ''), '/');
if ($kmesSite === '') {
    $kmesSite = kmes_detect_site_url(basename(__DIR__));
}

define('PORTAL_DIR', basename(__DIR__));
define('SITE_URL', $kmesSite);
define('PORTAL_URL', SITE_URL . '/' . PORTAL_DIR);
// BASE_URL is used by ~300 existing internal pages; keep it pointing at the portal.
define('BASE_URL', PORTAL_URL);

// Optional canonical origin override for sitemap.xml / og:url. Full origin, no /public suffix.
$kmesPublicOrigin = rtrim((string) kmes_env('KYEDI_PUBLIC_URL', ''), '/');
define('PUBLIC_URL', $kmesPublicOrigin !== '' ? $kmesPublicOrigin : SITE_URL);

define('BASE_PATH', __DIR__);             // <site>/portal
define('PUBLIC_PATH', dirname(__DIR__));  // <site> - public web root on disk
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');
define('MAX_FILE_SIZE', 10485760); // 10MB

// ============================================================
// SECURITY CONFIGURATION
// ============================================================
define('CSRF_TOKEN_LENGTH', 32);
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);
define('SESSION_TIMEOUT', 7200);

// ============================================================
// ALLOWED FILE TYPES
// ============================================================
$allowed_mime_types = [
    'image/jpeg', 'image/png', 'image/gif', 'image/webp',
    'application/pdf', 'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/csv', 'text/plain'
];

// ============================================================
// BOOTSTRAP
// ============================================================
// Create required directories
$directories = ['uploads', 'uploads/documents', 'uploads/photos', 'uploads/receipts', 'logs'];
foreach ($directories as $dir) {
    $path = BASE_PATH . '/' . $dir;
    if (!file_exists($path)) {
        mkdir($path, 0755, true);
    }
}
// Protect writable dirs on Apache hosts (block PHP execution, no listing).
// NOTE: do NOT use "Options -ExecCGI" here. InfinityFree's .htaccess parser
// rejects that directive and returns HTTP 500 for every file in the folder,
// which breaks all uploaded images (profile photos, member photos, etc.).
// Plain "Options -Indexes" is supported and used by the other .htaccess files.
foreach (['uploads', 'logs'] as $protectDir) {
    $ht = BASE_PATH . '/' . $protectDir . '/.htaccess';
    if (!file_exists($ht)) {
        @file_put_contents($ht, "<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\nOptions -Indexes\n");
    }
    $idx = BASE_PATH . '/' . $protectDir . '/index.html';
    if (!file_exists($idx)) {
        @file_put_contents($idx, '<!-- no listing -->');
    }
}
