<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.edit');

$db = Database::getInstance();
$document_id = (int)($_GET['id'] ?? 0);
$error = '';

if (!$document_id) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Get document data
$sql = "SELECT * FROM documents WHERE id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $document_id);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();

if (!$document) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Get categories
$categories = $db->query("SELECT id, category_name, access_level FROM document_categories WHERE is_active = 1 ORDER BY category_name");

// Get members for owner dropdown
$members = $db->query("SELECT id, CONCAT(first_name, ' ', last_name) as name, member_number FROM members WHERE status = 'active' ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $title = sanitize($_POST['title'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $owner_id = (int)($_POST['owner_id'] ?? 0) ?: null;
    $access_level = sanitize($_POST['access_level'] ?? 'public');
    $status = sanitize($_POST['status'] ?? 'published');
    $has_link_columns = dbColumnExists('documents', 'source_type') && dbColumnExists('documents', 'external_url');
    $posted_source = (($_POST['source_type'] ?? '') === 'link') ? 'link' : ((($_POST['source_type'] ?? '') === 'file') ? 'file' : null);
    $external_url_raw = trim($_POST['external_url'] ?? '');
    
    $errors = [];
    if (empty($title)) $errors[] = 'Title is required';
    if (!$category_id) $errors[] = 'Category is required';

    $new_file_ok = isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK;
    $external_url = '';
    $external_provider = null;
    $wants_link = $posted_source === 'link' || ($posted_source === null && $has_link_columns && (($document['source_type'] ?? 'file') === 'link'));
    if ($wants_link && !$new_file_ok) {
        if (!$has_link_columns) {
            $errors[] = 'External links are not enabled yet. Ask an administrator to run db/documents_external_links.sql once.';
        } else {
            $external_url = normalizeExternalDocumentUrl($external_url_raw);
            if ($external_url === '') {
                $errors[] = 'Please paste a valid link starting with http:// or https://';
            } elseif (strlen($external_url) > 2000) {
                $errors[] = 'The link is too long (max 2000 characters)';
            } else {
                $external_provider = detectExternalDocumentProvider($external_url);
            }
        }
    }
    
    if (empty($errors)) {
        // Check if new file is uploaded
        if ($new_file_ok) {
            $file = $_FILES['document_file'];
            $upload_result = uploadFile($file, 'uploads/documents');
            
            if ($upload_result['success']) {
                // Delete old file
                if ($document['file_path'] && file_exists(BASE_PATH . '/' . $document['file_path'])) {
                    unlink(BASE_PATH . '/' . $document['file_path']);
                }
                
                $file_name = $file['name'];
                $file_path = $upload_result['path'];
                $file_size = $file['size'];
                $mime_type = $file['type'];
                $version_number = $document['version_number'] + 1;
                
                $update_sql = "UPDATE documents SET 
                               title = ?, category_id = ?, description = ?, owner_id = ?,
                               file_name = ?, file_path = ?, file_size = ?, mime_type = ?,
                               version_number = ?, access_level = ?, status = ?
                               WHERE id = ?";
                if ($has_link_columns) {
                    $update_sql = "UPDATE documents SET
                                   title = ?, category_id = ?, description = ?, owner_id = ?,
                                   source_type = 'file', external_url = NULL, external_provider = NULL,
                                   file_name = ?, file_path = ?, file_size = ?, mime_type = ?,
                                   version_number = ?, access_level = ?, status = ?
                                   WHERE id = ?";
                }
                $stmt = $db->prepare($update_sql);
                $stmt->bind_param(
                    "sisissisissi",
                    $title, $category_id, $description, $owner_id,
                    $file_name, $file_path, $file_size, $mime_type,
                    $version_number, $access_level, $status,
                    $document_id
                );
            } else {
                $error = $upload_result['message'];
            }
        } elseif ($wants_link && $has_link_columns) {
            // Switch to (or keep) an external link: drop the local file
            if ($document['file_path'] && !preg_match('#^https?://#i', (string)$document['file_path']) && file_exists(BASE_PATH . '/' . $document['file_path'])) {
                unlink(BASE_PATH . '/' . $document['file_path']);
            }
            $file_name = $title;
            $update_sql = "UPDATE documents SET
                           title = ?, category_id = ?, description = ?, owner_id = ?,
                           source_type = 'link', external_url = ?, external_provider = ?,
                           file_name = ?, file_path = '', file_size = 0, mime_type = 'text/html',
                           version_number = ?, access_level = ?, status = ?
                           WHERE id = ?";
            $stmt = $db->prepare($update_sql);
            $version_number = ((int)($document['version_number'] ?? 0)) + 1;
            $stmt->bind_param(
                "sisssssiissi",
                $title, $category_id, $description, $owner_id,
                $external_url, $external_provider,
                $file_name, $version_number, $access_level, $status,
                $document_id
            );
        } else {
            // Update without file change
            $update_sql = "UPDATE documents SET 
                           title = ?, category_id = ?, description = ?, owner_id = ?,
                           access_level = ?, status = ?
                           WHERE id = ?";
            $stmt = $db->prepare($update_sql);
            $stmt->bind_param(
                "sisissi",
                $title, $category_id, $description, $owner_id,
                $access_level, $status,
                $document_id
            );
        }
        
        if (empty($error) && isset($stmt) && $stmt->execute()) {
            // Log audit
            $audit_sql = "INSERT INTO audit_logs (user_id, action, module, record_id, new_values, ip_address) 
                          VALUES (?, 'updated_document', 'documents', ?, ?, ?)";
            $audit_stmt = $db->prepare($audit_sql);
            $audit_stmt->bind_param("iiss", $auth->getUserId(), $document_id, json_encode(['title' => $title]), $_SERVER['REMOTE_ADDR']);
            $audit_stmt->execute();
            
            $_SESSION['flash_message'] = "Document <strong>$title</strong> updated successfully!";
            $_SESSION['flash_type'] = 'success';
            
            header('Location: ' . BASE_URL . '/documents/view.php?id=' . $document_id);
            exit;
        } else {
            if (!$error) $error = 'Database error: ' . $db->getConnection()->error;
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-6">
    <div class="flex items-center gap-4">
        <a href="<?php echo BASE_URL; ?>/documents/view.php?id=<?php echo $document_id; ?>" class="text-gray-600 hover:text-gray-800">
            <i class="fa-solid fa-arrow-left text-xl"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><i class="fa-solid fa-pencil"></i> Edit Document</h1>
            <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($document['document_number']); ?></p>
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
            <input type="text" class="form-control bg-gray-100" 
                   value="<?php echo htmlspecialchars($document['document_number']); ?>" readonly>
        </div>
        <div class="form-group">
            <label class="form-label">Title *</label>
            <input type="text" name="title" class="form-control" 
                   value="<?php echo htmlspecialchars($document['title']); ?>" required>
        </div>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Category *</label>
            <select name="category_id" class="form-control" required>
                <option value="">Select Category</option>
                <?php while ($cat = $categories->fetch_assoc()): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo (int)$document['category_id'] === $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['category_name']); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Owner</label>
            <select name="owner_id" class="form-control">
                <option value="0">Select Owner</option>
                <?php while ($m = $members->fetch_assoc()): ?>
                <option value="<?php echo $m['id']; ?>" <?php echo (int)$document['owner_id'] === $m['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name'] . ' (#' . $m['member_number'] . ')'); ?>
                </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <div class="form-group">
        <label class="form-label">Description</label>
        <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($document['description']); ?></textarea>
    </div>
    
    <h2 class="text-lg font-semibold text-gray-800 mb-4 mt-6 border-b pb-2">File & Settings</h2>
    
    <?php
    $edit_is_link = dbColumnExists('documents', 'source_type') && (($document['source_type'] ?? 'file') === 'link');
    $edit_posted = ($_POST['source_type'] ?? '') === 'link' ? 'link' : ((($_POST['source_type'] ?? '') === 'file') ? 'file' : ($edit_is_link ? 'link' : 'file'));
    $edit_link_value = $_POST['external_url'] ?? ($document['external_url'] ?? '');
    if ($edit_is_link && empty($document['external_url']) && !empty($document['file_path']) && preg_match('#^https?://#i', (string)$document['file_path'])) {
        $edit_link_value = $_POST['external_url'] ?? $document['file_path'];
    }
    ?>
    <?php if ($edit_is_link): ?>
    <div class="bg-purple-50 border border-purple-200 rounded-lg p-3 mb-4">
        <p class="text-sm text-purple-800">
            <i class="fa-solid fa-link"></i> Currently linked to <strong><?php echo htmlspecialchars(externalDocumentLabel((string)($document['external_provider'] ?? '') ?: detectExternalDocumentProvider((string)($document['external_url'] ?? $document['file_path'] ?? '')))); ?></strong>
        </p>
    </div>
    <?php elseif ($document['file_name']): ?>
    <div class="bg-gray-50 rounded-lg p-3 mb-4">
        <p class="text-sm text-gray-600">
            <i class="fa-solid fa-file"></i> Current file: <strong><?php echo htmlspecialchars($document['file_name']); ?></strong>
            (<?php echo number_format($document['file_size'] / 1024, 2); ?> KB) - Version <?php echo $document['version_number']; ?>
        </p>
        <p class="text-xs text-gray-500 mt-1">Upload a new file to create a new version</p>
    </div>
    <?php endif; ?>

    <div class="form-group">
        <label class="form-label">Document Source</label>
        <div class="flex gap-4">
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="source_type" value="file" <?php echo $edit_posted === 'file' ? 'checked' : ''; ?> onchange="toggleEditDocSource()">
                <i class="fa-solid fa-upload"></i> Uploaded file
            </label>
            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="radio" name="source_type" value="link" <?php echo $edit_posted === 'link' ? 'checked' : ''; ?> onchange="toggleEditDocSource()">
                <i class="fa-solid fa-link"></i> External link
            </label>
        </div>
    </div>

    <div class="form-group" id="editFileWrap">
        <label class="form-label">Replace File (Optional)</label>
        <input type="file" id="edit_document_file" name="document_file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png,.gif">
        <p class="text-xs text-gray-500 mt-1">Leave empty to keep current file (choosing a file switches back to file storage)</p>
    </div>

    <div class="form-group" id="editLinkWrap" style="display:none;">
        <label class="form-label">Document Link *</label>
        <input type="url" name="external_url" class="form-control" placeholder="https://drive.google.com/file/d/.../view" value="<?php echo htmlspecialchars($edit_link_value); ?>">
        <p class="text-xs text-gray-500 mt-1">Set Drive sharing to <strong>Anyone with the link</strong>, then paste the share link here.</p>
    </div>
    
    <div class="form-row">
        <div class="form-group">
            <label class="form-label">Access Level</label>
            <select name="access_level" class="form-control">
                <option value="public" <?php echo $document['access_level'] === 'public' ? 'selected' : ''; ?>>Public</option>
                <option value="protected" <?php echo $document['access_level'] === 'protected' ? 'selected' : ''; ?>>Protected</option>
                <option value="private" <?php echo $document['access_level'] === 'private' ? 'selected' : ''; ?>>Private</option>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-control">
                <option value="published" <?php echo $document['status'] === 'published' ? 'selected' : ''; ?>>Published</option>
                <option value="draft" <?php echo $document['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option>
                <option value="archived" <?php echo $document['status'] === 'archived' ? 'selected' : ''; ?>>Archived</option>
            </select>
        </div>
    </div>
    
    <div class="flex gap-3 mt-6 pt-4 border-t">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg font-medium">
            <i class="fa-solid fa-save"></i> Update Document
        </button>
        <a href="<?php echo BASE_URL; ?>/documents/view.php?id=<?php echo $document_id; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-6 py-2 rounded-lg font-medium">
            Cancel
        </a>
    </div>
</form>

<script>
function toggleEditDocSource() {
    var isLink = document.querySelector('input[name="source_type"]:checked').value === 'link';
    document.getElementById('editFileWrap').style.display = isLink ? 'none' : '';
    document.getElementById('editLinkWrap').style.display = isLink ? '' : 'none';
}
document.addEventListener('DOMContentLoaded', toggleEditDocSource);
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
renderPage('Edit Document', 'Update document details', $content);
?>