<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.create');

$db = Database::getInstance();
$error = '';

// Get document categories
$categories = $db->query("SELECT id, category_name, access_level FROM document_categories WHERE is_active = 1 ORDER BY category_name");

// Get members for owner dropdown
$members = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number FROM members WHERE status = 'active' ORDER BY first_name");

function generateDocumentNumber() {
    $year = date('Y');
    $db = Database::getInstance();
    // Use MAX suffix, not COUNT: deletions or concurrent inserts must not reuse a number
    $like = 'DOC-' . $year . '-%';
    $stmt = $db->prepare("SELECT document_number FROM documents WHERE document_number LIKE ? ORDER BY document_number DESC LIMIT 1");
    $stmt->bind_param("s", $like);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $next = 1;
    if ($row && preg_match('/-(\d+)$/', (string)$row['document_number'], $m)) {
        $next = ((int)$m[1]) + 1;
    } else {
        $count = $db->query("SELECT COUNT(*) as count FROM documents WHERE document_number LIKE 'DOC-$year%'");
        $crow = $count ? $count->fetch_assoc() : null;
        $next = (($crow['count'] ?? 0) + 1);
    }
    return 'DOC-' . $year . '-' . str_pad($next, 5, '0', STR_PAD_LEFT);
}

function documentNumberExists($number) {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT 1 FROM documents WHERE document_number = ? LIMIT 1");
    $stmt->bind_param("s", $number);
    $stmt->execute();
    return (bool)$stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $document_number = sanitize($_POST['document_number'] ?? generateDocumentNumber());
    $title = sanitize($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $owner_id = (int)($_POST['owner_id'] ?? 0) ?: null;
    $access_level = sanitize($_POST['access_level'] ?? 'public');
    $status = sanitize($_POST['status'] ?? 'published');
    $source_type = (($_POST['source_type'] ?? 'file') === 'link') ? 'link' : 'file';
    $external_url_raw = trim($_POST['external_url'] ?? '');
    $has_link_columns = dbColumnExists('documents', 'source_type') && dbColumnExists('documents', 'external_url');
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if (!$category_id) $errors[] = 'Category is required';
    if ($source_type === 'link' && !$has_link_columns) {
        $errors[] = 'External links are not enabled yet. Ask an administrator to run db/documents_external_links.sql once.';
    }

    $external_url = '';
    $external_provider = null;
    if ($source_type === 'link') {
        $external_url = normalizeExternalDocumentUrl($external_url_raw);
        if ($external_url === '') {
            $errors[] = 'Please paste a valid link starting with http:// or https://';
        } elseif (strlen($external_url) > 2000) {
            $errors[] = 'The link is too long (max 2000 characters)';
        } else {
            $external_provider = detectExternalDocumentProvider($external_url);
        }
    } else {
        // Handle file upload
        if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Please select a file to upload';
        }
    }
    
    if (empty($errors)) {
        if ($source_type === 'link') {
            $file_name = $title;
            $file_path = '';
            $file_size = 0;
            $mime_type = 'text/html';
            $version_number = 1;
            $stmt = null;
            if ($has_link_columns) {
                $sql = "INSERT INTO documents (
                    document_number, title, category_id, description, source_type, external_url, external_provider,
                    file_name, file_path, file_size, mime_type, version_number, owner_id, access_level,
                    status, uploaded_by, uploaded_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $stmt = $db->prepare($sql);
                $uploaded_by = $auth->getUserId();
                $stmt->bind_param(
                    "ssisssssssisissi",
                    $document_number, $title, $category_id, $description,
                    $source_type, $external_url, $external_provider,
                    $file_name, $file_path, $file_size, $mime_type, $version_number,
                    $owner_id, $access_level, $status, $uploaded_by
                );
            }
            if ($stmt) {
                $tries = 0;
                $saved = false;
                while ($tries < 5 && !$saved) {
                    $tries++;
                    try {
                        $saved = $stmt->execute();
                    } catch (mysqli_sql_exception $e) {
                        if (($e->getCode() === 1062 || stripos($e->getMessage(), 'Duplicate entry') !== false)) {
                            $document_number = generateDocumentNumber();
                            continue;
                        }
                        throw $e;
                    }
                    if (!$saved && stripos((string)$stmt->error, 'Duplicate entry') !== false) {
                        $document_number = generateDocumentNumber();
                        $saved = false;
                        continue;
                    }
                }
                $insert_ok = $saved;
            } else {
                $insert_ok = false;
            }
            if ($insert_ok) {
                $document_id = $db->lastInsertId();
                $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                              VALUES (?, 'added_document_link', 'documents', ?, ?, ?)";
                $audit_stmt = $db->prepare($audit_sql);
                $audit_stmt->bind_param("iiss", $auth->getUserId(), $document_id, json_encode(['title' => $title, 'url' => $external_url]), $_SERVER['REMOTE_ADDR']);
                $audit_stmt->execute();
                $_SESSION['flash_message'] = "Document link <strong>$title</strong> saved successfully!";
                $_SESSION['flash_type'] = 'success';
                header('Location: ' . BASE_URL . '/documents/view.php?id=' . $document_id);
                exit;
            }
            $error = 'Database error: ' . $db->getConnection()->error;
        } else {
        $file = $_FILES['document_file'];
        
        // Upload the file using the fixed uploadFile function
        $upload_result = uploadFile($file, 'uploads/documents');
        
        if (!$upload_result['success']) {
            $error = $upload_result['message'];
        } else {
            $sql = "INSERT INTO documents (
                document_number, title, category_id, description, file_name, file_path,
                file_size, mime_type, version_number, owner_id, access_level,
                status, uploaded_by, uploaded_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
            $file_insert_has_link_cols = false;
            if (dbColumnExists('documents', 'source_type') && dbColumnExists('documents', 'external_url')) {
                $sql = "INSERT INTO documents (
                    document_number, title, category_id, description, source_type,
                    file_name, file_path, file_size, mime_type, version_number, owner_id, access_level,
                    status, uploaded_by, uploaded_at
                ) VALUES (?, ?, ?, ?, 'file', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                $file_insert_has_link_cols = true;
            }
            
            $stmt = $db->prepare($sql);
            $file_size = $file['size'];
            $mime_type = $file['type'] ?: 'application/octet-stream';
            $version_number = 1;
            $file_name = $file['name'];
            $file_path = $upload_result['path'];
            
            $stmt->bind_param(
                "ssissssissisi",
                $document_number,
                $title,
                $category_id,
                $description,
                $file_name,
                $file_path,
                $file_size,
                $mime_type,
                $version_number,
                $owner_id,
                $access_level,
                $status,
                $auth->getUserId()
            );
            
            if ($stmt) {
                $file_tries = 0;
                $file_saved = false;
                while ($file_tries < 5 && !$file_saved) {
                    $file_tries++;
                    try {
                        $file_saved = $stmt->execute();
                    } catch (mysqli_sql_exception $e) {
                        if (($e->getCode() === 1062 || stripos($e->getMessage(), 'Duplicate entry') !== false)) {
                            $document_number = generateDocumentNumber();
                            continue;
                        }
                        throw $e;
                    }
                    if (!$file_saved && stripos((string)$stmt->error, 'Duplicate entry') !== false) {
                        $document_number = generateDocumentNumber();
                        $file_saved = false;
                        continue;
                    }
                }
            } else {
                $file_saved = false;
            }
            if (!empty($file_saved)) {
                $document_id = $db->lastInsertId();
                
                // Log audit
                $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                              VALUES (?, 'uploaded_document', 'documents', ?, ?, ?)";
                $audit_stmt = $db->prepare($audit_sql);
                $audit_stmt->bind_param("iiss", $auth->getUserId(), $document_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
                $audit_stmt->execute();
                
                $_SESSION['flash_message'] = "Document <strong>$title</strong> uploaded successfully!";
                $_SESSION['flash_type'] = 'success';
                
                header('Location: ' . BASE_URL . '/documents/view.php?id=' . $document_id);
                exit;
            } else {
                $error = 'Database error: ' . $db->getConnection()->error;
            }
        }
        } // end file branch
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/documents/index.php" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-upload"></i> Upload Document</h1>
            <p class="text-gray-500 text-sm">Upload a new document to the system</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
<div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4"><?php echo $error; ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" class="bg-white rounded-lg border border-gray-200 p-6">
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2">Document Information</h2>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Document Number</label>
            <input type="text" name="document_number" class="form-control" 
                   value="<?php echo htmlspecialchars($document_number ?? ''); ?>" readonly>
        </div>
        <div class="form-group">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" 
                   value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category_id" class="form-control" required>
                <option value="">Select Category</option>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo ((int)($_POST['category_id'] ?? 0)) === $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                    <span class="text-xs text-gray-400">(<?php echo $cat['access_level']; ?>)</span>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Owner</label>
            <select name="owner_id" class="form-control">
                <option value="0">Select Owner</option>
                <?php while ($m = $members->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" <?php echo ((int)($_POST['owner_id'] ?? 0)) === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">File & Settings</h2>
    
    <?php $posted_source = ($_POST['source_type'] ?? 'file') === 'link' ? 'link' : 'file'; ?>
    <div class="form-group">
        <label class="form-label">Document Source *</label>
        <div class="flex gap-4">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="source_type" value="file" <?php echo $posted_source === 'file' ? 'checked' : ''; ?> onchange="toggleDocSource()">
                <i class="fa-solid fa-upload"></i> Upload file
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="source_type" value="link" <?php echo $posted_source === 'link' ? 'checked' : ''; ?> onchange="toggleDocSource()">
                <i class="fa-solid fa-link"></i> External link (Google Drive, OneDrive...)
            </label>
        </div>
    </div>


    <div class="form-group" id="fileInputWrap">
        <label class="form-label">Select File *</label>
        <input type="file" id="document_file" name="document_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.gif">
        <p class="text-xs text-gray-500 mt-1">Max size: <?php echo MAX_FILE_SIZE / 1024 / 1024; ?>MB. Supported: PDF, Word, Excel, CSV, Text, Images</p>
    </div>

    <div class="form-group" id="linkInputWrap" style="display:none;">
        <label class="form-label">Document Link *</label>
        <input type="url" name="external_url" class="form-control" placeholder="https://drive.google.com/file/d/.../view" value="<?php echo htmlspecialchars($_POST['external_url'] ?? ''); ?>">
        <p class="text-xs text-gray-500 mt-1">Upload the file to Google Drive first, set sharing to <strong>Anyone with the link</strong>, then paste the share link here.</p>
    </div>


    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Access Level</label>
            <select name="access_level" class="form-control">
                <option value="public" <?php echo ($_POST['access_level'] ?? '') === 'public' ? 'selected' : ''; ?>>Public</option>
                <option value="protected" <?php echo ($_POST['access_level'] ?? '') === 'protected' ? 'selected' : ''; ?>>Protected</option>
                <option value="private" <?php echo ($_POST['access_level'] ?? '') === 'private' ? 'selected' : ''; ?>>Private</option>
            </select>
            <p class="text-xs text-gray-500 mt-1">Public: Everyone can view. Protected: Members only. Private: Owner only</p>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="published" <?php echo ($_POST['status'] ?? '') === 'published' ? 'selected' : ''; ?>>Published</option>
                <option value="draft" <?php echo ($_POST['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="archived" <?php echo ($_POST['status'] ?? '') === 'archived' ? 'selected' : ''; ?>>Archived</option>
            </select>
        </div>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-upload"></i> Upload Document
        </button>
        <a href="<?php echo BASE_URL; ?>/documents/index.php" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<script>
function toggleDocSource() {
    var isLink = document.querySelector('input[name="source_type"]:checked').value === 'link';
    document.getElementById('fileInputWrap').style.display = isLink ? 'none' : '';
    document.getElementById('linkInputWrap').style.display = isLink ? '' : 'none';
    document.getElementById('document_file').required = !isLink;
}
document.addEventListener('DOMContentLoaded', toggleDocSource);
</script>


<style>
.form-group { margin-bottom: 16px; }
.form-label { display: block; font-weight: 500; color: #374151; margin-bottom: 4px; font-size: 0.875rem; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; }
.form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
@media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
input[type="file"] { padding: 10px 12px; }
</style>

<?php
$content = ob_get_clean();
renderPage('Upload Document', 'Upload a new document to the system', $content);
?>