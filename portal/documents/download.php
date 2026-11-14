<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('documents.view');

$db = Database::getInstance();

$document_id = (int)($_GET['id'] ?? 0);

if (!$document_id) {
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Get document info
$document = $db->query("SELECT file_path, file_name, view_count, download_count FROM documents WHERE id = $document_id")->fetch_assoc();

if (!$document || (!$document['file_path'] && !dbColumnExists('documents', 'external_url'))) {
    $_SESSION['flash_message'] = 'Document not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// External link? Count the click, then send the user to the provider.
$external_url = '';
if (dbColumnExists('documents', 'external_url')) {
    $link_row = $db->query("SELECT source_type, external_url, file_path FROM documents WHERE id = $document_id")->fetch_assoc();
    $is_link = (($link_row['source_type'] ?? 'file') === 'link') && !empty($link_row['external_url']);
    if (!$is_link && !empty($link_row['file_path']) && preg_match('#^https?://#i', (string)$link_row['file_path'])) {
        $is_link = true;
        $external_url = (string)$link_row['file_path'];
    } elseif ($is_link) {
        $external_url = (string)$link_row['external_url'];
    }
    if ($is_link && $external_url !== '') {
        $stmt = $db->prepare("UPDATE documents SET download_count = download_count + 1 WHERE id = ?");
        $stmt->bind_param("i", $document_id);
        $stmt->execute();
        header('Location: ' . $external_url);
        exit;
    }
}

if (!$document['file_path']) {
    $_SESSION['flash_message'] = 'Document not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/documents/index.php');
    exit;
}

// Update download count
$stmt = $db->prepare("UPDATE documents SET download_count = download_count + 1 WHERE id = ?");
$stmt->bind_param("i", $document_id);
$stmt->execute();

$file_path = BASE_PATH . '/' . $document['file_path'];

if (!file_exists($file_path)) {
    $_SESSION['flash_message'] = 'File not found on server.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/documents/view.php?id=' . $document_id);
    exit;
}

// Force download
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $document['file_name'] . '"');
header('Content-Length: ' . filesize($file_path));
readfile($file_path);
exit;
?>