<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('settings.manage');
$db = Database::getInstance();

function website_admin_clean(mixed $value, int $maxLength): string
{
    $text = trim(strip_tags((string) $value));
    return function_exists('mb_substr') ? mb_substr($text, 0, $maxLength, 'UTF-8') : substr($text, 0, $maxLength);
}

function website_admin_table_exists(Database $database, string $table): bool
{
    $result = $database->query("SHOW TABLES LIKE '" . $database->escape($table) . "'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function website_admin_column_exists(Database $database, string $table, string $column): bool
{
    $result = $database->query("SHOW COLUMNS FROM `" . $database->escape($table) . "` LIKE '" . $database->escape($column) . "'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function website_admin_https_url(string $value): string
{
    $value = trim($value);
    return filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https://#i', $value) ? $value : '';
}

/** Older installs gain the homepage-video column automatically. */
function website_admin_ensure_hero_video_column(Database $database): void
{
    if (!website_admin_table_exists($database, 'public_site_settings')) {
        return;
    }
    if (!website_admin_column_exists($database, 'public_site_settings', 'hero_video_path')) {
        $database->query("ALTER TABLE `public_site_settings` ADD COLUMN `hero_video_path` varchar(500) NOT NULL DEFAULT '' AFTER `hero_text`");
    }
}

/** Store one managed homepage video under media/site/ and return its public path. */
function website_admin_store_hero_video(array $file): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode === UPLOAD_ERR_NO_FILE) return ['', ''];
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['', 'Homepage video: ' . website_admin_upload_error($errorCode)];
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $originalName = website_admin_clean(basename((string) ($file['name'] ?? 'upload')), 255);
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        return ['', 'Homepage video: the upload could not be verified.'];
    }

    $fileSize = (int) ($file['size'] ?? 0);
    if ($fileSize < 1 || $fileSize > 50 * 1024 * 1024) {
        return ['', 'Homepage video must be smaller than 50 MB.'];
    }

    $mime = website_admin_detect_media_mime($temporaryPath);
    $extension = match ($mime) {
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        default => null,
    };
    if ($extension === null) {
        return ['', 'Homepage video: use an MP4, WebM or OGV video file.'];
    }

    $relativeDirectory = 'media/site';
    $absoluteDirectory = (defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(__DIR__, 2))
        . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
        return ['', 'The public media/site directory could not be created.'];
    }

    try {
        $filename = 'hero-video-' . bin2hex(random_bytes(10)) . '.' . $extension;
    } catch (Throwable $exception) {
        return ['', 'The server could not generate a safe video filename.'];
    }

    $relativePath = $relativeDirectory . '/' . $filename;
    $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($temporaryPath, $absolutePath)) {
        return ['', 'Homepage video: the server could not save the file.'];
    }

    return [$relativePath, ''];
}

function website_admin_hero_video_type(string $path): string
{
    return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
        'webm' => 'video/webm',
        'ogv' => 'video/ogg',
        default => 'video/mp4',
    };
}

