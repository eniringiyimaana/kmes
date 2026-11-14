<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$allowedTopics = ['all', 'reports', 'skills', 'commercial', 'events'];
$redirect = (string) ($_POST['redirect'] ?? 'index.php');
if (!preg_match('#^[a-z0-9._-]+\.php$#i', $redirect) || !is_file(__DIR__ . '/' . basename($redirect))) {
    $redirect = 'index.php';
}
$target = public_url($redirect);

$name = public_clean_text($_POST['name'] ?? '', 120);
$email = trim((string) ($_POST['email'] ?? ''));
$topic = (string) ($_POST['topic'] ?? 'all');
if (!in_array($topic, $allowedTopics, true)) $topic = 'all';

$fail = function (string $message) use ($target, $name, $email, $topic): void {
    public_start_session();
    $_SESSION['dispatch_status'] = 'error';
    $_SESSION['dispatch_message'] = $message;
    $_SESSION['dispatch_old'] = ['name' => $name, 'email' => $email, 'topic' => $topic];
    header('Location: ' . $target . '#dispatches');
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $target);
    exit;
}
if (!public_csrf_is_valid((string) ($_POST['public_csrf_token'] ?? ''))) {
    $fail('Your session expired. Please try subscribing again.');
}
if (($_POST['website'] ?? '') !== '') {
    public_start_session();
    $_SESSION['dispatch_status'] = 'success';
    $_SESSION['dispatch_message'] = 'Thank you. Please check your email to confirm your subscription.';
    header('Location: ' . $target . '#dispatches');
    exit;
}
public_start_session();
if (!empty($_SESSION['dispatch_last_sent']) && time() - (int) $_SESSION['dispatch_last_sent'] < 20) {
    $fail('Please wait a moment before subscribing again.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || public_text_length($email) > 150) {
    $fail('Please enter a valid email address.');
}

$database = public_db();
if (!$database || !public_table_exists($database, 'public_newsletter_subscriptions')) {
    $fail('Subscriptions are temporarily unavailable. Please try again later.');
}

$existing = $database->prepare('SELECT status FROM public_newsletter_subscriptions WHERE email = ? LIMIT 1');
if ($existing) {
    $existing->bind_param('s', $email);
    $existing->execute();
    $found = $existing->get_result();
    $row = $found instanceof mysqli_result ? $found->fetch_assoc() : null;
    if ($row && ($row['status'] ?? '') === 'active') {
        $_SESSION['dispatch_last_sent'] = time();
        $_SESSION['dispatch_status'] = 'success';
        $_SESSION['dispatch_message'] = 'You are already subscribed. Thank you for staying with KYEDI.';
        header('Location: ' . $target . '#dispatches');
        exit;
    }
}

$nameValue = $name !== '' ? $name : null;
$consent = 1;
$statement = $database->prepare(
    "INSERT INTO public_newsletter_subscriptions (name, email, topic, consent_given, status)
     VALUES (?, ?, ?, ?, 'active')
     ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), consent_given = VALUES(consent_given), status = 'active'"
);
if ($statement && $statement->bind_param('sssi', $nameValue, $email, $topic, $consent) && $statement->execute()) {
    $_SESSION['dispatch_last_sent'] = time();
    $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
    $_SESSION['dispatch_status'] = 'success';
    $_SESSION['dispatch_message'] = 'Thank you. Please check your email to confirm your subscription.';
    header('Location: ' . $target . '#dispatches');
    exit;
}

error_log('Dispatches subscribe failed: ' . ($database->error ?? 'unknown error'));
$fail('We could not save your subscription right now. Please try again later.');
