<?php
require_once __DIR__ . '/../includes/page_start.php';

$db = Database::getInstance();

$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: ' . BASE_URL . '/beneficiaries/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM beneficiaries WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();

if (!$beneficiary) {
    $_SESSION['flash_message'] = "Beneficiary not found.";
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/beneficiaries/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validateRequest();
    
    $first_name = sanitize($_POST['first_name'] ?? '');
    $last_name = sanitize($_POST['last_name'] ?? '');
    $gender = sanitize($_POST['gender'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $district = sanitize($_POST['district'] ?? '');
    $notes = sanitize($_POST['notes'] ?? '');
    $status = sanitize($_POST['status'] ?? 'active');
    
    if (empty($first_name)) $errors[] = 'First name is required';
    if (empty($last_name)) $errors[] = 'Last name is required';
    
    if (empty($errors)) {
        $stmt = $db->prepare("UPDATE beneficiaries SET first_name = ?, last_name = ?, gender = ?, phone = ?, email = ?, district = ?, notes = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssssssssi", $first_name, $last_name, $gender, $phone, $email, $district, $notes, $status, $id);
        
        if ($stmt->execute()) {
            $_SESSION['flash_message'] = "Beneficiary updated successfully!";
            $_SESSION['flash_type'] = 'success';
            header('Location: ' . BASE_URL . '/beneficiaries/view.php?id=' . $id);
            exit;
        } else {
            $errors[] = 'Error updating beneficiary';
        }
    }
}

$csrf_token = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf_token;

ob_start(); ?>