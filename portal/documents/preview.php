<?php
/**
 * Inline document preview endpoint.
 *
 * Streams PDFs and images with "Content-Disposition: inline" so they can be
 * rendered inside the preview modal on documents/view.php.
 *
 * Word, Excel, PowerPoint, CSV, TXT and any other format cannot be rendered
 * by the browser, so those requests are forwarded to documents/download.php
 * (which forces a download).
 */
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.view');

$db = Database::getInstance();

$document_id = (int)($_GET['id'] ?? 0);

if (!$document_id) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Get document info
$stmt = $db->prepare("SELECT file_path, file_name FROM documents WHERE id = ?");
$stmt->bind_param("i", $document_id);
$stmt->execute();
$document = $stmt->get_result()->fetch_assoc();

if (!$document || (!$document['file_path'] && !dbColumnExists('documents', 'external_url'))) {
    $_SESSION['flash_message'] = 'Document not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// External link? Counts as a view, then opens the provider page.
if (dbColumnExists('documents', 'external_url')) {
    $link_row = $db->prepare("SELECT source_type, external_url, file_path FROM documents WHERE id = ?");
    $link_row->bind_param("i", $document_id);
    $link_row->execute();
    $link = $link_row->get_result()->fetch_assoc();
    $is_link = (($link['source_type'] ?? 'file') === 'link') && !empty($link['external_url']);
    $link_url = $is_link ? (string)$link['external_url'] : '';
    if (!$is_link && !empty($link['file_path']) && preg_match('#^https?://#i', (string)$link['file_path'])) {
        $is_link = true;
        $link_url = (string)$link['file_path'];
    }
    if ($is_link && $link_url !== '') {
        $stmt = $db->prepare("UPDATE documents SET view_count = view_count + 1 WHERE id = ?");
        $stmt->bind_param("i", $document_id);
        $stmt->execute();
        header('Location: ' . $link_url);
        exit;
    }
}

// Only PDFs and images are previewable in the browser
$preview = getInlinePreviewInfo($document['file_name']);

if ($preview === null) {
    // Word / Excel / PowerPoint / CSV / TXT ... download instead
    header('Location: ' . BASE_URL . '/documents/download.php?id=' . $document_id);
    exit;
}

$file_path = BASE_PATH . '/' . $document['file_path'];

if (!file_exists($file_path)) {
    $_SESSION['flash_message'] = 'File not found on server.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/documents/view.php?id=' . $document_id);
    exit;
}

// Count the preview as a view
$stmt = $db->prepare("UPDATE documents SET view_count = view_count + 1 WHERE id = ?");
$stmt->bind_param("i", $document_id);
$stmt->execute();

// Close the session early so streaming a large file does not block other
// requests coming from the same session.
session_write_close();

$safe_name = str_replace(['"', "\r", "\n"], '', basename($document['file_name']));

// Serve inline so the browser renders it instead of downloading it
header('Content-Type: ' . $preview['content_type']);
header('Content-Disposition: inline; filename="' . $safe_name . '"');
header('Content-Length: ' . filesize($file_path));
header('X-Content-Type-Options: nosniff');
readfile($file_path);
exit;
?>