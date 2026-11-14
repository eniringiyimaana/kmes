<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.view');

$db = Database::getInstance();
$document_id = (int)($_GET['id'] ?? 0);

if (!$document_id) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Get document details
$sql = "SELECT d.*, 
               dc.category_name,
               CONCAT(u.first_name, ' ', u.last_name) as uploaded_by_name,
               CONCAT(m.first_name, ' ', m.last_name) as owner_name
        FROM documents d
        LEFT JOIN document_categories dc ON d.category_id = dc.id
        LEFT JOIN users u ON d.uploaded_by = u.id
        LEFT JOIN members m ON d.owner_id = m.id
        WHERE d.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $document_id);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();

if (!$document) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

$flash_message = $_SESSION['flash_message'] ?? null;
$flash_type = $_SESSION['flash_type'] ?? 'info';
unset($_SESSION['flash_message'], $_SESSION['flash_type']);

$can_edit = $auth->hasPermission('documents.edit') || $auth->hasPermission('members.edit');
$can_delete = $auth->hasPermission('documents.delete') || $auth->hasPermission('members.delete');
$can_download = true; // Check access level

$has_link_columns = dbColumnExists('documents', 'source_type') && dbColumnExists('documents', 'external_url');
$is_link = $has_link_columns
    ? (($document['source_type'] ?? 'file') === 'link')
    : (empty($document['file_path']) === false && preg_match('#^https?://#i', (string)$document['file_path']) === 1);
$external_url = '';
$external_provider = 'link';
if ($is_link) {
    if ($has_link_columns && !empty($document['external_url'])) {
        $external_url = (string)$document['external_url'];
        $external_provider = (string)($document['external_provider'] ?? detectExternalDocumentProvider($external_url));
    } elseif (preg_match('#^https?://#i', (string)($document['file_path'] ?? ''))) {
        $external_url = (string)$document['file_path'];
        $external_provider = detectExternalDocumentProvider($external_url);
    }
    if ($external_provider === '') $external_provider = 'link';
}

// Inline preview: only PDFs and images can be rendered by the browser.
// Word, Excel, PowerPoint, CSV, TXT, ... are download-only.
// External links open in a new tab instead of the file preview modal.
$preview_info = (!$is_link && $document['file_path']) ? getInlinePreviewInfo($document['file_name']) : null;
$can_preview = $can_download && $preview_info !== null;
$preview_url = BASE_URL . '/documents/preview.php?id=' . (int)$document['id'];

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>
<div class="mb-4">
    <a href="<?php echo BASE_URL; ?>/documents/index.php" class="text-gray-600 hover:text-gray-800 flex items-center gap-2">
        <i class="fa-solid fa-arrow-left"></i> Back to Documents
    </a>
</div>

<!-- Flash Messages -->
<?php if ($flash_message): ?>
<div class="flash-<?php echo $flash_type; ?> mb-4"><?php echo $flash_message; ?></div>
<?php endif; ?>