function website_admin_ensure_leadership_table(Database $database): void
{
    $database->query(
        "CREATE TABLE IF NOT EXISTS `public_leadership` (
          `id` int unsigned NOT NULL AUTO_INCREMENT,
          `page` enum('team','board') NOT NULL DEFAULT 'team',
          `kind` enum('person','role') NOT NULL DEFAULT 'person',
          `office` varchar(200) NOT NULL,
          `monogram` varchar(10) NOT NULL DEFAULT '',
          `name` varchar(160) NOT NULL DEFAULT '',
          `outside_title` varchar(200) NOT NULL DEFAULT '',
          `responsibility` text NOT NULL,
          `bio` text NOT NULL,
          `photo_path` varchar(500) NOT NULL DEFAULT '',
          `sort_order` int unsigned NOT NULL DEFAULT 0,
          `is_published` tinyint(1) NOT NULL DEFAULT 1,
          `consent_confirmed` tinyint(1) NOT NULL DEFAULT 0,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `idx_public_leadership_page` (`page`, `kind`, `is_published`, `sort_order`, `id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function website_admin_monogram(string $office, string $fallback = 'KY'): string
{
    $office = trim($office);
    if ($office === '') return $fallback;
    $words = preg_split('/\s+/', $office);
    $initials = '';
    foreach ($words as $word) {
        $letter = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
        if ($letter !== '' && preg_match('/[A-Za-z0-9]/u', $letter)) $initials .= strtoupper($letter);
        if (strlen($initials) >= 2) break;
    }
    return $initials !== '' ? substr($initials, 0, 2) : $fallback;
}

function website_admin_store_person_photo(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['', ''];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['', website_admin_upload_error((int) $file['error'])];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) return ['', 'The file could not be uploaded.'];
    if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024) return ['', 'Photos must be 5MB or smaller.'];
    $mime = website_admin_detect_media_mime($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($extensions[$mime])) return ['', 'Only JPG, PNG, GIF or WebP photos are allowed.'];
    $publicRoot = defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(__DIR__, 2);
    $subDir = 'media/' . date('Y') . '/' . date('m');
    $targetDir = rtrim($publicRoot, '/\\') . '/' . $subDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['', 'The server could not create the media folder.'];
    }
    try {
        $base = bin2hex(random_bytes(8));
    } catch (Throwable $e) {
        $base = uniqid('photo', true);
        $base = preg_replace('/[^a-zA-Z0-9]/', '', $base);
    }
    $relative = $subDir . '/' . $base . '.' . $extensions[$mime];
    $destination = rtrim($publicRoot, '/\\') . '/' . $relative;
    if (!move_uploaded_file($tmp, $destination)) return ['', 'The photo could not be saved.'];
    return [$relative, ''];
}

function website_admin_upload_error(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the server upload limit.',
        UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded. Please try again.',
        UPLOAD_ERR_NO_FILE => 'No file was selected.',
        UPLOAD_ERR_NO_TMP_DIR => 'The server could not create a temporary upload directory.',
        UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded file.',
        UPLOAD_ERR_EXTENSION => 'A server extension stopped the upload.',
        default => 'The file could not be uploaded.',
    };
}

function website_admin_uploaded_files(): array
{
    $upload = $_FILES['media_files'] ?? null;
    if (!is_array($upload) || !isset($upload['name'])) {
        return [];
    }

    if (!is_array($upload['name'])) {
        return [$upload];
    }

    $files = [];
    foreach (array_keys($upload['name']) as $index) {
        $files[] = [
            'name' => $upload['name'][$index] ?? '',
            'type' => $upload['type'][$index] ?? '',
            'tmp_name' => $upload['tmp_name'][$index] ?? '',
            'error' => $upload['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size' => $upload['size'][$index] ?? 0,
        ];
    }

    return $files;
}

function website_admin_detect_media_mime(string $path): string
{
    if (function_exists('finfo_open')) {
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detected = (string) @finfo_file($finfo, $path);
            finfo_close($finfo);
            if ($detected !== '') {
                return strtolower(trim(explode(';', $detected)[0]));
            }
        }
    }

    if (function_exists('mime_content_type')) {
        $detected = (string) @mime_content_type($path);
        if ($detected !== '') {
            return strtolower(trim(explode(';', $detected)[0]));
        }
    }

    $handle = @fopen($path, 'rb');
    if ($handle === false) {
        return '';
    }
    $header = (string) fread($handle, 64);
    fclose($handle);

    if (str_starts_with($header, "\xFF\xD8\xFF")) return 'image/jpeg';
    if (str_starts_with($header, "\x89PNG\r\n\x1A\n")) return 'image/png';
    if (str_starts_with($header, 'GIF87a') || str_starts_with($header, 'GIF89a')) return 'image/gif';
    if (str_starts_with($header, 'RIFF') && substr($header, 8, 4) === 'WEBP') return 'image/webp';
    if (str_starts_with($header, "OggS")) return 'video/ogg';
    if (str_starts_with($header, "\x1A\x45\xDF\xA3")) return 'video/webm';
    if (substr($header, 4, 4) === 'ftyp') {
        $brand = substr($header, 8, 4);
        if ($brand === 'avif' || $brand === 'avis') return 'image/avif';
        if ($brand === 'qt  ') return 'video/quicktime';
        return 'video/mp4';
    }

    $imageInfo = @getimagesize($path);
    if (is_array($imageInfo) && isset($imageInfo['mime'])) {
        return strtolower((string) $imageInfo['mime']);
    }

    return '';
}

function website_admin_media_extension(string $mime): ?string
{
    return match (strtolower(trim($mime))) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        'video/quicktime' => 'mov',
        default => null,
    };
}

function website_admin_store_media(Database $database, int $updateId, array $file, int $sortOrder): array
{
    $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'skipped' => true];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'message' => ($file['name'] ?? 'File') . ': ' . website_admin_upload_error($errorCode)];
    }

    $temporaryPath = (string) ($file['tmp_name'] ?? '');
    $originalName = website_admin_clean(basename((string) ($file['name'] ?? 'upload')), 255);
    $fileSize = (int) ($file['size'] ?? 0);
    $maxBytes = 50 * 1024 * 1024;
    if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        return ['ok' => false, 'message' => $originalName . ': the upload could not be verified.'];
    }
    if ($fileSize < 1 || $fileSize > $maxBytes) {
        return ['ok' => false, 'message' => $originalName . ': each image or video must be smaller than 50 MB.'];
    }

    $mime = website_admin_detect_media_mime($temporaryPath);
    $extension = website_admin_media_extension($mime);
    if ($extension === null) {
        return ['ok' => false, 'message' => $originalName . ': use JPG, PNG, GIF, WebP, AVIF, MP4, WebM, OGV or MOV.'];
    }

    $relativeDirectory = 'media/' . date('Y/m');
    $absoluteDirectory = (defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(__DIR__, 2)) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);
    if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0755, true) && !is_dir($absoluteDirectory)) {
        return ['ok' => false, 'message' => 'The public media directory could not be created.'];
    }

    try {
        $filename = date('Ymd') . '-' . bin2hex(random_bytes(12)) . '.' . $extension;
    } catch (Throwable $exception) {
        return ['ok' => false, 'message' => 'The server could not generate a safe media filename.'];
    }
    $relativePath = $relativeDirectory . '/' . $filename;
    $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($temporaryPath, $absolutePath)) {
        return ['ok' => false, 'message' => $originalName . ': the server could not move the uploaded file.'];
    }

    $mediaType = str_starts_with($mime, 'image/') ? 'image' : 'video';
    $statement = $database->prepare(
        'INSERT INTO public_update_media (update_id, media_type, file_path, original_name, mime_type, file_size, alt_text, caption, sort_order) VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, ?)'
    );
    $statement->bind_param('issssii', $updateId, $mediaType, $relativePath, $originalName, $mime, $fileSize, $sortOrder);
    if (!$statement->execute()) {
        @unlink($absolutePath);
        return ['ok' => false, 'message' => $originalName . ': the media record could not be saved.'];
    }

    return ['ok' => true, 'id' => (int) $database->lastInsertId(), 'path' => $relativePath];
}

function website_admin_delete_media_file(string $relativePath): void
{
    $relativePath = str_replace('\\', '/', trim($relativePath));
    if (!preg_match('#^media/[A-Za-z0-9._/-]+$#', $relativePath) || str_contains($relativePath, '..')) {
        return;
    }
    $absolutePath = (defined('PUBLIC_PATH') ? PUBLIC_PATH : dirname(__DIR__, 2)) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($absolutePath)) {
        @unlink($absolutePath);
    }
}

function website_admin_biography(mixed $value): string
{
    $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));
    return function_exists('mb_substr') ? mb_substr($text, 0, 2000, 'UTF-8') : substr($text, 0, 2000);
}


function website_admin_format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' bytes';
}

website_admin_ensure_hero_video_column($db);

$mediaSchemaReady = website_admin_table_exists($db, 'public_update_media');
$newsletterReady = website_admin_table_exists($db, 'public_newsletter_subscriptions');
$schemaReady = website_admin_table_exists($db, 'public_site_settings')
    && website_admin_table_exists($db, 'public_updates')
    && website_admin_table_exists($db, 'public_contact_messages')
    && $mediaSchemaReady;

// The live-figures gate ships as its own migration, so keep settings saving intact when it has not run yet.
$figuresGateReady = $schemaReady && website_admin_column_exists($db, 'public_site_settings', 'dashboard_figures_public');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && CSRF::validateRequest()) {
    $action = sanitize($_POST['action'] ?? '');
    if (!$schemaReady) {
        $_SESSION['flash_type'] = 'error';
        $_SESSION['flash_message'] = 'Import db/public_website.sql before using website management.';
    } elseif ($action === 'save_settings') {
        $organization = website_admin_clean($_POST['organization_name'] ?? '', 120);
        $email = website_admin_clean($_POST['contact_email'] ?? '', 150);
        $errors = [];
        if ($organization === '') $errors[] = 'Organization name is required.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid public contact email.';

        $heroVideoPath = trim((string) ($settings['hero_video_path'] ?? ''));
        if (isset($_POST['remove_hero_video']) && $_POST['remove_hero_video'] === '1') {
            if ($heroVideoPath !== '' && is_file(PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $heroVideoPath))) {
                @unlink(PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $heroVideoPath));
            }
            $heroVideoPath = '';
        }
        if (isset($_FILES['hero_video']) && (int) ($_FILES['hero_video']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$uploadedPath, $uploadError] = website_admin_store_hero_video($_FILES['hero_video']);
            if ($uploadError !== '') {
                $errors[] = $uploadError;
            } elseif ($uploadedPath !== '') {
                if ($heroVideoPath !== '' && $heroVideoPath !== $uploadedPath && is_file(PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $heroVideoPath))) {
                    @unlink(PUBLIC_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $heroVideoPath));
                }
                $heroVideoPath = $uploadedPath;
            }
        }

        if (!$errors) {
            $values = [
                $organization,
                website_admin_clean($_POST['tagline'] ?? '', 180),
                website_admin_clean($_POST['hero_eyebrow'] ?? '', 160),
                website_admin_clean($_POST['hero_title'] ?? '', 180),
                website_admin_clean($_POST['hero_text'] ?? '', 3000),
                $heroVideoPath,
                website_admin_clean($_POST['about_summary'] ?? '', 3000),
                $email,
                website_admin_clean($_POST['contact_phone'] ?? '', 50),
                website_admin_clean($_POST['contact_address'] ?? '', 255),
                website_admin_https_url((string) ($_POST['facebook_url'] ?? '')),
                website_admin_https_url((string) ($_POST['linkedin_url'] ?? '')),
                website_admin_https_url((string) ($_POST['x_url'] ?? '')),
                website_admin_https_url((string) ($_POST['instagram_url'] ?? '')),
                website_admin_https_url((string) ($_POST['youtube_url'] ?? '')),
            ];
            $columns = 'organization_name=?, tagline=?, hero_eyebrow=?, hero_title=?, hero_text=?, hero_video_path=?, about_summary=?, contact_email=?, contact_phone=?, contact_address=?, facebook_url=?, linkedin_url=?, x_url=?, instagram_url=?, youtube_url=?';
            $types = 'sssssssssssssss';
            if ($figuresGateReady) {
                $columns .= ', dashboard_figures_public=?';
                $values[] = isset($_POST['dashboard_figures_public']) ? '1' : '0';
                $types .= 's';
            }
            $statement = $db->prepare('UPDATE public_site_settings SET ' . $columns . ' WHERE id=1');
            $statement->bind_param($types, ...$values);
            if ($statement->execute()) {
                $_SESSION['flash_type'] = 'success';
                $_SESSION['flash_message'] = 'Public website settings updated.';
            } else {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Website settings could not be saved.';
            }
        } else {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = implode(' ', $errors);
        }
        header('Location: ' . BASE_URL . '/admin/website.php#settings');
        exit;
    } elseif ($action === 'save_story') {
        $id = (int) ($_POST['story_id'] ?? 0);
        $title = website_admin_clean($_POST['title'] ?? '', 200);
        $slug = strtolower(website_admin_clean($_POST['slug'] ?? '', 160));
        if ($slug === '') $slug = strtolower(website_admin_clean((string) preg_replace('/[^a-z0-9]+/i', '-', $title), 160));
        $slug = trim($slug, '-');
        $excerpt = website_admin_clean($_POST['excerpt'] ?? '', 2000);
        $content = website_admin_clean($_POST['content'] ?? '', 30000);
        $category = website_admin_clean($_POST['category'] ?? 'Update', 80);
        $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft';
        $publishedAt = website_admin_clean($_POST['published_at'] ?? '', 30);
        if ($status === 'published' && $publishedAt === '') $publishedAt = date('Y-m-d H:i:s');
        if ($publishedAt !== '') $publishedAt = date('Y-m-d H:i:s', strtotime($publishedAt) ?: time());
        $published = $status === 'published' ? $publishedAt : ($publishedAt !== '' ? $publishedAt : null);
        $errors = [];
        if ($title === '' || $slug === '' || $excerpt === '' || $content === '') $errors[] = 'Title, slug, excerpt and content are required.';
        if ($errors) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = implode(' ', $errors);
            header('Location: ' . BASE_URL . '/admin/website.php#stories');
            exit;
        }

        if ($id > 0) {
            $statement = $db->prepare('UPDATE public_updates SET slug=?, title=?, excerpt=?, content=?, category=?, status=?, published_at=? WHERE id=?');
            $statement->bind_param('sssssssi', $slug, $title, $excerpt, $content, $category, $status, $published, $id);
        } else {
            $statement = $db->prepare('INSERT INTO public_updates (slug, title, excerpt, content, category, status, published_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $statement->bind_param('sssssss', $slug, $title, $excerpt, $content, $category, $status, $published);
        }

        if (!$statement->execute()) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = $statement->error === 'Duplicate entry' ? 'That story slug is already in use.' : 'The story could not be saved.';
            header('Location: ' . BASE_URL . '/admin/website.php#stories');
            exit;
        }

        $storyId = $id > 0 ? $id : (int) $db->lastInsertId();
        $mediaMessages = [];
        $removeIds = array_values(array_filter(array_map('intval', (array) ($_POST['remove_media'] ?? []))));
        if ($mediaSchemaReady && $removeIds) {
            $placeholders = implode(',', array_fill(0, count($removeIds), '?'));
            $params = array_merge([$storyId], $removeIds);
            $types = str_repeat('i', count($params));
            $select = $db->prepare("SELECT id, file_path FROM public_update_media WHERE update_id=? AND id IN ($placeholders)");
            $select->bind_param($types, ...$params);
            $select->execute();
            $mediaResult = $select->get_result();
            $delete = $db->prepare('DELETE FROM public_update_media WHERE id=? AND update_id=?');
            while ($media = $mediaResult instanceof mysqli_result ? $mediaResult->fetch_assoc() : null) {
                $delete->bind_param('ii', $media['id'], $storyId);
                if ($delete->execute()) {
                    website_admin_delete_media_file((string) $media['file_path']);
                }
            }
        }

        $sortOrder = 0;
        if ($mediaSchemaReady) {
            $sortResult = $db->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 AS next_sort FROM public_update_media WHERE update_id=?');
            $sortOrderStatement = $sortResult ?: null;
            if ($sortOrderStatement) {
                $sortOrderStatement->bind_param('i', $storyId);
                $sortOrderStatement->execute();
                $sortOrder = (int) ($sortOrderStatement->get_result()->fetch_assoc()['next_sort'] ?? 0);
            }
            foreach (website_admin_uploaded_files() as $file) {
                $result = website_admin_store_media($db, $storyId, $file, $sortOrder);
                if (($result['ok'] ?? false) && !($result['skipped'] ?? false)) $sortOrder++;
                if (!($result['ok'] ?? false)) $mediaMessages[] = $result['message'] ?? 'A media file could not be uploaded.';
            }
        } elseif (($_FILES['media_files']['name'] ?? []) !== []) {
            $mediaMessages[] = 'Import db/public_website_media.sql before attaching public media.';
        }

        if ($mediaMessages) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'The story was saved, but some media needs attention: ' . implode(' ', $mediaMessages);
        } else {
            $_SESSION['flash_type'] = 'success';
            $_SESSION['flash_message'] = $id > 0 ? 'Public story updated.' : 'Public story created.';
        }
        header('Location: ' . BASE_URL . '/admin/website.php?edit=' . $storyId . '#stories');
        exit;
    } elseif ($action === 'subscriber_status' && $newsletterReady) {
        $id = (int) ($_POST['subscriber_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['active', 'unsubscribed', 'archived'], true) ? $_POST['status'] : 'unsubscribed';
        $statement = $db->prepare('UPDATE public_newsletter_subscriptions SET status=? WHERE id=?');
        $statement->bind_param('si', $status, $id);
        $statement->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Subscriber status updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#subscribers');
        exit;
    } elseif ($action === 'message_status') {
        $id = (int) ($_POST['message_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['new', 'read', 'archived'], true) ? $_POST['status'] : 'read';
        $statement = $db->prepare('UPDATE public_contact_messages SET status=? WHERE id=?');
        $statement->bind_param('si', $status, $id);
        $statement->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Contact message status updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#messages');
        exit;
    } elseif ($action === 'save_program') {
        $programsTableReady = website_admin_table_exists($db, 'public_programs');
        if (!$programsTableReady) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Import db/public_programs.sql before managing programs.';
        } else {
            $id = (int) ($_POST['program_id'] ?? 0);
            $title = website_admin_clean($_POST['program_title'] ?? '', 200);
            $category = in_array($_POST['program_category'] ?? '', ['agriculture', 'enterprises', 'savings', 'skills'], true) ? $_POST['program_category'] : 'agriculture';
            $description = website_admin_clean($_POST['program_description'] ?? '', 2000);
            $featuresRaw = trim((string) ($_POST['program_features'] ?? ''));
            $featuresLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $featuresRaw)), static fn($line) => $line !== ''));
            $features = implode("\n", array_slice($featuresLines, 0, 8));
            $statusLabel = website_admin_clean($_POST['program_status_label'] ?? '', 60);
            if ($statusLabel === '') $statusLabel = 'Active & Operating';
            $isActive = isset($_POST['program_is_active']) ? 1 : 0;
            $sortOrder = max(0, (int) ($_POST['program_sort_order'] ?? 0));
            $errors = [];
            if ($title === '') $errors[] = 'Program title is required.';
            if ($description === '') $errors[] = 'Program description is required.';
            if (!$errors) {
                if ($id > 0) {
                    $statement = $db->prepare('UPDATE public_programs SET title=?, category=?, description=?, features=?, status_label=?, is_active=?, sort_order=? WHERE id=?');
                    $statement->bind_param('sssssiii', $title, $category, $description, $features, $statusLabel, $isActive, $sortOrder, $id);
                } else {
                    $statement = $db->prepare('INSERT INTO public_programs (title, category, description, features, status_label, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
                    $statement->bind_param('sssssii', $title, $category, $description, $features, $statusLabel, $isActive, $sortOrder);
                }
                if ($statement->execute()) {
                    $_SESSION['flash_type'] = 'success';
                    $_SESSION['flash_message'] = 'Program saved. It is now live on the Work page.';
                } else {
                    $_SESSION['flash_type'] = 'error';
                    $_SESSION['flash_message'] = 'Program could not be saved.';
                }
            } else {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = implode(' ', $errors);
            }
        }
        header('Location: ' . BASE_URL . '/admin/website.php#programs');
        exit;
    } elseif ($action === 'toggle_program') {
        $id = (int) ($_POST['program_id'] ?? 0);
        $statement = $db->prepare('UPDATE public_programs SET is_active = 1 - is_active WHERE id=?');
        $statement->bind_param('i', $id);
        $statement->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Program visibility updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#programs');
        exit;
    } elseif ($action === 'delete_program') {
        $id = (int) ($_POST['program_id'] ?? 0);
        $statement = $db->prepare('DELETE FROM public_programs WHERE id=?');
        $statement->bind_param('i', $id);
        $statement->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Program deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#programs');
        exit;
    } elseif ($action === 'save_opening') {
        if (!website_admin_table_exists($db, 'public_team_openings')) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Import db/public_team.sql before managing openings.';
        } else {
            $id = (int) ($_POST['opening_id'] ?? 0);
            $unit = website_admin_clean($_POST['opening_unit'] ?? '', 160);
            $type = in_array($_POST['opening_type'] ?? '', ['enterprise', 'volunteer'], true) ? $_POST['opening_type'] : 'enterprise';
            $title = website_admin_clean($_POST['opening_title'] ?? '', 200);
            $location = website_admin_clean($_POST['opening_location'] ?? '', 160);
            $intake = website_admin_clean($_POST['opening_intake'] ?? '', 160);
            $terms = website_admin_clean($_POST['opening_terms'] ?? '', 2000);
            $resp = implode("\n", array_slice(array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($_POST['opening_resp'] ?? ''))))), 0, 8));
            $elig = implode("\n", array_slice(array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($_POST['opening_elig'] ?? ''))))), 0, 8));
            $isActive = isset($_POST['opening_is_active']) ? 1 : 0;
            $sortOrder = max(0, (int) ($_POST['opening_sort'] ?? 0));
            if ($title === '' || $unit === '') {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Unit and title are required.';
            } elseif ($id > 0) {
                $st = $db->prepare('UPDATE public_team_openings SET unit_label=?, engagement_type=?, title=?, location=?, intake_label=?, terms=?, responsibilities=?, eligibility=?, is_active=?, sort_order=? WHERE id=?');
                $st->bind_param('ssssssssiii', $unit, $type, $title, $location, $intake, $terms, $resp, $elig, $isActive, $sortOrder, $id);
                $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
                $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Opening updated.' : 'Could not save opening.';
            } else {
                $st = $db->prepare('INSERT INTO public_team_openings (unit_label, engagement_type, title, location, intake_label, terms, responsibilities, eligibility, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $st->bind_param('ssssssssii', $unit, $type, $title, $location, $intake, $terms, $resp, $elig, $isActive, $sortOrder);
                $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
                $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Opening added. It is live on Join Our Team.' : 'Could not save opening.';
            }
        }
        header('Location: ' . BASE_URL . '/admin/website.php#team');
        exit;
    } elseif ($action === 'toggle_opening') {
        $id = (int) ($_POST['opening_id'] ?? 0);
        $st = $db->prepare('UPDATE public_team_openings SET is_active = 1 - is_active WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Opening visibility updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#team');
        exit;
    } elseif ($action === 'delete_opening') {
        $id = (int) ($_POST['opening_id'] ?? 0);
        $st = $db->prepare('DELETE FROM public_team_openings WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Opening deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#team');
        exit;
    } elseif ($action === 'save_leader') {
        website_admin_ensure_leadership_table($db);
        $id = (int) ($_POST['leader_id'] ?? 0);
        $page = in_array($_POST['leader_page'] ?? '', ['team', 'board'], true) ? $_POST['leader_page'] : 'team';
        $kind = in_array($_POST['leader_kind'] ?? '', ['person', 'role'], true) ? $_POST['leader_kind'] : 'person';
        $office = website_admin_clean($_POST['leader_office'] ?? '', 200);
        $name = website_admin_clean($_POST['leader_name'] ?? '', 160);
        $outsideTitle = website_admin_clean($_POST['leader_title'] ?? '', 200);
        $responsibility = website_admin_clean($_POST['leader_responsibility'] ?? '', 2000);
        $bio = website_admin_biography($_POST['leader_bio'] ?? '');
        $sortOrder = max(0, min(999, (int) ($_POST['leader_sort'] ?? 0)));
        $isPublished = isset($_POST['leader_published']) ? 1 : 0;
        $consent = isset($_POST['leader_consent']) ? 1 : 0;
        $removePhoto = isset($_POST['leader_remove_photo']) ? 1 : 0;
        $existingRow = null;
        $photoPath = '';
        if ($id > 0) {
            $st = $db->prepare('SELECT * FROM public_leadership WHERE id=? LIMIT 1');
            $st->bind_param('i', $id);
            $st->execute();
            $res = $st->get_result();
            $existingRow = $res instanceof mysqli_result ? ($res->fetch_assoc() ?: null) : null;
            if ($existingRow) $photoPath = (string) ($existingRow['photo_path'] ?? '');
        }
        if ($removePhoto && $photoPath !== '') {
            website_admin_delete_media_file($photoPath);
            $photoPath = '';
        }
        $upload = $_FILES['leader_photo'] ?? null;
        if (is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$stored, $photoError] = website_admin_store_person_photo($upload);
            if ($photoError !== '') {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = $photoError;
                header('Location: ' . BASE_URL . '/admin/website.php#leadership');
                exit;
            }
            if ($stored !== '') {
                if ($photoPath !== '' && $photoPath !== $stored) website_admin_delete_media_file($photoPath);
                $photoPath = $stored;
            }
        }
        $monogram = (string) ($existingRow['monogram'] ?? '');
        if ($monogram === '' || ($existingRow && (string) $existingRow['office'] !== $office)) {
            $monogram = website_admin_monogram($office !== '' ? $office : $name, 'KY');
        }
        $monogram = website_admin_clean($monogram, 10);
        $errors = [];
        if ($office === '') $errors[] = 'Office / role title is required.';
        if ($responsibility === '') $errors[] = 'Responsibility summary is required.';
        if ($kind === 'person' && $name !== '' && !$consent) $errors[] = 'Tick consent before publishing a name.';
        if ($kind === 'person' && $photoPath !== '' && !$consent) $errors[] = 'Tick consent before publishing a photo.';
        if ($kind === 'person' && $bio !== '' && !$consent) $errors[] = 'Tick consent before publishing a biography.';
        if ($errors) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = implode(' ', $errors);
        } elseif ($id > 0 && $existingRow) {
            $st = $db->prepare('UPDATE public_leadership SET page=?, kind=?, office=?, monogram=?, name=?, outside_title=?, responsibility=?, bio=?, photo_path=?, sort_order=?, is_published=?, consent_confirmed=? WHERE id=?');
            $st->bind_param('sssssssssiiii', $page, $kind, $office, $monogram, $name, $outsideTitle, $responsibility, $bio, $photoPath, $sortOrder, $isPublished, $consent, $id);
            $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
            $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Leadership entry updated.' : 'Could not save entry.';
        } else {
            $st = $db->prepare('INSERT INTO public_leadership (page, kind, office, monogram, name, outside_title, responsibility, bio, photo_path, sort_order, is_published, consent_confirmed) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $st->bind_param('sssssssssiii', $page, $kind, $office, $monogram, $name, $outsideTitle, $responsibility, $bio, $photoPath, $sortOrder, $isPublished, $consent);
            $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
            $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Leadership entry added.' : 'Could not save entry.';
        }
        header('Location: ' . BASE_URL . '/admin/website.php#leadership');
        exit;
    } elseif ($action === 'toggle_leader') {
        website_admin_ensure_leadership_table($db);
        $id = (int) ($_POST['leader_id'] ?? 0);
        $st = $db->prepare('UPDATE public_leadership SET is_published = 1 - is_published WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Entry visibility updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#leadership');
        exit;
    } elseif ($action === 'delete_leader') {
        website_admin_ensure_leadership_table($db);
        $id = (int) ($_POST['leader_id'] ?? 0);
        $st = $db->prepare('SELECT photo_path FROM public_leadership WHERE id=? LIMIT 1');
        $st->bind_param('i', $id);
        $st->execute();
        $res = $st->get_result();
        $row = $res instanceof mysqli_result ? ($res->fetch_assoc() ?: null) : null;
        $del = $db->prepare('DELETE FROM public_leadership WHERE id=?');
        $del->bind_param('i', $id);
        $del->execute();
        if ($row && ($row['photo_path'] ?? '') !== '') website_admin_delete_media_file((string) $row['photo_path']);
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Leadership entry deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#leadership');
        exit;
    } elseif ($action === 'save_gallery') {
        if (!website_admin_table_exists($db, 'public_gallery')) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Import db/public_gallery.sql before managing the gallery.';
        } else {
            $id = (int) ($_POST['gallery_id'] ?? 0);
            $category = in_array($_POST['gallery_category'] ?? '', ['agriculture', 'brick', 'labour', 'crafts', 'digital', 'governance'], true) ? $_POST['gallery_category'] : 'agriculture';
            $labels = ['agriculture' => 'Agriculture & Poultry', 'brick' => 'Brick & Construction', 'labour' => 'Farm Labour Brigades', 'crafts' => 'Handcrafts & Fiber', 'digital' => 'Digital Hub & Skills', 'governance' => 'Governance & Assembly'];
            $label = $labels[$category];
            $title = website_admin_clean($_POST['gallery_title'] ?? '', 200);
            $dateLabel = website_admin_clean($_POST['gallery_date'] ?? '', 40);
            $location = website_admin_clean($_POST['gallery_location'] ?? '', 120);
            $description = website_admin_clean($_POST['gallery_description'] ?? '', 2000);
            $detail = website_admin_clean($_POST['gallery_detail'] ?? '', 3000);
            $impact = website_admin_clean($_POST['gallery_impact'] ?? '', 160);
            $members = website_admin_clean($_POST['gallery_members'] ?? '', 500);
            $imageUrl = website_admin_https_url((string) ($_POST['gallery_image'] ?? ''));
            $fallbackUrl = website_admin_https_url((string) ($_POST['gallery_fallback'] ?? ''));
            if ($imageUrl === '') $imageUrl = 'https://picsum.photos/seed/kyedi-' . $id . '/900/600';
            $isActive = isset($_POST['gallery_is_active']) ? 1 : 0;
            $sortOrder = max(0, (int) ($_POST['gallery_sort_order'] ?? 0));
            if ($title === '' || $description === '') {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Title and description are required.';
            } elseif ($id > 0) {
                $st = $db->prepare('UPDATE public_gallery SET category=?, label=?, title=?, date_label=?, location=?, description=?, detail=?, impact=?, members=?, image_url=?, fallback_url=?, is_active=?, sort_order=? WHERE id=?');
                $st->bind_param('sssssssssssiii', $category, $label, $title, $dateLabel, $location, $description, $detail, $impact, $members, $imageUrl, $fallbackUrl, $isActive, $sortOrder, $id);
                $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
                $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Gallery record updated.' : 'Could not save gallery record.';
            } else {
                $st = $db->prepare('INSERT INTO public_gallery (category, label, title, date_label, location, description, detail, impact, members, image_url, fallback_url, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $st->bind_param('sssssssssssii', $category, $label, $title, $dateLabel, $location, $description, $detail, $impact, $members, $imageUrl, $fallbackUrl, $isActive, $sortOrder);
                $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
                $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Gallery record added. It is live on the Gallery page.' : 'Could not save gallery record.';
            }
        }
        header('Location: ' . BASE_URL . '/admin/website.php#gallery');
        exit;
    } elseif ($action === 'toggle_gallery') {
        $id = (int) ($_POST['gallery_id'] ?? 0);
        $st = $db->prepare('UPDATE public_gallery SET is_active = 1 - is_active WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Gallery visibility updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#gallery');
        exit;
    } elseif ($action === 'delete_gallery') {
        $id = (int) ($_POST['gallery_id'] ?? 0);
        $st = $db->prepare('DELETE FROM public_gallery WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Gallery record deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#gallery');
        exit;
    } elseif ($action === 'team_app_status') {
        $id = (int) ($_POST['app_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['new', 'reviewed', 'archived'], true) ? $_POST['status'] : 'reviewed';
        $st = $db->prepare('UPDATE public_team_applications SET status=? WHERE id=?');
        $st->bind_param('si', $status, $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Application status updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#team');
        exit;
    } elseif ($action === 'save_product') {
        if (!website_admin_table_exists($db, 'public_marketplace_products')) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Import db/public_marketplace.sql before managing the marketplace.';
        } else {
            $id = (int) ($_POST['product_id'] ?? 0);
            $category = in_array($_POST['product_category'] ?? '', ['brick', 'poultry', 'labour', 'digital', 'crafts'], true) ? $_POST['product_category'] : 'brick';
            $title = website_admin_clean($_POST['product_title'] ?? '', 200);
            $shortDesc = website_admin_clean($_POST['product_short_desc'] ?? '', 500);
            $detail = website_admin_clean($_POST['product_detail'] ?? '', 3000);
            $unit = website_admin_clean($_POST['product_unit'] ?? 'Units', 60);
            $price = max(0, (float) ($_POST['product_price'] ?? 0));
            $minQty = max(1, (int) ($_POST['product_min_qty'] ?? 1));
            $deliveryFee = max(0, (float) ($_POST['product_delivery_fee'] ?? 0));
            $imageUrl = website_admin_https_url((string) ($_POST['product_image'] ?? ''));
            $fallbackUrl = website_admin_https_url((string) ($_POST['product_fallback'] ?? ''));
            $isActive = isset($_POST['product_is_active']) ? 1 : 0;
            $sortOrder = max(0, (int) ($_POST['product_sort_order'] ?? 0));
            $slug = website_admin_clean($_POST['product_slug'] ?? '', 200);
            if ($slug === '') {
                $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title), '-'));
            }
            if ($title === '') {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = 'Product title is required.';
            } elseif ($id > 0) {
                $st = $db->prepare('UPDATE public_marketplace_products SET category=?, title=?, slug=?, short_desc=?, detail=?, unit=?, price=?, min_qty=?, delivery_fee=?, image_url=?, fallback_url=?, is_active=?, sort_order=? WHERE id=?');
                $st->bind_param('ssssssdidssiii', $category, $title, $slug, $shortDesc, $detail, $unit, $price, $minQty, $deliveryFee, $imageUrl, $fallbackUrl, $isActive, $sortOrder, $id);
                $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
                $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Product updated.' : 'Could not save product.';
            } else {
                $st = $db->prepare('INSERT INTO public_marketplace_products (category, title, slug, short_desc, detail, unit, price, min_qty, delivery_fee, image_url, fallback_url, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $st->bind_param('ssssssdidssii', $category, $title, $slug, $shortDesc, $detail, $unit, $price, $minQty, $deliveryFee, $imageUrl, $fallbackUrl, $isActive, $sortOrder);
                $_SESSION['flash_type'] = $st->execute() ? 'success' : 'error';
                $_SESSION['flash_message'] = $_SESSION['flash_type'] === 'success' ? 'Product added. It is live on the Marketplace desk.' : 'Could not save product.';
            }
        }
        header('Location: ' . BASE_URL . '/admin/website.php#marketplace');
        exit;
    } elseif ($action === 'toggle_product') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $st = $db->prepare('UPDATE public_marketplace_products SET is_active = 1 - is_active WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Product visibility updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#marketplace');
        exit;
    } elseif ($action === 'delete_product') {
        $id = (int) ($_POST['product_id'] ?? 0);
        $st = $db->prepare('DELETE FROM public_marketplace_products WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Product deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#marketplace');
        exit;
    } elseif ($action === 'order_status') {
        if (!website_admin_table_exists($db, 'public_marketplace_orders')) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Import db/public_marketplace.sql before managing orders.';
        } else {
            $id = (int) ($_POST['order_id'] ?? 0);
            $status = in_array($_POST['status'] ?? '', ['received', 'processing', 'ready_dispatch', 'completed', 'cancelled'], true) ? $_POST['status'] : 'received';
            $st = $db->prepare('UPDATE public_marketplace_orders SET status=? WHERE id=?');
            $st->bind_param('si', $status, $id);
            $st->execute();
            $_SESSION['flash_type'] = 'success';
            $_SESSION['flash_message'] = 'Order status updated.';
        }
        header('Location: ' . BASE_URL . '/admin/website.php#marketplace');
        exit;
    } elseif ($action === 'delete_order') {
        $id = (int) ($_POST['order_id'] ?? 0);
        $st = $db->prepare('DELETE FROM public_marketplace_orders WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Order deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#marketplace');
        exit;
    }
    } elseif ($action === 'save_registry_doc') {
        if (!website_admin_table_exists($db, 'public_registry_documents')) {
            $_SESSION['flash_type'] = 'error';
            $_SESSION['flash_message'] = 'Import db/public_registry.sql and db/public_registry_seed.sql first.';
        } else {
            $docId = (int) ($_POST['doc_id'] ?? 0);
            $docCode = strtoupper(trim((string) ($_POST['doc_code'] ?? '')));
            $docCode = trim(preg_replace('/[^A-Z0-9\-]+/', '-', $docCode), '-');
            $docCategory = in_array($_POST['doc_category'] ?? '', ['constitution','audit','resolutions','forms','handbooks'], true) ? $_POST['doc_category'] : 'constitution';
            $docTitle = website_admin_clean($_POST['doc_title'] ?? '', 255);
            $docSummary = website_admin_clean($_POST['doc_summary'] ?? '', 2000);
            $provLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', trim((string) ($_POST['doc_provisions'] ?? '')))), static fn($l) => $l !== ''));
            $docProvisions = implode("\n", array_slice($provLines, 0, 12));
            $docFormat = in_array(strtoupper(trim((string) ($_POST['doc_format'] ?? 'PDF'))), ['PDF','DOC','XLS','ZIP'], true) ? strtoupper(trim((string) ($_POST['doc_format'] ?? 'PDF'))) : 'PDF';
            $docSize = website_admin_clean($_POST['doc_size'] ?? '', 20);
            $docPages = max(0, (int) ($_POST['doc_pages'] ?? 0));
            $docPageLabel = website_admin_clean($_POST['doc_page_label'] ?? '', 40);
            if ($docPageLabel === '' && $docPages > 0) $docPageLabel = $docPages . ' Pages';
            $docPublishLabel = website_admin_clean($_POST['doc_publish_label'] ?? '', 60);
            $docSignatory = website_admin_clean($_POST['doc_signatory'] ?? '', 160);
            $docFileUrl = substr(trim((string) ($_POST['doc_file_url'] ?? '')), 0, 500);
            if ($docFileUrl !== '' && !preg_match('#^(https://|public/|media/|uploads/)#i', $docFileUrl)) $docFileUrl = '';
            $docExtract = substr(trim(strip_tags((string) ($_POST['doc_extract'] ?? ''))), 0, 20000);
            $docPublished = isset($_POST['doc_is_published']) ? 1 : 0;
            $docSort = max(0, (int) ($_POST['doc_sort'] ?? 0));
            $docErrors = [];
            if ($docCode === '') $docErrors[] = 'Registry code is required.';
            if ($docTitle === '') $docErrors[] = 'Title is required.';
            if ($docSummary === '') $docErrors[] = 'Summary is required.';
            if (!$docErrors) {
                if ($docId > 0) {
                    $st = $db->prepare('UPDATE public_registry_documents SET registry_code=?, category=?, title=?, summary=?, provisions=?, file_format=?, file_size_label=?, page_count=?, page_label=?, publish_label=?, signatory=?, file_url=?, extract_text=?, is_published=?, sort_order=? WHERE id=?');
                    $st->bind_param('sssssssissssiiii', $docCode, $docCategory, $docTitle, $docSummary, $docProvisions, $docFormat, $docSize, $docPages, $docPageLabel, $docPublishLabel, $docSignatory, $docFileUrl, $docExtract, $docPublished, $docSort, $docId);
                    $ok = $st->execute();
                    $_SESSION['flash_type'] = $ok ? 'success' : 'error';
                    $_SESSION['flash_message'] = $ok ? 'Registry document updated.' : (strpos((string)$st->error,'Duplicate') !== false ? 'That registry code is already in use.' : 'Could not save.');
                } else {
                    $st = $db->prepare('INSERT INTO public_registry_documents (registry_code, category, title, summary, provisions, file_format, file_size_label, page_count, page_label, publish_label, signatory, file_url, extract_text, is_published, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $st->bind_param('sssssssissssiii', $docCode, $docCategory, $docTitle, $docSummary, $docProvisions, $docFormat, $docSize, $docPages, $docPageLabel, $docPublishLabel, $docSignatory, $docFileUrl, $docExtract, $docPublished, $docSort);
                    $ok = $st->execute();
                    $_SESSION['flash_type'] = $ok ? 'success' : 'error';
                    $_SESSION['flash_message'] = $ok ? 'Registry document added. It is live on the Program Dashboard.' : (strpos((string)$st->error,'Duplicate') !== false ? 'That registry code is already in use.' : 'Could not save.');
                }
            } else {
                $_SESSION['flash_type'] = 'error';
                $_SESSION['flash_message'] = implode(' ', $docErrors);
            }
        }
        header('Location: ' . BASE_URL . '/admin/website.php#registry');
        exit;
    } elseif ($action === 'toggle_registry_doc') {
        $id = (int) ($_POST['doc_id'] ?? 0);
        $st = $db->prepare('UPDATE public_registry_documents SET is_published = 1 - is_published WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Document visibility updated.';
        header('Location: ' . BASE_URL . '/admin/website.php#registry');
        exit;
    } elseif ($action === 'delete_registry_doc') {
        $id = (int) ($_POST['doc_id'] ?? 0);
        $st = $db->prepare('DELETE FROM public_registry_documents WHERE id=?');
        $st->bind_param('i', $id);
        $st->execute();
        $_SESSION['flash_type'] = 'success';
        $_SESSION['flash_message'] = 'Registry document deleted.';
        header('Location: ' . BASE_URL . '/admin/website.php#registry');
        exit;
    }

$settings = [];
$updates = [];
$messages = [];
$subscribers = [];
$programs = [];
$programsReady = false;
$editingProgram = null;
$teamOpenings = [];
$teamReady = false;
$editingOpening = null;
$teamApps = [];
$galleryRows = [];
$galleryReady = false;
$editingGallery = null;
$leaders = [];
$leadersReady = false;
$editingLeader = null;
$products = [];
$productsReady = false;
$editingProduct = null;
$orders = [];
$ordersReady = false;
$registryDocs = [];
$registryReady = false;
$editingDoc = null;
$counts['registry'] = 0;
$publishedStories = 0;
$draftStories = 0;
$newMessages = 0;
$newSubscribers = 0;
$socialConfigured = 0;
$publicBase = rtrim((string) (getenv('KYEDI_PUBLIC_URL') ?: (defined('PUBLIC_URL') ? PUBLIC_URL : SITE_URL)), '/');
$readiness = [];
if ($schemaReady) {
    $settingsResult = $db->query('SELECT * FROM public_site_settings WHERE id=1');
    $settings = $settingsResult instanceof mysqli_result ? ($settingsResult->fetch_assoc() ?: []) : [];
    $updates = $db->query('SELECT * FROM public_updates ORDER BY COALESCE(published_at, created_at) DESC LIMIT 50');
    $messages = $db->query('SELECT * FROM public_contact_messages ORDER BY created_at DESC LIMIT 30');
    $publishedStories = (int) ($db->query("SELECT COUNT(*) AS total FROM public_updates WHERE status = 'published'")->fetch_assoc()['total'] ?? 0);
    if (website_admin_table_exists($db, 'public_programs')) {
        $programsReady = true;
        $programs = $db->query('SELECT * FROM public_programs ORDER BY sort_order ASC, id ASC LIMIT 100');
        $editProgramId = (int) ($_GET['edit_program'] ?? 0);
        if ($editProgramId > 0) {
            $editStatement = $db->prepare('SELECT * FROM public_programs WHERE id=? LIMIT 1');
            $editStatement->bind_param('i', $editProgramId);
            $editStatement->execute();
            $editResult = $editStatement->get_result();
            $editingProgram = $editResult instanceof mysqli_result ? ($editResult->fetch_assoc() ?: null) : null;
        }
    }
    if (website_admin_table_exists($db, 'public_team_openings')) {
        $teamReady = true;
        $teamOpenings = $db->query('SELECT * FROM public_team_openings ORDER BY sort_order ASC, id ASC LIMIT 100');
        $editOpeningId = (int) ($_GET['edit_opening'] ?? 0);
        if ($editOpeningId > 0) {
            $editOp = $db->prepare('SELECT * FROM public_team_openings WHERE id=? LIMIT 1');
            $editOp->bind_param('i', $editOpeningId);
            $editOp->execute();
            $editOpRes = $editOp->get_result();
            $editingOpening = $editOpRes instanceof mysqli_result ? ($editOpRes->fetch_assoc() ?: null) : null;
        }
    }
    if (website_admin_table_exists($db, 'public_team_applications')) {
        $teamApps = $db->query('SELECT * FROM public_team_applications ORDER BY created_at DESC LIMIT 50');
    }
    website_admin_ensure_leadership_table($db);
    if (website_admin_table_exists($db, 'public_leadership')) {
        $leadersReady = true;
        $countRow = $db->query('SELECT COUNT(*) AS total FROM public_leadership');
        $leaderTotal = (int) (($countRow instanceof mysqli_result ? $countRow->fetch_assoc() : null)['total'] ?? 0);
        if ($leaderTotal === 0) {
            $seed = [
                ['team', 'person', 'Chairperson', 'CH', 'Chairs the General Assembly and Executive Committee, provides overall leadership and represents KYEDI in official engagements.', '', 0],
                ['team', 'person', 'Vice Chairperson', 'VC', 'Deputises for the Chairperson, supports oversight of decisions and follows up agreed action points.', '', 1],
                ['team', 'person', 'General Secretary', 'GS', 'Keeps official records, correspondence, the membership register and meeting documentation.', '', 2],
                ['team', 'person', 'Assistant Secretary', 'AS', 'Supports records, meeting notices and minutes, and helps members with official information.', '', 3],
                ['team', 'person', 'Treasurer', 'TR', 'Maintains income and expenditure records, coordinates savings and reports on accountability.', '', 4],
                ['team', 'role', 'Communications & ICT', 'CI', 'Website, social media, digital records and practical ICT skills training.', '', 10],
                ['team', 'role', 'Enterprise & investment', 'EI', 'Income-generating activities, market linkages and responsible business practice.', '', 11],
                ['team', 'role', 'Finance & savings', 'FS', 'Savings groups, budgeting, financial records and accountability.', '', 12],
                ['team', 'role', 'Membership & training', 'MT', 'Recruitment, induction, member support and practical skills training.', '', 13],
                ['team', 'role', 'Monitoring & reporting', 'MR', 'Tracking activities, results and lessons so members and partners can see progress.', '', 14],
                ['team', 'role', 'Safeguarding & welfare', 'SW', 'Protecting participants, responding to concerns and supporting member wellbeing.', '', 15],
                ['board', 'person', 'Chairperson', 'CH', 'Chairs the General Assembly and the Executive Committee, provides overall leadership and represents KYEDI in official engagements.', '', 0],
                ['board', 'person', 'Vice Chairperson', 'VC', 'Deputises for the Chairperson, supports the oversight of decisions and follows up on agreed action points.', '', 1],
                ['board', 'person', 'General Secretary', 'GS', 'Keeps official records and correspondence, maintains the membership register and prepares meeting documentation.', '', 2],
                ['board', 'person', 'Assistant Secretary', 'AS', 'Supports records, meeting notices and minutes, and helps members obtain official information.', '', 3],
                ['board', 'person', 'Treasurer', 'TR', 'Maintains income and expenditure records, coordinates the savings work and reports to members on accountability.', '', 4],
                ['board', 'role', 'General Assembly', 'GA', 'The supreme authority of the organisation. All members take part, approve the constitution and elect the Executive Committee.', '', 10],
                ['board', 'role', 'Executive Committee', 'EC', 'Elected offices that lead day-to-day management, take decisions between General Assembly meetings and keep the records.', '', 11],
                ['board', 'role', 'Functional committees', 'FC', 'Finance and savings, enterprise, membership and training, ICT and communications, and safeguarding groups that support the offices.', '', 12],
            ];
            $ins = $db->prepare("INSERT INTO public_leadership (page, kind, office, monogram, responsibility, bio, sort_order, is_published, consent_confirmed) VALUES (?, ?, ?, ?, ?, ?, ?, 1, 0)");
            foreach ($seed as [$pg, $kd, $off, $mg, $resp, $b, $so]) {
                $ins->bind_param('ssssssi', $pg, $kd, $off, $mg, $resp, $b, $so);
                $ins->execute();
            }
        }
        $leaders = $db->query("SELECT * FROM public_leadership ORDER BY page ASC, kind DESC, sort_order ASC, id ASC LIMIT 200");
        $editLeaderId = (int) ($_GET['edit_leader'] ?? 0);
        if ($editLeaderId > 0) {
            $editLd = $db->prepare('SELECT * FROM public_leadership WHERE id=? LIMIT 1');
            $editLd->bind_param('i', $editLeaderId);
            $editLd->execute();
            $editLdRes = $editLd->get_result();
            $editingLeader = $editLdRes instanceof mysqli_result ? ($editLdRes->fetch_assoc() ?: null) : null;
        }
    }
    if (website_admin_table_exists($db, 'public_gallery')) {
        $galleryReady = true;
        $galleryRows = $db->query('SELECT * FROM public_gallery ORDER BY sort_order ASC, id ASC LIMIT 100');
        $editGalleryId = (int) ($_GET['edit_gallery'] ?? 0);
        if ($editGalleryId > 0) {
            $editGal = $db->prepare('SELECT * FROM public_gallery WHERE id=? LIMIT 1');
            $editGal->bind_param('i', $editGalleryId);
            $editGal->execute();
            $editGalRes = $editGal->get_result();
            $editingGallery = $editGalRes instanceof mysqli_result ? ($editGalRes->fetch_assoc() ?: null) : null;
        }
    }
    if (website_admin_table_exists($db, 'public_marketplace_products')) {
        $productsReady = true;
        $products = $db->query('SELECT * FROM public_marketplace_products ORDER BY sort_order ASC, id ASC LIMIT 200');
        $editProductId = (int) ($_GET['edit_product'] ?? 0);
        if ($editProductId > 0) {
            $editProd = $db->prepare('SELECT * FROM public_marketplace_products WHERE id=? LIMIT 1');
            $editProd->bind_param('i', $editProductId);
            $editProd->execute();
            $editProdRes = $editProd->get_result();
            $editingProduct = $editProdRes instanceof mysqli_result ? ($editProdRes->fetch_assoc() ?: null) : null;
        }
    }
    if (website_admin_table_exists($db, 'public_marketplace_orders')) {
        $ordersReady = true;
        $orders = $db->query('SELECT * FROM public_marketplace_orders ORDER BY created_at DESC, id DESC LIMIT 200');
    }
    if (website_admin_table_exists($db, 'public_registry_documents')) {
        $registryReady = true;
        $regRes = $db->query('SELECT * FROM public_registry_documents ORDER BY sort_order ASC, id ASC LIMIT 200');
        if ($regRes instanceof mysqli_result) {
            while ($regRow = $regRes->fetch_assoc()) {
                $registryDocs[] = $regRow;
            }
        }
        $regCnt = $db->query('SELECT COUNT(*) AS total FROM public_registry_documents WHERE is_published = 1');
        if ($regCnt instanceof mysqli_result) {
            $counts['registry'] = (int) ($regCnt->fetch_assoc()['total'] ?? 0);
        }
        $editDocId = (int) ($_GET['edit_doc'] ?? 0);
        if ($editDocId > 0) {
            foreach ($registryDocs as $candidate) {
                if ((int) $candidate['id'] === $editDocId) {
                    $editingDoc = $candidate;
                    break;
                }
            }
        }
    }
    $draftStories = (int) ($db->query("SELECT COUNT(*) AS total FROM public_updates WHERE status = 'draft'")->fetch_assoc()['total'] ?? 0);
    $newMessages = (int) ($db->query("SELECT COUNT(*) AS total FROM public_contact_messages WHERE status = 'new'")->fetch_assoc()['total'] ?? 0);
    if ($newsletterReady) {
        $subscribers = $db->query('SELECT * FROM public_newsletter_subscriptions ORDER BY created_at DESC LIMIT 50');
        $newSubscribers = (int) ($db->query("SELECT COUNT(*) AS total FROM public_newsletter_subscriptions WHERE status = 'active'")->fetch_assoc()['total'] ?? 0);
    }
    foreach (['facebook_url', 'instagram_url', 'x_url', 'linkedin_url', 'youtube_url'] as $socialField) {
        if (!empty($settings[$socialField])) $socialConfigured++;
    }
    $readiness = [
        ['label' => 'Identity & homepage', 'ready' => !empty($settings['organization_name']) && !empty($settings['hero_title']), 'detail' => 'Organisation name and homepage message'],
        ['label' => 'Public contact channel', 'ready' => !empty($settings['contact_email']) || !empty($settings['contact_phone']) || !empty($settings['contact_address']), 'detail' => 'Add an official email or phone number'],
        ['label' => 'Social profiles', 'ready' => $socialConfigured === 5, 'detail' => $socialConfigured . ' of 5 official profile URLs configured'],
        ['label' => 'Published stories', 'ready' => $publishedStories > 0, 'detail' => $publishedStories . ' published · ' . $draftStories . ' draft'],
        ['label' => 'Dashboard figures', 'ready' => $figuresGateReady && !empty($settings['dashboard_figures_public']), 'detail' => !$figuresGateReady ? 'Import db/public_website_dashboard_figures.sql to unlock' : (!empty($settings['dashboard_figures_public']) ? 'Live figures published on the dashboard' : 'Hidden until approved for public use')],
        ['label' => 'Donation instructions', 'ready' => false, 'detail' => 'Waiting for approved official payment details'],
    ];
}

ob_start();
?>
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Public website management</h2>
        <p class="text-sm text-gray-500 mt-1">Only settings and stories on this page are available to the public website.</p>
    </div>
    <a href="<?php echo htmlspecialchars($publicBase, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
        <i class="fa-solid fa-arrow-up-right-from-square"></i> Open public website
    </a>
</div>

<section id="overview" class="mb-8 space-y-5">
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">Site status</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $schemaReady ? 'Connected' : 'Setup needed'; ?></p><p class="mt-1 text-xs text-gray-500">Public publishing layer</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">Published</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $publishedStories; ?></p><p class="mt-1 text-xs text-gray-500">Public stories</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">In progress</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $draftStories; ?></p><p class="mt-1 text-xs text-gray-500">Draft stories</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">Inbox</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $newMessages; ?></p><p class="mt-1 text-xs text-gray-500">New enquiries</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">Programs</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $programsReady && $programs instanceof mysqli_result ? $programs->num_rows : 0; ?></p><p class="mt-1 text-xs text-gray-500">Live on the Work page</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">Gallery</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $galleryReady && $galleryRows instanceof mysqli_result ? $galleryRows->num_rows : 0; ?></p><p class="mt-1 text-xs text-gray-500">Live field records</p></div>
        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"><p class="text-xs font-bold uppercase tracking-wide text-gray-400">Registry</p><p class="mt-2 text-2xl font-bold text-gray-800"><?php echo $registryReady ? count($registryDocs) : 0; ?></p><p class="mt-1 text-xs text-gray-500"><?php echo $counts['registry']; ?> published documents</p></div>
    </div>
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.15fr_.85fr]">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between gap-3"><div><h2 class="font-bold text-gray-800">Launch checklist</h2><p class="mt-1 text-sm text-gray-500">A quick view of what is ready for the public.</p></div><a href="#settings" class="text-sm font-semibold text-blue-600">Manage settings</a></div>
            <?php if ($schemaReady): ?><div class="grid gap-2 sm:grid-cols-2">
                <?php foreach ($readiness as $item): ?><div class="flex items-start gap-3 rounded-lg bg-gray-50 p-3"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full text-xs font-bold <?php echo $item['ready'] ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'; ?>"><?php echo $item['ready'] ? '✓' : '!'; ?></span><div><p class="text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-500"><?php echo htmlspecialchars($item['detail'], ENT_QUOTES, 'UTF-8'); ?></p></div></div><?php endforeach; ?>
            </div><?php else: ?><p class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800">Import the public website migration to activate the checklist.</p><?php endif; ?>
        </div>
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <h2 class="font-bold text-gray-800">Quick links</h2><p class="mt-1 text-sm text-gray-500">Open a public page or jump to a workspace.</p>
            <div class="mt-4 grid grid-cols-2 gap-2 text-sm"><a href="<?php echo htmlspecialchars($publicBase, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Homepage ↗</a><a href="<?php echo htmlspecialchars($publicBase . '/donate.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Donate ↗</a><a href="<?php echo htmlspecialchars($publicBase . '/impact.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Our impact ↗</a><a href="<?php echo htmlspecialchars($publicBase . '/program-dashboard.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Dashboard ↗</a><a href="<?php echo htmlspecialchars($publicBase . '/marketplace.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Marketplace ↗</a><a href="#stories" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Stories</a><a href="#messages" class="rounded-lg border border-gray-200 p-3 font-semibold text-gray-700 hover:bg-gray-50">Messages</a></div>
        </div>
    </div>
    <nav class="flex flex-wrap gap-2 rounded-xl border border-gray-200 bg-white p-3 text-sm font-semibold shadow-sm"><a href="#overview" class="rounded-lg bg-blue-50 px-3 py-2 text-blue-700">Overview</a><a href="#settings" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Settings</a><a href="#programs" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Programs</a><a href="#gallery" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Gallery</a><a href="#team" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Team</a><a href="#leadership" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Leadership</a><a href="#marketplace" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Marketplace</a><a href="#registry" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Registry</a><a href="#stories" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Stories</a><a href="#messages" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-50">Messages</a></nav>
</section>

<?php if (!$schemaReady): ?>
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-amber-900">
        <h3 class="font-bold">Website database setup required</h3>
        <p class="mt-2">Import <code class="font-bold">portal/db/kyedi_db.sql</code> into your MySQL database, then reload this page. The public website tables (<code>public_site_settings</code>, <code>public_updates</code>, <code>public_contact_messages</code> and related tables) are included in that dump. No existing internal data is changed by this migration.</p>
    </div>
<?php else: ?>

<section id="settings" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5">
        <h2 class="text-lg font-bold text-gray-800">Public identity and homepage content</h2>
        <p class="text-sm text-gray-500">These values appear in the public header, homepage and contact page. Sensitive internal information must not be entered here.</p>
    </div>
    <form method="POST" enctype="multipart/form-data" class="space-y-5">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_settings">
        <input type="hidden" name="MAX_FILE_SIZE" value="52428800">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div><label class="form-label">Organization name</label><input class="form-control" name="organization_name" maxlength="120" required value="<?php echo htmlspecialchars($settings['organization_name'] ?? 'KYEDI', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">Tagline</label><input class="form-control" name="tagline" maxlength="180" value="<?php echo htmlspecialchars($settings['tagline'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="md:col-span-2"><label class="form-label">Homepage eyebrow</label><input class="form-control" name="hero_eyebrow" maxlength="160" value="<?php echo htmlspecialchars($settings['hero_eyebrow'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="md:col-span-2"><label class="form-label">Homepage title</label><input class="form-control" name="hero_title" maxlength="180" value="<?php echo htmlspecialchars($settings['hero_title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="md:col-span-2"><label class="form-label">Homepage introduction</label><textarea class="form-control" name="hero_text" rows="3" maxlength="3000"><?php echo htmlspecialchars($settings['hero_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div class="md:col-span-2 rounded-lg border border-gray-200 bg-gray-50 p-4">
                <label class="form-label">Homepage background video</label>
                <p class="mt-1 text-xs text-gray-500">Upload an MP4, WebM or OGV file (max 50 MB). This replaces the bundled demo video on the homepage hero section.</p>
                <?php $currentVideo = trim((string) ($settings['hero_video_path'] ?? '')); ?>
                <?php if ($currentVideo !== ''): ?>
                    <div class="mt-3 flex items-center gap-3 rounded-md border border-green-200 bg-green-50 px-3 py-2">
                        <i class="fa-solid fa-circle-check text-green-600"></i>
                        <span class="text-sm text-green-800">Current video: <?php echo htmlspecialchars(basename($currentVideo), ENT_QUOTES, 'UTF-8'); ?></span>
                        <video class="ml-auto h-16 rounded shadow-sm" muted preload="metadata" controls>
                            <source src="<?php echo htmlspecialchars($publicBase . '/' . $currentVideo, ENT_QUOTES, 'UTF-8'); ?>" type="<?php echo htmlspecialchars(website_admin_hero_video_type($currentVideo), ENT_QUOTES, 'UTF-8'); ?>">
                        </video>
                    </div>
                    <label class="mt-2 flex items-center gap-2">
                        <input class="h-4 w-4 rounded border-gray-300" type="checkbox" name="remove_hero_video" value="1">
                        <span class="text-sm text-gray-700">Remove this video and revert to the bundled demo video</span>
                    </label>
                <?php endif; ?>
                <input class="mt-3 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-blue-600 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-blue-700" type="file" name="hero_video" accept="video/mp4,video/webm,video/ogg,.mp4,.webm,.ogv">
            </div>
            <div class="md:col-span-2"><label class="form-label">About summary</label><textarea class="form-control" name="about_summary" rows="3" maxlength="3000"><?php echo htmlspecialchars($settings['about_summary'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div><label class="form-label">Public email</label><input class="form-control" type="email" name="contact_email" maxlength="150" value="<?php echo htmlspecialchars($settings['contact_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">Public phone</label><input class="form-control" name="contact_phone" maxlength="50" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="md:col-span-2"><label class="form-label">Public address</label><input class="form-control" name="contact_address" maxlength="255" value="<?php echo htmlspecialchars($settings['contact_address'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div class="md:col-span-2 rounded-lg border border-gray-200 bg-gray-50 p-4">
                <?php if ($figuresGateReady): ?>
                    <label class="flex items-start gap-3">
                        <input class="mt-1 h-4 w-4 shrink-0 rounded border-gray-300" type="checkbox" name="dashboard_figures_public" value="1" <?php echo empty($settings['dashboard_figures_public']) ? '' : 'checked'; ?>>
                        <span>
                            <span class="block text-sm font-semibold text-gray-800">Publish live figures on the Program Dashboard</span>
                            <span class="mt-1 block text-xs text-gray-500">Shows verified member, programme and partner counts on the public dashboard. Switch on only after the figures have been checked and approved for public use. Leave off to keep the "coming soon" placeholder.</span>
                        </span>
                    </label>
                <?php else: ?>
                    <p class="text-sm font-semibold text-gray-800">Program Dashboard figures: switch unavailable</p>
                    <p class="mt-1 text-xs text-gray-500">Import <code class="font-bold">db/public_website_dashboard_figures.sql</code> to unlock the approval switch for live public figures.</p>
                <?php endif; ?>
            </div>
            <div><label class="form-label">Facebook URL</label><input class="form-control" type="url" name="facebook_url" maxlength="255" placeholder="https://facebook.com/..." value="<?php echo htmlspecialchars($settings['facebook_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">LinkedIn URL</label><input class="form-control" type="url" name="linkedin_url" maxlength="255" placeholder="https://linkedin.com/company/..." value="<?php echo htmlspecialchars($settings['linkedin_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">X URL</label><input class="form-control" type="url" name="x_url" maxlength="255" placeholder="https://x.com/..." value="<?php echo htmlspecialchars($settings['x_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">Instagram URL</label><input class="form-control" type="url" name="instagram_url" maxlength="255" placeholder="https://instagram.com/..." value="<?php echo htmlspecialchars($settings['instagram_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">YouTube URL</label><input class="form-control" type="url" name="youtube_url" maxlength="255" placeholder="https://youtube.com/..." value="<?php echo htmlspecialchars($settings['youtube_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
        </div>
        <button class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700" type="submit"><i class="fa-solid fa-save mr-2"></i>Save website settings</button>
    </form>
</section>

<?php
$editing = null;
$editingMedia = [];
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editStatement = $db->prepare('SELECT * FROM public_updates WHERE id=?');
    $editStatement->bind_param('i', $editId);
    $editStatement->execute();
    $editing = $editStatement->get_result()->fetch_assoc() ?: null;

    if ($editing && $mediaSchemaReady) {
        $mediaStatement = $db->prepare('SELECT * FROM public_update_media WHERE update_id=? ORDER BY sort_order, id');
        $mediaStatement->bind_param('i', $editId);
        $mediaStatement->execute();
        $editingMedia = $mediaStatement->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<?php // Programs manager: cards shown on the public Work page. ?>
<section id="programs" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Empowerment programs · Work page</h2><p class="text-sm text-gray-500">Cards appear under KYEDI Empowerment Programs. Uncheck Show on website to hide without deleting.</p></div>
        <div class="flex gap-3"><a href="<?php echo htmlspecialchars($publicBase . '/work.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-blue-600">View Work page</a><?php if ($editingProgram): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#programs" class="text-sm font-semibold text-blue-600">Cancel editing</a><?php endif; ?></div>
    </div>
    <?php if (!$programsReady): ?>
    <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Import <code>db/public_programs.sql</code> to enable program management.</div>
    <?php else: ?>
    <form method="POST" class="rounded-xl border border-gray-200 bg-gray-50 p-5">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_program">
        <input type="hidden" name="program_id" value="<?php echo (int) ($editingProgram['id'] ?? 0); ?>">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Program title *</label><input type="text" name="program_title" required maxlength="200" value="<?php echo htmlspecialchars($editingProgram['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Agriculture, Poultry & Agro-Livestock" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Filter category *</label><select name="program_category" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="agriculture" <?php echo (($editingProgram['category'] ?? 'agriculture') === 'agriculture') ? 'selected' : ''; ?>>Agriculture and Poultry</option><option value="enterprises" <?php echo (($editingProgram['category'] ?? '') === 'enterprises') ? 'selected' : ''; ?>>Enterprises and Labour</option><option value="savings" <?php echo (($editingProgram['category'] ?? '') === 'savings') ? 'selected' : ''; ?>>Savings and Finance</option><option value="skills" <?php echo (($editingProgram['category'] ?? '') === 'skills') ? 'selected' : ''; ?>>Skills and Digital</option></select></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Status badge</label><input type="text" name="program_status_label" maxlength="60" value="<?php echo htmlspecialchars($editingProgram['status_label'] ?? 'Active & Operating', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Description *</label><textarea name="program_description" required rows="3" maxlength="2000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingProgram['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Key features (one per line, max 8)</label><textarea name="program_features" rows="4" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingProgram['features'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Display order</label><input type="number" name="program_sort_order" min="0" max="999" value="<?php echo (int) ($editingProgram['sort_order'] ?? 0); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"><label class="mt-3 flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="program_is_active" value="1" <?php echo (!isset($editingProgram) || !empty($editingProgram['is_active'])) ? 'checked' : ''; ?> class="h-4 w-4"> Show on website</label></div>
        </div>
        <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700"><?php echo $editingProgram ? 'Update program' : 'Add program'; ?></button>
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border border-gray-200">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><th class="px-3 py-3">Program</th><th class="px-3 py-3">Category</th><th class="px-3 py-3">Visibility</th><th class="px-3 py-3 text-right">Actions</th></tr></thead>
            <tbody>
            <?php if (!$programs || $programs->num_rows === 0): ?><tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No programs yet. Add the first one above.</td></tr><?php endif; ?>
            <?php while ($programRow = $programs->fetch_assoc()): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-3 py-3"><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($programRow['title'], ENT_QUOTES, 'UTF-8'); ?></p></td>
                    <td class="px-3 py-3 text-gray-500"><?php echo htmlspecialchars($programRow['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo !empty($programRow['is_active']) ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700'; ?>"><?php echo !empty($programRow['is_active']) ? 'Visible' : 'Hidden'; ?></span></td>
                    <td class="px-3 py-3 text-right whitespace-nowrap"><a class="font-semibold text-blue-600 hover:text-blue-800" href="<?php echo BASE_URL; ?>/admin/website.php?edit_program=<?php echo (int) $programRow['id']; ?>#programs">Edit</a><form method="POST" class="ml-2 inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_program"><input type="hidden" name="program_id" value="<?php echo (int) $programRow['id']; ?>"><button type="submit" class="font-semibold text-amber-600 hover:text-amber-800"><?php echo !empty($programRow['is_active']) ? 'Hide' : 'Show'; ?></button></form><form method="POST" class="ml-2 inline" onsubmit="return confirm('Delete this program?');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_program"><input type="hidden" name="program_id" value="<?php echo (int) $programRow['id']; ?>"><button type="submit" class="font-semibold text-red-600 hover:text-red-800">Delete</button></form></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php // Gallery manager: field records shown on public/gallery.php. ?>
<section id="gallery" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Field gallery · Gallery page</h2><p class="text-sm text-gray-500">Photo records with impact metrics and members on duty.</p></div>
        <div class="flex gap-3"><a href="<?php echo htmlspecialchars($publicBase . '/gallery.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-blue-600">View Gallery page</a><?php if ($editingGallery): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#gallery" class="text-sm font-semibold text-blue-600">Cancel editing</a><?php endif; ?></div>
    </div>
    <?php if (!$galleryReady): ?>
    <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Import <code>db/public_gallery.sql</code> then the two seed files to enable gallery management.</div>
    <?php else: ?>
    <form method="POST" class="rounded-xl border border-gray-200 bg-gray-50 p-5">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_gallery">
        <input type="hidden" name="gallery_id" value="<?php echo (int) ($editingGallery['id'] ?? 0); ?>">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Photo title *</label><input type="text" name="gallery_title" required maxlength="200" value="<?php echo htmlspecialchars($editingGallery['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Filter category *</label><select name="gallery_category" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="agriculture" <?php echo (($editingGallery['category'] ?? 'agriculture') === 'agriculture') ? 'selected' : ''; ?>>Agriculture and Poultry</option><option value="brick" <?php echo (($editingGallery['category'] ?? '') === 'brick') ? 'selected' : ''; ?>>Brick and Construction</option><option value="labour" <?php echo (($editingGallery['category'] ?? '') === 'labour') ? 'selected' : ''; ?>>Farm Labour Brigades</option><option value="crafts" <?php echo (($editingGallery['category'] ?? '') === 'crafts') ? 'selected' : ''; ?>>Handcrafts and Fiber</option><option value="digital" <?php echo (($editingGallery['category'] ?? '') === 'digital') ? 'selected' : ''; ?>>Digital Hub and Skills</option><option value="governance" <?php echo (($editingGallery['category'] ?? '') === 'governance') ? 'selected' : ''; ?>>Governance and Assembly</option></select></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Impact metric</label><input type="text" name="gallery_impact" maxlength="160" value="<?php echo htmlspecialchars($editingGallery['impact'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Date label</label><input type="text" name="gallery_date" maxlength="40" value="<?php echo htmlspecialchars($editingGallery['date_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Village / location</label><input type="text" name="gallery_location" maxlength="120" value="<?php echo htmlspecialchars($editingGallery['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Card description *</label><textarea name="gallery_description" required rows="2" maxlength="2000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingGallery['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Inspector detail</label><textarea name="gallery_detail" rows="3" maxlength="3000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingGallery['detail'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Members (comma separated)</label><input type="text" name="gallery_members" maxlength="500" value="<?php echo htmlspecialchars($editingGallery['members'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Photo URL (https)</label><input type="url" name="gallery_image" maxlength="500" value="<?php echo htmlspecialchars($editingGallery['image_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Fallback URL (https)</label><input type="url" name="gallery_fallback" maxlength="500" value="<?php echo htmlspecialchars($editingGallery['fallback_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Display order</label><input type="number" name="gallery_sort_order" min="0" max="999" value="<?php echo (int) ($editingGallery['sort_order'] ?? 0); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"><label class="mt-3 flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="gallery_is_active" value="1" <?php echo (!isset($editingGallery) || !empty($editingGallery['is_active'])) ? 'checked' : ''; ?> class="h-4 w-4"> Show on website</label></div>
        </div>
        <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700"><?php echo $editingGallery ? 'Update record' : 'Add record'; ?></button>
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border border-gray-200">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><th class="px-3 py-3">Record</th><th class="px-3 py-3">Category</th><th class="px-3 py-3">Visibility</th><th class="px-3 py-3 text-right">Actions</th></tr></thead>
            <tbody>
            <?php if (!$galleryRows || $galleryRows->num_rows === 0): ?><tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No gallery records yet.</td></tr><?php endif; ?>
            <?php while ($galRow = $galleryRows->fetch_assoc()): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-3 py-3"><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($galRow['title'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-400"><?php echo htmlspecialchars($galRow['location'], ENT_QUOTES, 'UTF-8'); ?></p></td>
                    <td class="px-3 py-3 text-gray-500"><?php echo htmlspecialchars($galRow['label'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo !empty($galRow['is_active']) ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700'; ?>"><?php echo !empty($galRow['is_active']) ? 'Visible' : 'Hidden'; ?></span></td>
                    <td class="px-3 py-3 text-right whitespace-nowrap"><a class="font-semibold text-blue-600" href="<?php echo BASE_URL; ?>/admin/website.php?edit_gallery=<?php echo (int) $galRow['id']; ?>#gallery">Edit</a><form method="POST" class="ml-2 inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_gallery"><input type="hidden" name="gallery_id" value="<?php echo (int) $galRow['id']; ?>"><button type="submit" class="font-semibold text-amber-600"><?php echo !empty($galRow['is_active']) ? 'Hide' : 'Show'; ?></button></form><form method="POST" class="ml-2 inline" onsubmit="return confirm('Delete this gallery record?');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_gallery"><input type="hidden" name="gallery_id" value="<?php echo (int) $galRow['id']; ?>"><button type="submit" class="font-semibold text-red-600">Delete</button></form></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section id="team" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Team openings · Join Our Team page</h2><p class="text-sm text-gray-500">Paid shifts and volunteer mentorships. Applications land below for review.</p></div>
        <div class="flex gap-3"><a href="<?php echo htmlspecialchars($publicBase . '/membership.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-blue-600">View page</a><?php if ($editingOpening): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#team" class="text-sm font-semibold text-blue-600">Cancel editing</a><?php endif; ?></div>
    </div>
    <?php if (!$teamReady): ?>
    <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Import <code>db/public_team.sql</code> to enable team management.</div>
    <?php else: ?>
    <form method="POST" class="rounded-xl border border-gray-200 bg-gray-50 p-5">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_opening">
        <input type="hidden" name="opening_id" value="<?php echo (int) ($editingOpening['id'] ?? 0); ?>">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Unit label *</label><input type="text" name="opening_unit" required maxlength="160" value="<?php echo htmlspecialchars($editingOpening['unit_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Role title *</label><input type="text" name="opening_title" required maxlength="200" value="<?php echo htmlspecialchars($editingOpening['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Type</label><select name="opening_type" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="enterprise" <?php echo (($editingOpening['engagement_type'] ?? 'enterprise') === 'enterprise') ? 'selected' : ''; ?>>Paid Enterprise Shift</option><option value="volunteer" <?php echo (($editingOpening['engagement_type'] ?? '') === 'volunteer') ? 'selected' : ''; ?>>Volunteer Mentorship</option></select></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Location</label><input type="text" name="opening_location" maxlength="160" value="<?php echo htmlspecialchars($editingOpening['location'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Intake label</label><input type="text" name="opening_intake" maxlength="160" value="<?php echo htmlspecialchars($editingOpening['intake_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Terms</label><input type="text" name="opening_terms" maxlength="2000" value="<?php echo htmlspecialchars($editingOpening['terms'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Responsibilities (one per line)</label><textarea name="opening_resp" rows="4" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingOpening['responsibilities'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Eligibility (one per line)</label><textarea name="opening_elig" rows="4" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingOpening['eligibility'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        </div>
        <div class="mt-3 flex items-center gap-4"><label class="flex items-center gap-2 text-sm text-gray-700"><input type="checkbox" name="opening_is_active" value="1" <?php echo (!isset($editingOpening) || !empty($editingOpening['is_active'])) ? 'checked' : ''; ?> class="h-4 w-4"> Show on website</label><label class="text-sm text-gray-700">Order <input type="number" name="opening_sort" min="0" max="999" value="<?php echo (int) ($editingOpening['sort_order'] ?? 0); ?>" class="w-20 rounded-lg border border-gray-300 px-2 py-1"></label></div>
        <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700"><?php echo $editingOpening ? 'Update opening' : 'Add opening'; ?></button>
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border border-gray-200">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><th class="px-3 py-3">Opening</th><th class="px-3 py-3">Type</th><th class="px-3 py-3">Visibility</th><th class="px-3 py-3 text-right">Actions</th></tr></thead>
            <tbody>
            <?php if (!$teamOpenings || $teamOpenings->num_rows === 0): ?><tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No openings yet.</td></tr><?php endif; ?>
            <?php while ($opRow = $teamOpenings->fetch_assoc()): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-3 py-3"><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($opRow['title'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-400"><?php echo htmlspecialchars($opRow['unit_label'], ENT_QUOTES, 'UTF-8'); ?></p></td>
                    <td class="px-3 py-3 text-gray-500"><?php echo htmlspecialchars($opRow['engagement_type'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo !empty($opRow['is_active']) ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700'; ?>"><?php echo !empty($opRow['is_active']) ? 'Visible' : 'Hidden'; ?></span></td>
                    <td class="px-3 py-3 text-right whitespace-nowrap"><a class="font-semibold text-blue-600" href="<?php echo BASE_URL; ?>/admin/website.php?edit_opening=<?php echo (int) $opRow['id']; ?>#team">Edit</a><form method="POST" class="ml-2 inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_opening"><input type="hidden" name="opening_id" value="<?php echo (int) $opRow['id']; ?>"><button type="submit" class="font-semibold text-amber-600"><?php echo !empty($opRow['is_active']) ? 'Hide' : 'Show'; ?></button></form><form method="POST" class="ml-2 inline" onsubmit="return confirm('Delete this opening?');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_opening"><input type="hidden" name="opening_id" value="<?php echo (int) $opRow['id']; ?>"><button type="submit" class="font-semibold text-red-600">Delete</button></form></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-6">
        <h3 class="font-bold text-gray-800">Team applications inbox</h3>
        <p class="text-sm text-gray-500">Expressions of interest from Join Our Team. Personal data — keep inside KMES.</p>
        <?php if (!$teamApps || $teamApps->num_rows === 0): ?>
        <div class="mt-3 rounded-lg bg-gray-50 p-6 text-center text-sm text-gray-500">No team applications yet.</div>
        <?php else: ?>
        <div class="mt-3 space-y-3">
        <?php while ($app = $teamApps->fetch_assoc()): ?>
            <details class="rounded-lg border <?php echo $app['status'] === 'new' ? 'border-blue-300 bg-blue-50/40' : 'border-gray-200'; ?>">
                <summary class="cursor-pointer list-none px-5 py-4"><div class="flex flex-wrap items-center justify-between gap-3"><div><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($app['full_name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($app['target_role'] ?: $app['pathway'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-500"><?php echo htmlspecialchars($app['phone'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars($app['village'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo date('d M Y', strtotime($app['created_at'])); ?></p></div><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo $app['status'] === 'new' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700'; ?>"><?php echo ucfirst($app['status']); ?></span></div></summary>
                <div class="border-t border-gray-200 px-5 py-4 text-sm text-gray-700"><p><strong>Pathway:</strong> <?php echo htmlspecialchars($app['pathway'], ENT_QUOTES, 'UTF-8'); ?> · <strong>Availability:</strong> <?php echo htmlspecialchars($app['availability'], ENT_QUOTES, 'UTF-8'); ?></p><p class="mt-2"><strong>Motivation:</strong> <?php echo nl2br(htmlspecialchars($app['motivation'], ENT_QUOTES, 'UTF-8')); ?></p>
                <form method="POST" class="mt-3 flex items-center gap-2"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="team_app_status"><input type="hidden" name="app_id" value="<?php echo (int) $app['id']; ?>"><select name="status" class="rounded-lg border border-gray-300 px-2 py-1 text-sm"><option value="new" <?php echo $app['status'] === 'new' ? 'selected' : ''; ?>>New</option><option value="reviewed" <?php echo $app['status'] === 'reviewed' ? 'selected' : ''; ?>>Reviewed</option><option value="archived" <?php echo $app['status'] === 'archived' ? 'selected' : ''; ?>>Archived</option></select><button type="submit" class="rounded-lg bg-gray-800 px-3 py-1.5 text-sm font-semibold text-white">Update</button></form></div>
            </details>
        <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>

<section id="leadership" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Leadership team &amp; Board</h2><p class="text-sm text-gray-500">Upload a photo and enter the approved details. A name, photo or biography is only shown on the public Team / Board pages after you tick the consent box.</p></div>
        <?php if ($editingLeader): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#leadership" class="text-sm font-semibold text-blue-600"><i class="fa-solid fa-xmark mr-1"></i>Cancel editing</a><?php endif; ?>
    </div>
    <?php if (!$leadersReady): ?>
    <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Leadership storage is unavailable.</div>
    <?php else: ?>
    <form method="POST" enctype="multipart/form-data" class="rounded-xl border border-gray-200 bg-gray-50 p-5" id="leader-form">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_leader">
        <input type="hidden" name="leader_id" value="<?php echo (int) ($editingLeader['id'] ?? 0); ?>">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Shows on *</label><select name="leader_page" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="team" <?php echo (($editingLeader['page'] ?? 'team') === 'team') ? 'selected' : ''; ?>>Leadership team page (team.php)</option><option value="board" <?php echo (($editingLeader['page'] ?? '') === 'board') ? 'selected' : ''; ?>>Board page (board.php)</option></select></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Entry type *</label><select name="leader_kind" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="person" <?php echo (($editingLeader['kind'] ?? 'person') === 'person') ? 'selected' : ''; ?>>Person (office holder)</option><option value="role" <?php echo (($editingLeader['kind'] ?? '') === 'role') ? 'selected' : ''; ?>>Role / committee (no person)</option></select></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Office / role title *</label><input type="text" name="leader_office" required maxlength="200" value="<?php echo htmlspecialchars($editingLeader['office'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Chairperson" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Person name (only with consent)</label><input type="text" name="leader_name" maxlength="160" value="<?php echo htmlspecialchars($editingLeader['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Leave empty until consent + approval" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Outside / professional title (Board)</label><input type="text" name="leader_title" maxlength="200" value="<?php echo htmlspecialchars($editingLeader['outside_title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Teacher, Health Worker" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Display order</label><input type="number" name="leader_sort" min="0" max="999" value="<?php echo (int) ($editingLeader['sort_order'] ?? 0); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Responsibility summary * (always public)</label><textarea name="leader_responsibility" rows="2" maxlength="2000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingLeader['responsibility'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Approved biography (only with consent)</label><textarea name="leader_bio" rows="3" maxlength="2000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingLeader['bio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Photo (JPG/PNG/GIF/WebP, max 5MB)</label><input type="file" name="leader_photo" accept="image/jpeg,image/png,image/gif,image/webp" class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2"></div>
        </div>
        <div class="mt-3 flex flex-wrap gap-4 text-sm">
            <?php if (!empty($editingLeader['photo_path'])): ?><label class="flex items-center gap-2 text-gray-700"><input type="checkbox" name="leader_remove_photo" value="1" class="rounded">Remove current photo</label><?php endif; ?>
            <label class="flex items-center gap-2 font-semibold text-gray-700"><input type="checkbox" name="leader_published" value="1" <?php echo ((int) ($editingLeader['is_published'] ?? 1)) ? 'checked' : ''; ?> class="rounded">Published (visible on public page)</label>
            <label class="flex items-center gap-2 font-semibold text-gray-700"><input type="checkbox" name="leader_consent" value="1" <?php echo ((int) ($editingLeader['consent_confirmed'] ?? 0)) ? 'checked' : ''; ?> class="rounded">Consent + ExCo approval confirmed</label>
        </div>
        <p class="mt-2 text-xs text-gray-500">Keep the box unticked for vacant offices: only the office title, responsibility summary and monogram appear publicly. Never upload signatures, NINs, or private records.</p>
        <div class="mt-4"><button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white"><i class="fa-solid fa-save mr-1"></i><?php echo $editingLeader ? 'Update entry' : 'Add entry'; ?></button></div>
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Page / entry</th><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Details</th><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Status</th><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            <?php if (!($leaders instanceof mysqli_result) || $leaders->num_rows === 0): ?>
                <tr><td colspan="4" class="px-4 py-4 text-gray-500">No entries yet. Add the first office or role above.</td></tr>
            <?php else: while ($ld = $leaders->fetch_assoc()): ?>
                <tr>
                    <td class="px-4 py-3"><span class="font-semibold text-gray-800"><?php echo $ld['page'] === 'board' ? 'Board' : 'Team'; ?> · <?php echo htmlspecialchars($ld['office'], ENT_QUOTES, 'UTF-8'); ?></span><br><span class="text-xs text-gray-500"><?php echo $ld['kind'] === 'role' ? 'Role / committee' : 'Person'; ?> · order <?php echo (int) $ld['sort_order']; ?><?php echo ($ld['name'] ?? '') !== '' ? ' · ' . htmlspecialchars($ld['name'], ENT_QUOTES, 'UTF-8') : ''; ?></span></td>
                    <td class="px-4 py-3 text-xs text-gray-600"><?php echo htmlspecialchars(mb_substr($ld['responsibility'] ?? '', 0, 120), ENT_QUOTES, 'UTF-8'); ?><?php echo !empty($ld['photo_path']) ? '<br><span class="text-green-700">Photo attached</span>' : ''; ?></td>
                    <td class="px-4 py-3 text-xs"><?php echo ((int) $ld['is_published']) ? '<span class="rounded bg-green-100 px-2 py-0.5 font-semibold text-green-700">Published</span>' : '<span class="rounded bg-gray-200 px-2 py-0.5 font-semibold text-gray-600">Hidden</span>'; ?> <?php echo ((int) ($ld['consent_confirmed'] ?? 0)) ? '<span class="rounded bg-blue-100 px-2 py-0.5 font-semibold text-blue-700">Consent OK</span>' : '<span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-amber-700">Office only</span>'; ?></td>
                    <td class="px-4 py-3"><div class="flex gap-2">
                        <a href="<?php echo BASE_URL; ?>/admin/website.php?edit_leader=<?php echo (int) $ld['id']; ?>#leadership" class="text-blue-600 text-xs font-semibold">Edit</a>
                        <form method="POST" class="inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_leader"><input type="hidden" name="leader_id" value="<?php echo (int) $ld['id']; ?>"><button class="text-amber-600 text-xs font-semibold"><?php echo ((int) $ld['is_published']) ? 'Hide' : 'Show'; ?></button></form>
                        <form method="POST" class="inline" onsubmit="return confirm('Delete this entry?')"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_leader"><input type="hidden" name="leader_id" value="<?php echo (int) $ld['id']; ?>"><button class="text-red-600 text-xs font-semibold">Delete</button></form>
                    </div></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section id="marketplace" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Community marketplace · Booking desk</h2><p class="text-sm text-gray-500">Products and services shown on the public Marketplace &amp; Booking Desk, plus live community orders. Uncheck Show on website to hide an item without deleting it.</p></div>
        <div class="flex gap-3"><a href="<?php echo htmlspecialchars($publicBase . '/marketplace.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-blue-600">View Marketplace desk</a><?php if ($editingProduct): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#marketplace" class="text-sm font-semibold text-blue-600">Cancel editing</a><?php endif; ?></div>
    </div>
    <?php if (!$productsReady): ?>
    <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Import <code>db/public_marketplace.sql</code> to enable catalogue and order management.</div>
    <?php else: ?>
    <form method="POST" class="rounded-xl border border-gray-200 bg-gray-50 p-5">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_product">
        <input type="hidden" name="product_id" value="<?php echo (int) ($editingProduct['id'] ?? 0); ?>">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Product / service title *</label><input type="text" name="product_title" required maxlength="200" value="<?php echo htmlspecialchars($editingProduct['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="e.g. Standard Fired Clay Construction Bricks" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Enterprise *</label><select name="product_category" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="brick" <?php echo (($editingProduct['category'] ?? 'brick') === 'brick') ? 'selected' : ''; ?>>Brick Works</option><option value="poultry" <?php echo (($editingProduct['category'] ?? '') === 'poultry') ? 'selected' : ''; ?>>Poultry &amp; Fertilizer</option><option value="labour" <?php echo (($editingProduct['category'] ?? '') === 'labour') ? 'selected' : ''; ?>>Farm Labour Brigades</option><option value="digital" <?php echo (($editingProduct['category'] ?? '') === 'digital') ? 'selected' : ''; ?>>Digital Hub</option><option value="crafts" <?php echo (($editingProduct['category'] ?? '') === 'crafts') ? 'selected' : ''; ?>>Handicrafts Guild</option></select></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Unit label</label><input type="text" name="product_unit" maxlength="60" value="<?php echo htmlspecialchars($editingProduct['unit'] ?? 'Units', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Bricks, Crates, Acres, Pages" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Short description</label><textarea name="product_short_desc" rows="2" maxlength="500" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingProduct['short_desc'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Full specification</label><textarea name="product_detail" rows="4" maxlength="3000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingProduct['detail'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Unit price (UGX)</label><input type="number" name="product_price" min="0" step="0.01" value="<?php echo htmlspecialchars((string) ($editingProduct['price'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Minimum quantity</label><input type="number" name="product_min_qty" min="1" value="<?php echo (int) ($editingProduct['min_qty'] ?? 1); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Delivery fee (UGX)</label><input type="number" name="product_delivery_fee" min="0" step="0.01" value="<?php echo htmlspecialchars((string) ($editingProduct['delivery_fee'] ?? '0'), ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Display order</label><input type="number" name="product_sort_order" min="0" max="999" value="<?php echo (int) ($editingProduct['sort_order'] ?? 0); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Image URL (https)</label><input type="url" name="product_image" value="<?php echo htmlspecialchars($editingProduct['image_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://…" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div><label class="mb-1 block text-sm font-semibold text-gray-700">Fallback image URL (https)</label><input type="url" name="product_fallback" value="<?php echo htmlspecialchars($editingProduct['fallback_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://…" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
            <div class="md:col-span-2 flex items-center gap-2"><input type="checkbox" id="product_is_active" name="product_is_active" value="1" <?php echo (!$editingProduct || !empty($editingProduct['is_active'])) ? 'checked' : ''; ?> class="h-4 w-4 rounded border-gray-300"><label for="product_is_active" class="text-sm font-semibold text-gray-700">Show on website</label></div>
        </div>
        <button type="submit" class="mt-4 rounded-lg bg-blue-600 px-5 py-2.5 font-semibold text-white hover:bg-blue-700"><?php echo $editingProduct ? 'Update product' : 'Add product'; ?></button>
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border border-gray-200">
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><th class="px-3 py-3">Product / service</th><th class="px-3 py-3">Enterprise</th><th class="px-3 py-3">Price</th><th class="px-3 py-3">Visibility</th><th class="px-3 py-3 text-right">Actions</th></tr></thead>
            <tbody>
            <?php if (!$products instanceof mysqli_result || $products->num_rows === 0): ?><tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">No products yet. Add the first one above.</td></tr><?php endif; ?>
            <?php if ($products instanceof mysqli_result): while ($productRow = $products->fetch_assoc()): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-3 py-3"><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($productRow['title'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-500"><?php echo htmlspecialchars($productRow['unit'], ENT_QUOTES, 'UTF-8'); ?> · min <?php echo (int) $productRow['min_qty']; ?></p></td>
                    <td class="px-3 py-3 text-gray-500"><?php echo htmlspecialchars($productRow['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="px-3 py-3 text-gray-700">UGX <?php echo number_format((float) $productRow['price'], 2); ?></td>
                    <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo !empty($productRow['is_active']) ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700'; ?>"><?php echo !empty($productRow['is_active']) ? 'Visible' : 'Hidden'; ?></span></td>
                    <td class="px-3 py-3 text-right whitespace-nowrap"><a class="font-semibold text-blue-600 hover:text-blue-800" href="<?php echo BASE_URL; ?>/admin/website.php?edit_product=<?php echo (int) $productRow['id']; ?>#marketplace">Edit</a><form method="POST" class="ml-2 inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_product"><input type="hidden" name="product_id" value="<?php echo (int) $productRow['id']; ?>"><button type="submit" class="font-semibold text-amber-600 hover:text-amber-800"><?php echo !empty($productRow['is_active']) ? 'Hide' : 'Show'; ?></button></form><form method="POST" class="ml-2 inline" onsubmit="return confirm('Delete this product?');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_product"><input type="hidden" name="product_id" value="<?php echo (int) $productRow['id']; ?>"><button type="submit" class="font-semibold text-red-600 hover:text-red-800">Delete</button></form></td>
                </tr>
            <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-6">
        <h3 class="font-bold text-gray-800">Live community orders</h3>
        <p class="text-sm text-gray-500">Bookings placed on the public desk. Update the status so customers can track progress, or remove a test entry.</p>
        <?php if (!$ordersReady): ?>
        <div class="mt-3 rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Import <code>db/public_marketplace.sql</code> to view and manage orders.</div>
        <?php elseif (!$orders instanceof mysqli_result || $orders->num_rows === 0): ?>
        <div class="mt-3 rounded-lg bg-gray-50 p-6 text-center text-sm text-gray-500">No orders have been placed yet.</div>
        <?php else: ?>
        <div class="mt-3 overflow-x-auto rounded-xl border border-gray-200">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500"><th class="px-3 py-3">Reference</th><th class="px-3 py-3">Item</th><th class="px-3 py-3">Client</th><th class="px-3 py-3">Total</th><th class="px-3 py-3">Status</th><th class="px-3 py-3 text-right">Actions</th></tr></thead>
                <tbody>
                <?php while ($orderRow = $orders->fetch_assoc()): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="px-3 py-3 font-semibold text-gray-800 whitespace-nowrap"><?php echo htmlspecialchars($orderRow['order_reference'], ENT_QUOTES, 'UTF-8'); ?><p class="text-xs font-normal text-gray-500"><?php echo date('d M Y', strtotime($orderRow['created_at'])); ?></p></td>
                        <td class="px-3 py-3 text-gray-700"><?php echo htmlspecialchars($orderRow['product_title'], ENT_QUOTES, 'UTF-8'); ?><p class="text-xs text-gray-500"><?php echo (int) $orderRow['quantity']; ?> × <?php echo htmlspecialchars($orderRow['unit'], ENT_QUOTES, 'UTF-8'); ?></p></td>
                        <td class="px-3 py-3 text-gray-500"><?php echo htmlspecialchars($orderRow['client_name'], ENT_QUOTES, 'UTF-8'); ?><p class="text-xs"><?php echo htmlspecialchars($orderRow['village'], ENT_QUOTES, 'UTF-8'); ?></p></td>
                        <td class="px-3 py-3 text-gray-700 whitespace-nowrap">UGX <?php echo number_format((float) $orderRow['total_amount'], 2); ?></td>
                        <td class="px-3 py-3"><form method="POST" class="flex items-center gap-2"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="order_status"><input type="hidden" name="order_id" value="<?php echo (int) $orderRow['id']; ?>"><select name="status" class="rounded-lg border border-gray-300 px-2 py-1 text-sm"><option value="received" <?php echo $orderRow['status'] === 'received' ? 'selected' : ''; ?>>Received</option><option value="processing" <?php echo $orderRow['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option><option value="ready_dispatch" <?php echo $orderRow['status'] === 'ready_dispatch' ? 'selected' : ''; ?>>Ready for dispatch</option><option value="completed" <?php echo $orderRow['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="cancelled" <?php echo $orderRow['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option></select><button type="submit" class="rounded-lg bg-gray-800 px-3 py-1.5 text-xs font-semibold text-white">Update</button></form></td>
                        <td class="px-3 py-3 text-right"><form method="POST" class="inline" onsubmit="return confirm('Delete this order record?');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_order"><input type="hidden" name="order_id" value="<?php echo (int) $orderRow['id']; ?>"><button type="submit" class="font-semibold text-red-600 hover:text-red-800">Delete</button></form></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<section id="registry" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Accountability registry</h2><p class="text-sm text-gray-500">Certified documents on the public Program Dashboard. Unpublished items stay hidden.</p></div>
        <div class="flex items-center gap-3">
            <?php if ($editingDoc): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#registry" class="text-sm font-semibold text-blue-600"><i class="fa-solid fa-xmark mr-1"></i>Cancel editing</a><?php endif; ?>
            <a href="<?php echo htmlspecialchars($publicBase . '/program-dashboard.php', ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="text-sm font-semibold text-blue-600">View public page</a>
        </div>
    </div>
    <?php if (!$registryReady): ?>
        <div class="rounded-lg bg-amber-50 p-5 text-sm text-amber-800">Import <code>db/public_registry.sql</code> and <code>db/public_registry_seed.sql</code> to manage the registry.</div>
    <?php else: ?>
    <form method="POST" class="grid gap-4 md:grid-cols-2">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_registry_doc">
        <input type="hidden" name="doc_id" value="<?php echo (int) ($editingDoc['id'] ?? 0); ?>">
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Registry code *</label><input type="text" name="doc_code" maxlength="60" required placeholder="KYEDI-CONST-2025-v1" value="<?php echo htmlspecialchars($editingDoc['registry_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Category *</label><select name="doc_category" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option value="constitution" <?php echo ($editingDoc['category'] ?? '') === 'constitution' ? 'selected' : ''; ?>>Constitution & Bylaws</option><option value="audit" <?php echo ($editingDoc['category'] ?? '') === 'audit' ? 'selected' : ''; ?>>Audit & Financial</option><option value="resolutions" <?php echo ($editingDoc['category'] ?? '') === 'resolutions' ? 'selected' : ''; ?>>Governance Resolutions</option><option value="forms" <?php echo ($editingDoc['category'] ?? '') === 'forms' ? 'selected' : ''; ?>>Offline Forms</option><option value="handbooks" <?php echo ($editingDoc['category'] ?? '') === 'handbooks' ? 'selected' : ''; ?>>Farmer Handbooks</option></select></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Title *</label><input type="text" name="doc_title" maxlength="255" required value="<?php echo htmlspecialchars($editingDoc['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Summary * (card text)</label><textarea name="doc_summary" rows="2" maxlength="2000" required class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingDoc['summary'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Core provisions (one per line, max 12)</label><textarea name="doc_provisions" rows="3" maxlength="2000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingDoc['provisions'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Format</label><select name="doc_format" class="w-full rounded-lg border border-gray-300 px-3 py-2"><option>PDF</option><option <?php echo ($editingDoc['file_format'] ?? '') === 'DOC' ? 'selected' : ''; ?>>DOC</option><option <?php echo ($editingDoc['file_format'] ?? '') === 'XLS' ? 'selected' : ''; ?>>XLS</option><option <?php echo ($editingDoc['file_format'] ?? '') === 'ZIP' ? 'selected' : ''; ?>>ZIP</option></select></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Size label (e.g. 1.4 MB)</label><input type="text" name="doc_size" maxlength="20" value="<?php echo htmlspecialchars($editingDoc['file_size_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Pages (number)</label><input type="number" name="doc_pages" min="0" max="9999" value="<?php echo (int) ($editingDoc['page_count'] ?? 0); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Published label (e.g. January 2025)</label><input type="text" name="doc_publish_label" maxlength="60" value="<?php echo htmlspecialchars($editingDoc['publish_label'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Signatory / authority</label><input type="text" name="doc_signatory" maxlength="160" value="<?php echo htmlspecialchars($editingDoc['signatory'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div><label class="mb-1 block text-sm font-semibold text-gray-700">Sort order</label><input type="number" name="doc_sort" min="0" value="<?php echo (int) ($editingDoc['sort_order'] ?? 0); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">File link (https:// or public/media/ — empty hides Download)</label><input type="text" name="doc_file_url" maxlength="500" value="<?php echo htmlspecialchars($editingDoc['file_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2"></div>
        <div class="md:col-span-2"><label class="mb-1 block text-sm font-semibold text-gray-700">Read Extract text</label><textarea name="doc_extract" rows="5" maxlength="20000" class="w-full rounded-lg border border-gray-300 px-3 py-2"><?php echo htmlspecialchars($editingDoc['extract_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
        <div class="md:col-span-2"><label class="flex items-center gap-2 font-semibold text-gray-700"><input type="checkbox" name="doc_is_published" value="1" <?php echo ((int) ($editingDoc['is_published'] ?? 1)) ? 'checked' : ''; ?> class="rounded">Published (visible on Program Dashboard)</label></div>
        <div class="md:col-span-2"><button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white"><i class="fa-solid fa-save mr-1"></i><?php echo $editingDoc ? 'Update document' : 'Publish document'; ?></button></div>
    </form>
    <div class="mt-5 overflow-x-auto rounded-xl border border-gray-200">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Document</th><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Category</th><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Status</th><th class="px-4 py-2 text-left text-xs font-semibold uppercase text-gray-500">Actions</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
            <?php if (empty($registryDocs)): ?>
                <tr><td colspan="4" class="px-4 py-4 text-gray-500">No documents yet. Add the first one above.</td></tr>
            <?php else: foreach ($registryDocs as $doc): ?>
                <tr>
                    <td class="px-4 py-3"><span class="font-mono text-xs text-gray-500"><?php echo htmlspecialchars($doc['registry_code'], ENT_QUOTES, 'UTF-8'); ?></span><br><span class="font-semibold text-gray-800"><?php echo htmlspecialchars($doc['title'], ENT_QUOTES, 'UTF-8'); ?></span><br><span class="text-xs text-gray-500">order <?php echo (int) $doc['sort_order']; ?><?php echo $doc['page_label'] !== '' ? ' · ' . htmlspecialchars($doc['page_label'], ENT_QUOTES, 'UTF-8') : ''; ?></span></td>
                    <td class="px-4 py-3 text-xs text-gray-600"><?php echo htmlspecialchars($doc['category'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="px-4 py-3 text-xs"><?php echo ((int) $doc['is_published']) ? '<span class="rounded bg-green-100 px-2 py-0.5 font-bold text-green-700">Published</span>' : '<span class="rounded bg-gray-200 px-2 py-0.5 font-bold text-gray-600">Hidden</span>'; ?></td>
                    <td class="px-4 py-3 text-xs whitespace-nowrap"><a class="font-semibold text-blue-600 hover:text-blue-800" href="<?php echo BASE_URL; ?>/admin/website.php?edit_doc=<?php echo (int) $doc['id']; ?>#registry">Edit</a><form method="POST" class="ml-2 inline"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="toggle_registry_doc"><input type="hidden" name="doc_id" value="<?php echo (int) $doc['id']; ?>"><button type="submit" class="font-semibold text-amber-600 hover:text-amber-800"><?php echo ((int) $doc['is_published']) ? 'Hide' : 'Show'; ?></button></form><form method="POST" class="ml-2 inline" onsubmit="return confirm('Delete this document?');"><?php echo CSRF::getTokenField(); ?><input type="hidden" name="action" value="delete_registry_doc"><input type="hidden" name="doc_id" value="<?php echo (int) $doc['id']; ?>"><button type="submit" class="font-semibold text-red-600 hover:text-red-800">Delete</button></form></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<section id="stories" class="mb-8 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h2 class="text-lg font-bold text-gray-800">Public stories and updates</h2><p class="text-sm text-gray-500">Drafts remain private. Only items marked Published appear on the public Stories page.</p></div>
        <?php if ($editing): ?><a href="<?php echo BASE_URL; ?>/admin/website.php#stories" class="text-sm font-semibold text-blue-600"><i class="fa-solid fa-xmark mr-1"></i>Cancel editing</a><?php endif; ?>
    </div>
    <form method="POST" enctype="multipart/form-data" class="rounded-xl border border-gray-200 bg-gray-50 p-5">
        <?php echo CSRF::getTokenField(); ?>
        <input type="hidden" name="action" value="save_story">
        <input type="hidden" name="story_id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div><label class="form-label">Title *</label><input class="form-control" name="title" maxlength="200" required value="<?php echo htmlspecialchars($editing['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">URL slug *</label><input class="form-control" name="slug" maxlength="160" placeholder="created-from-title" value="<?php echo htmlspecialchars($editing['slug'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">Category</label><input class="form-control" name="category" maxlength="80" value="<?php echo htmlspecialchars($editing['category'] ?? 'Update', ENT_QUOTES, 'UTF-8'); ?>"></div>
            <div><label class="form-label">Status</label><select class="form-control" name="status"><option value="draft" <?php echo ($editing['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option><option value="published" <?php echo ($editing['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option><option value="archived" <?php echo ($editing['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archived</option></select></div>
            <div><label class="form-label">Publish date</label><input class="form-control" type="datetime-local" name="published_at" value="<?php echo $editing && $editing['published_at'] ? date('Y-m-d\TH:i', strtotime($editing['published_at'])) : ''; ?>"></div>
            <div class="md:col-span-2"><label class="form-label">Short excerpt *</label><textarea class="form-control" name="excerpt" rows="2" maxlength="2000" required><?php echo htmlspecialchars($editing['excerpt'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
            <div class="md:col-span-2"><label class="form-label">Full story (plain text) *</label><textarea class="form-control" name="content" rows="9" maxlength="30000" required><?php echo htmlspecialchars($editing['content'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea><p class="mt-1 text-xs text-gray-500">Blank lines are preserved on the public story page. HTML is not accepted.</p></div>
            <div class="md:col-span-2 rounded-lg border border-blue-200 bg-blue-50 p-4">
                <label class="form-label" for="media-files">Attach pictures or videos</label>
                <input class="form-control" id="media-files" type="file" name="media_files[]" multiple accept="image/jpeg,image/png,image/gif,image/webp,image/avif,video/mp4,video/webm,video/ogg,video/quicktime">
                <p class="mt-2 text-xs leading-5 text-blue-900">You can select several files at once. JPG, PNG, GIF, WebP, AVIF, MP4, WebM, OGV and MOV are supported. Each file must be smaller than 50 MB.</p>
                <?php if ($editingMedia): ?>
                    <div class="mt-5 border-t border-blue-200 pt-4">
                        <h3 class="text-sm font-bold text-gray-800">Currently attached media</h3>
                        <p class="mt-1 text-xs text-gray-600">Remove an attachment by selecting its checkbox, then save the story.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <?php foreach ($editingMedia as $mediaItem): ?>
                                <?php $mediaUrl = $publicBase . '/' . ltrim(str_replace('\\', '/', (string) $mediaItem['file_path']), '/'); ?>
                                <div class="rounded-lg border border-gray-200 bg-white p-3">
                                    <?php if ($mediaItem['media_type'] === 'image'): ?>
                                        <img class="h-28 w-full rounded-md object-cover" src="<?php echo htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($mediaItem['alt_text'] ?: $mediaItem['original_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php else: ?>
                                        <video class="h-28 w-full rounded-md bg-gray-900 object-cover" controls preload="metadata" src="<?php echo htmlspecialchars($mediaUrl, ENT_QUOTES, 'UTF-8'); ?>"></video>
                                    <?php endif; ?>
                                    <p class="mt-2 truncate text-xs font-semibold text-gray-700" title="<?php echo htmlspecialchars($mediaItem['original_name'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($mediaItem['original_name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo ucfirst($mediaItem['media_type']); ?> · <?php echo website_admin_format_bytes((int) $mediaItem['file_size']); ?></p>
                                    <label class="mt-2 flex items-center gap-2 text-xs font-semibold text-red-700"><input type="checkbox" name="remove_media[]" value="<?php echo (int) $mediaItem['id']; ?>"> Remove this file</label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <button class="mt-5 rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700" type="submit"><i class="fa-solid fa-save mr-2"></i><?php echo $editing ? 'Update story' : 'Create story'; ?></button>
    </form>

    <div class="mt-6 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500"><tr><th class="px-3 py-3">Story</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Publish date</th><th class="px-3 py-3"></th></tr></thead>
            <tbody>
            <?php if (!$updates || $updates->num_rows === 0): ?><tr><td colspan="4" class="px-3 py-8 text-center text-gray-500">No public stories have been created.</td></tr><?php endif; ?>
            <?php while ($update = $updates->fetch_assoc()): ?>
                <tr class="border-b border-gray-100 hover:bg-gray-50">
                    <td class="px-3 py-3"><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($update['title'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-400"><?php echo htmlspecialchars($update['category'], ENT_QUOTES, 'UTF-8'); ?> · /<?php echo htmlspecialchars($update['slug'], ENT_QUOTES, 'UTF-8'); ?></p></td>
                    <td class="px-3 py-3"><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo $update['status'] === 'published' ? 'bg-green-100 text-green-700' : ($update['status'] === 'archived' ? 'bg-gray-200 text-gray-700' : 'bg-amber-100 text-amber-700'); ?>"><?php echo ucfirst($update['status']); ?></span></td>
                    <td class="px-3 py-3 text-gray-500"><?php echo $update['published_at'] ? date('d M Y', strtotime($update['published_at'])) : '—'; ?></td>
                    <td class="px-3 py-3 text-right"><a class="font-semibold text-blue-600 hover:text-blue-800" href="<?php echo BASE_URL; ?>/admin/website.php?edit=<?php echo (int) $update['id']; ?>#stories">Edit</a></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="messages" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5">
        <h2 class="text-lg font-bold text-gray-800">Website contact messages</h2>
        <p class="text-sm text-gray-500">These enquiries contain personal contact information. Keep them inside the authenticated KMES system and handle them according to your organisation’s privacy practices.</p>
    </div>
    <?php if (!$messages || $messages->num_rows === 0): ?>
        <div class="rounded-lg bg-gray-50 p-8 text-center text-sm text-gray-500">No website contact messages have been received.</div>
    <?php else: ?>
        <div class="space-y-3">
        <?php while ($message = $messages->fetch_assoc()): ?>
            <details class="rounded-lg border <?php echo $message['status'] === 'new' ? 'border-blue-300 bg-blue-50/40' : 'border-gray-200'; ?>">
                <summary class="cursor-pointer list-none px-5 py-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div><p class="font-semibold text-gray-800"><?php echo htmlspecialchars($message['subject'], ENT_QUOTES, 'UTF-8'); ?></p><p class="text-xs text-gray-500">From <?php echo htmlspecialchars($message['name'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo date('d M Y, H:i', strtotime($message['created_at'])); ?></p></div>
                        <span class="rounded-full px-2 py-1 text-xs font-bold <?php echo $message['status'] === 'new' ? 'bg-blue-100 text-blue-700' : ($message['status'] === 'archived' ? 'bg-gray-200 text-gray-700' : 'bg-green-100 text-green-700'); ?>"><?php echo ucfirst($message['status']); ?></span>
                    </div>
                </summary>
                <div class="border-t border-gray-200 px-5 py-5">
                    <dl class="grid grid-cols-1 gap-3 text-sm md:grid-cols-3">
                        <div><dt class="font-semibold text-gray-500">Name</dt><dd class="mt-1 text-gray-800"><?php echo htmlspecialchars($message['name'], ENT_QUOTES, 'UTF-8'); ?></dd></div>
                        <div><dt class="font-semibold text-gray-500">Email</dt><dd class="mt-1 break-all text-blue-700"><a href="mailto:<?php echo rawurlencode($message['email']); ?>"><?php echo htmlspecialchars($message['email'], ENT_QUOTES, 'UTF-8'); ?></a></dd></div>
                        <div><dt class="font-semibold text-gray-500">Phone</dt><dd class="mt-1 text-gray-800"><?php echo $message['phone'] ? htmlspecialchars($message['phone'], ENT_QUOTES, 'UTF-8') : '—'; ?></dd></div>
                    </dl>
                    <div class="mt-5 rounded-lg bg-gray-50 p-4 text-sm leading-6 text-gray-700"><?php echo nl2br(htmlspecialchars($message['message'], ENT_QUOTES, 'UTF-8')); ?></div>
                    <form method="POST" class="mt-4 flex flex-wrap gap-2">
                        <?php echo CSRF::getTokenField(); ?>
                        <input type="hidden" name="action" value="message_status">
                        <input type="hidden" name="message_id" value="<?php echo (int) $message['id']; ?>">
                        <?php if ($message['status'] !== 'read'): ?><button name="status" value="read" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50"><i class="fa-regular fa-envelope-open mr-1"></i>Mark read</button><?php endif; ?>
                        <?php if ($message['status'] === 'new'): ?><button name="status" value="archived" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50"><i class="fa-solid fa-box-archive mr-1"></i>Archive unread</button><?php endif; ?>
                        <?php if ($message['status'] === 'archived'): ?><button name="status" value="read" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50">Restore as read</button><?php endif; ?>
                    </form>
                </div>
            </details>
        <?php endwhile; ?>
        </div>
    <?php endif; ?>
</section>

<section id="subscribers" class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="mb-5">
        <h2 class="text-lg font-bold text-gray-800">Community dispatches subscribers</h2>
        <p class="text-sm text-gray-500">Footer signup emails. Keep them inside KMES and use them only for verified KYEDI updates. (<?php echo (int) $newSubscribers; ?> active)</p>
    </div>
    <?php if (!$newsletterReady): ?>
        <div class="rounded-lg bg-yellow-50 p-6 text-center text-sm text-yellow-800">Import <code>db/public_website_newsletter.sql</code> to enable the signup list.</div>
    <?php elseif (!$subscribers || $subscribers->num_rows === 0): ?>
        <div class="rounded-lg bg-gray-50 p-8 text-center text-sm text-gray-500">No dispatches subscriptions yet.</div>
    <?php else: ?>
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-3 py-2 text-left font-medium text-gray-500">Email</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-500">Name</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-500">Topic</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-500">Status</th>
                    <th class="px-3 py-2 text-left font-medium text-gray-500">Signed up</th>
                    <th class="px-3 py-2 text-right font-medium text-gray-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
            <?php while ($sub = $subscribers->fetch_assoc()): ?>
                <tr>
                    <td class="px-3 py-2 break-all"><a class="text-blue-700" href="mailto:<?php echo rawurlencode($sub['email']); ?>"><?php echo htmlspecialchars($sub['email'], ENT_QUOTES, 'UTF-8'); ?></a></td>
                    <td class="px-3 py-2"><?php echo $sub['name'] ? htmlspecialchars($sub['name'], ENT_QUOTES, 'UTF-8') : '—'; ?></td>
                    <td class="px-3 py-2"><?php echo htmlspecialchars($sub['topic'] ?? 'all', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="px-3 py-2"><span class="rounded-full px-2 py-1 text-xs font-bold <?php echo ($sub['status'] ?? '') === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700'; ?>"><?php echo htmlspecialchars(ucfirst($sub['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                    <td class="px-3 py-2 text-gray-500"><?php echo date('d M Y, H:i', strtotime($sub['created_at'])); ?></td>
                    <td class="px-3 py-2 text-right">
                        <form method="POST" class="inline-flex gap-1">
                            <?php echo CSRF::getTokenField(); ?>
                            <input type="hidden" name="action" value="subscriber_status">
                            <input type="hidden" name="subscriber_id" value="<?php echo (int) $sub['id']; ?>">
                            <?php if (($sub['status'] ?? '') === 'active'): ?>
                            <button name="status" value="unsubscribed" class="rounded-lg border border-gray-300 bg-white px-3 py-1 text-xs font-bold text-gray-700 hover:bg-gray-50">Unsubscribe</button>
                            <?php else: ?>
                            <button name="status" value="active" class="rounded-lg border border-gray-300 bg-white px-3 py-1 text-xs font-bold text-gray-700 hover:bg-gray-50">Resubscribe</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php
renderPage('Public Website', 'Control centre for public identity, social profiles, stories, impact pages and website enquiries.', ob_get_clean());