<!-- Document Header -->
<div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="text-sm font-mono bg-gray-100 px-2 py-1 rounded"><?php echo htmlspecialchars($document['document_number']); ?></span>
                <?php echo getStatusBadge($document['status']); ?>
                <span class="text-sm bg-blue-100 text-blue-600 px-2 py-1 rounded">
                    <?php echo htmlspecialchars($document['category_name']); ?>
                </span>
                <span class="text-sm bg-purple-100 text-purple-600 px-2 py-1 rounded">
                    <?php echo ucfirst($document['access_level']); ?>
                </span>
                <span class="text-sm bg-gray-100 text-gray-600 px-2 py-1 rounded">
                    v<?php echo $document['version_number']; ?>
                </span>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($document['title']); ?></h1>
            <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($document['description'] ?? ''); ?></p>
            <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                <span><i class="fa-regular fa-file"></i> <?php echo htmlspecialchars($document['file_name']); ?></span>
                <span><i class="fa-regular fa-calendar"></i> Uploaded: <?php echo formatDate($document['uploaded_at'], 'M j, Y g:i A'); ?></span>
                <span><i class="fa-regular fa-user"></i> By: <?php echo htmlspecialchars($document['uploaded_by_name'] ?? 'System'); ?></span>
                <?php if ($document['owner_name']): ?>
                <span><i class="fa-regular fa-user"></i> Owner: <?php echo htmlspecialchars($document['owner_name']); ?></span>
                <?php endif; ?>
                <span><i class="fa-regular fa-eye"></i> Views: <?php echo number_format($document['view_count'] ?? 0); ?></span>
                <span><i class="fa-regular fa-arrow-down"></i> Downloads: <?php echo number_format($document['download_count'] ?? 0); ?></span>
            </div>
        </div>
        <div class="flex gap-2">
            <?php if ($is_link && $external_url && $can_download): ?>
            <a href="<?php echo htmlspecialchars($external_url); ?>" target="_blank" rel="noopener" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Open <?php echo htmlspecialchars(externalDocumentLabel($external_provider)); ?>
            </a>
            <?php endif; ?>
            <?php if ($can_preview): ?>
            <button type="button" onclick="openPreview()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-regular fa-eye"></i> View
            </button>
            <?php endif; ?>
            <?php if (!$is_link && $can_download && $document['file_path']): ?>
            <a href="<?php echo BASE_URL; ?>/documents/download.php?id=<?php echo $document['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-download"></i> Download
            </a>
            <?php endif; ?>
            <?php if ($can_edit): ?>
            <a href="<?php echo BASE_URL; ?>/documents/edit.php?id=<?php echo $document['id']; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-pencil"></i> Edit
            </a>
            <?php endif; ?>
            <?php if ($can_delete): ?>
            <a href="#" onclick="confirmDelete(<?php echo $document['id']; ?>)" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                <i class="fa-solid fa-trash-can"></i> Delete
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Document Details -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3">Document Information</h3>
        <div class="info-row"><span class="info-label">Document Number</span><span class="info-value font-mono"><?php echo htmlspecialchars($document['document_number']); ?></span></div>
        <div class="info-row"><span class="info-label">Title</span><span class="info-value"><?php echo htmlspecialchars($document['title']); ?></span></div>
        <div class="info-row"><span class="info-label">Category</span><span class="info-value"><?php echo htmlspecialchars($document['category_name']); ?></span></div>
        <div class="info-row"><span class="info-label">Status</span><span class="info-value"><?php echo getStatusBadge($document['status']); ?></span></div>
        <div class="info-row"><span class="info-label">Access Level</span><span class="info-value"><?php echo ucfirst($document['access_level']); ?></span></div>
        <div class="info-row"><span class="info-label">Version</span><span class="info-value"><?php echo $document['version_number']; ?></span></div>
        <div class="info-row"><span class="info-label">Source</span><span class="info-value"><?php echo $is_link ? htmlspecialchars(externalDocumentLabel($external_provider)) : 'Uploaded file'; ?></span></div>
        <?php if ($is_link && $external_url): ?>
        <div class="info-row"><span class="info-label">Link</span><span class="info-value"><a href="<?php echo htmlspecialchars($external_url); ?>" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800 break-all"><?php echo htmlspecialchars($external_url); ?></a></span></div>
        <?php endif; ?>
    </div>
    <div class="bg-white rounded-lg border border-gray-200 p-6">
        <h3 class="font-semibold text-gray-700 mb-3">File Information</h3>
        <?php if ($is_link): ?>
        <div class="info-row"><span class="info-label">Location</span><span class="info-value">Stored on <?php echo htmlspecialchars(externalDocumentLabel($external_provider)); ?></span></div>
        <?php else: ?>
        <div class="info-row"><span class="info-label">File Name</span><span class="info-value"><?php echo htmlspecialchars($document['file_name']); ?></span></div>
        <div class="info-row"><span class="info-label">File Size</span><span class="info-value"><?php echo number_format($document['file_size'] / 1024, 2); ?> KB</span></div>
        <div class="info-row"><span class="info-label">File Type</span><span class="info-value"><?php echo htmlspecialchars($document['mime_type']); ?></span></div>
        <div class="info-row"><span class="info-label">Uploaded</span><span class="info-value"><?php echo formatDate($document['uploaded_at'], 'M j, Y g:i A'); ?></span></div>
        <div class="info-row"><span class="info-label">Uploaded By</span><span class="info-value"><?php echo htmlspecialchars($document['uploaded_by_name'] ?? 'System'); ?></span></div>
        <?php if ($document['owner_name']): ?>
        <div class="info-row"><span class="info-label">Owner</span><span class="info-value"><?php echo htmlspecialchars($document['owner_name']); ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span class="info-label">Views</span><span class="info-value"><?php echo number_format($document['view_count'] ?? 0); ?></span></div>
        <div class="info-row"><span class="info-label">Downloads</span><span class="info-value"><?php echo number_format($document['download_count'] ?? 0); ?></span></div>
        <div class="info-row">
            <span class="info-label">Preview</span>
            <span class="info-value">
                <?php if ($is_link): ?>
                <span class="text-green-600"><i class="fa-solid fa-arrow-up-right-from-square"></i> Opens on <?php echo htmlspecialchars(externalDocumentLabel($external_provider)); ?></span>
                <?php elseif ($can_preview): ?>
                <span class="text-green-600"><i class="fa-regular fa-eye"></i> Available in browser</span>
                <?php else: ?>
                <span class="text-gray-500"><i class="fa-solid fa-download"></i> Not available in browser &ndash; download to open</span>
                <?php endif; ?>
            </span>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3 class="text-lg font-bold text-gray-800 mb-2">Confirm Delete</h3>
        <p class="text-gray-600 mb-4">Are you sure you want to delete this document? This action cannot be undone.</p>
        <form id="deleteForm" method="POST" action="<?php echo BASE_URL; ?>/documents/delete.php">
            <?php echo CSRF::getTokenField(); ?>
            <input type="hidden" name="document_id" id="deleteDocumentId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDelete()" class="flex-1 bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg">Cancel</button>
                <button type="submit" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- Preview Modal (PDF & images) -->
<?php if ($can_preview): ?>
<div id="previewModal" class="preview-modal">
    <div class="preview-modal-content">
        <div class="preview-header">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-gray-800 truncate"><?php echo htmlspecialchars($document['title']); ?></h3>
                <p class="text-xs text-gray-500 truncate">
                    <?php echo htmlspecialchars($document['file_name']); ?>
                    <span class="ml-1">(<?php echo number_format($document['file_size'] / 1024, 2); ?> KB)</span>
                </p>
            </div>
            <div class="flex items-center gap-2 flex-shrink-0">
                <a href="<?php echo BASE_URL; ?>/documents/download.php?id=<?php echo $document['id']; ?>" class="bg-green-600 hover:bg-green-700 text-white px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-download"></i> <span class="hidden sm:inline">Download</span>
                </a>
                <button type="button" onclick="closePreview()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg text-sm flex items-center gap-2">
                    <i class="fa-solid fa-xmark"></i> <span class="hidden sm:inline">Close</span>
                </button>
            </div>
        </div>
        <div class="preview-body">
            <?php if ($preview_info['kind'] === 'image'): ?>
            <img id="previewImage" class="preview-image" data-src="<?php echo htmlspecialchars($preview_url); ?>"
                 alt="<?php echo htmlspecialchars($document['title']); ?>">
            <?php else: ?>
            <iframe id="previewFrame" class="preview-frame" data-src="<?php echo htmlspecialchars($preview_url); ?>"
                    title="<?php echo htmlspecialchars($document['title']); ?> preview"></iframe>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.info-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f1f5f9; }
.info-label { width: 140px; color: #6b7280; font-size: 0.875rem; flex-shrink: 0; }
.info-value { color: #1f2937; font-size: 0.875rem; }
.modal { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 999; display: none; align-items: center; justify-content: center; }
.modal.active { display: flex; }
.modal-content { background: white; border-radius: 12px; padding: 24px; max-width: 500px; width: 90%; max-height: 90vh; overflow-y: auto; }
.flash-success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 16px; border-radius: 8px; }
.flash-error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 12px 16px; border-radius: 8px; }
.flash-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 12px 16px; border-radius: 8px; }
.flash-info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; }
.preview-modal { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.75); z-index: 1000; display: none; align-items: center; justify-content: center; padding: 20px; }
.preview-modal.active { display: flex; }
.preview-modal-content { background: #ffffff; border-radius: 12px; width: 100%; max-width: 1100px; height: 90vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.25); }
.preview-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; flex-shrink: 0; }
.preview-body { flex: 1; min-height: 0; background: #f8fafc; display: flex; align-items: center; justify-content: center; overflow: auto; }
.preview-frame { width: 100%; height: 100%; border: 0; display: block; }
.preview-image { max-width: 100%; max-height: 100%; object-fit: contain; display: block; }
@media (max-width: 640px) { .preview-modal { padding: 8px; } .preview-modal-content { height: 94vh; } }
</style>

<script>
function confirmDelete(id) {
    document.getElementById('deleteDocumentId').value = id;
    document.getElementById('deleteModal').classList.add('active');
}

function closeDelete() {
    document.getElementById('deleteModal').classList.remove('active');
}

document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDelete();
});

/* ===== Inline preview (PDF & images) ===== */
function openPreview() {
    const modal = document.getElementById('previewModal');
    if (!modal) return;

    const frame = document.getElementById('previewFrame');
    const image = document.getElementById('previewImage');
    // Lazy-load the file only when the modal is actually opened
    if (frame && !frame.getAttribute('src')) frame.src = frame.dataset.src;
    if (image && !image.getAttribute('src')) image.src = image.dataset.src;

    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closePreview() {
    const modal = document.getElementById('previewModal');
    if (!modal) return;

    modal.classList.remove('active');
    // Drop the src so the PDF/image stops loading while the modal is closed
    document.getElementById('previewFrame')?.removeAttribute('src');
    document.getElementById('previewImage')?.removeAttribute('src');
    document.body.style.overflow = '';
}

document.getElementById('previewModal')?.addEventListener('click', function(e) {
    if (e.target === this) closePreview();
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePreview();
});
</script>

<?php
$content = ob_get_clean();
renderPage('Document Details', 'View document details', $content);
?>