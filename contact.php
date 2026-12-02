<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$errors = [];
$success = false;
$old = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
$token = public_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($old) as $field) {
        $limit = $field === 'message' ? 3000 : ($field === 'subject' ? 180 : 150);
        $old[$field] = public_clean_text($_POST[$field] ?? '', $limit);
    }
    if (!public_csrf_is_valid((string) ($_POST['public_csrf_token'] ?? ''))) {
        $errors[] = 'Your session expired. Please review the form and try again.';
    }
    if (($_POST['website'] ?? '') !== '') {
        header('Location: ' . public_url('contact.php?sent=1'));
        exit;
    }
    if (!empty($_SESSION['public_contact_last_sent']) && time() - (int) $_SESSION['public_contact_last_sent'] < 20) {
        $errors[] = 'Please wait a moment before sending another message.';
    }
    if ($old['name'] === '' || public_text_length($old['name']) > 120) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || public_text_length($old['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($old['subject'] === '' || public_text_length($old['subject']) > 180) {
        $errors[] = 'Please add a short subject.';
    }
    if (public_text_length($old['message']) < 20 || public_text_length($old['message']) > 3000) {
        $errors[] = 'Please enter a message between 20 and 3,000 characters.';
    }
    if (($_POST['consent'] ?? '') !== '1') {
        $errors[] = 'Please confirm that we may use your details to respond.';
    }

    $database = public_db();
    if (!$errors && (!$database || !public_table_exists($database, 'public_contact_messages'))) {
        $errors[] = 'The contact service is temporarily unavailable. Please try again later.';
    }
    if (!$errors) {
        $consent = 1;
        $phone = $old['phone'] !== '' ? $old['phone'] : null;
        $statement = $database->prepare('INSERT INTO public_contact_messages (name, email, phone, subject, message, consent_given) VALUES (?, ?, ?, ?, ?, ?)');
        if ($statement && $statement->bind_param('sssssi', $old['name'], $old['email'], $phone, $old['subject'], $old['message'], $consent) && $statement->execute()) {
            $_SESSION['public_contact_last_sent'] = time();
            $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
            $token = $_SESSION['public_csrf_token'];

            // Allow simple public pages (e.g. donate.php) to receive the
            // acknowledgement on their own page instead of sending visitors
            // back to the generic contact form.
            $redirect = public_clean_text((string) ($_POST['redirect'] ?? ''), 120);
            if (preg_match('/^[a-z0-9._-]+\.php$/i', $redirect)) {
                header('Location: ' . public_url($redirect . '?sent=1'));
                exit;
            }

            $success = true;
            $old = array_map(static fn () => '', $old);
        } else {
            error_log('Public contact form insert failed: ' . ($database->error ?? 'unknown error'));
            $errors[] = 'We could not send your message right now. Please try again later.';
        }
    }
}

if (isset($_GET['sent']) && !$success && !$errors) {
    $success = true;
}
render_public_header('Contact us', 'Contact KYEDI about membership, partnerships, mentorship and community enterprise.', '', 'contact.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Contact</span></div>
        <span class="eyebrow">Contact us</span>
        <h1>Let’s build what lasts together.</h1>
        <p>Have a question about membership, want to mentor a young person, open a market connection or explore a partnership? Tell us how you would like to take part.</p>
    </div>
</section>

<section class="content-section">
    <div class="container contact-grid">
        <div>
            <div class="section-heading" data-reveal><span class="eyebrow">Get in touch</span><h2>A clear message is a good start.</h2><p>Share as much detail as is useful. We will review your message and respond when we can. Please do not send a National ID or NIN through this form.</p></div>
            <div class="contact-details" data-reveal>
                <?php $contactPhones = public_contact_phones(); ?>
                <?php $contactEmails = public_contact_emails(); ?>
                <div class="contact-item"><span>Official Location</span><?php if (site_setting('contact_address')): ?><p><?php echo nl2br(e(site_setting('contact_address'))); ?></p><?php else: ?><p>Luwuuna Parish, Kisala Sub-County,<br>Ntwetwe County, Kyankwanzi District,<br>Republic of Uganda</p><?php endif; ?></div>
                <?php if ($contactPhones): ?>
                <div class="contact-item"><span>Secretariat</span><?php foreach ($contactPhones as $phone): ?><p><a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo e($phone); ?> (Secretariat)</a></p><?php endforeach; ?></div>
                <?php endif; ?>
                <?php if ($contactEmails): ?>
                <div class="contact-item"><span>Email</span><?php foreach ($contactEmails as $email): ?><p><a href="mailto:<?php echo e($email); ?>"><?php echo e($email); ?></a></p><?php endforeach; ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="form-card" data-reveal>
            <?php if ($success): ?><div class="alert alert-success" role="status">Thank you. Your message has been received for review.</div><?php endif; ?>
            <?php if ($errors): ?><div class="alert alert-error" role="alert"><ul style="padding-left: 18px; margin: 0"><?php foreach ($errors as $error): ?><li><?php echo e($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <form method="post" action="<?php echo e(public_url('contact.php')); ?>">
                <input type="hidden" name="public_csrf_token" value="<?php echo e($token); ?>">
                <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="form-grid">
                    <div class="form-group"><label for="name">Your name *</label><input id="name" name="name" type="text" maxlength="120" autocomplete="name" required value="<?php echo e($old['name']); ?>"></div>
                    <div class="form-group"><label for="email">Email address *</label><input id="email" name="email" type="email" maxlength="150" autocomplete="email" required value="<?php echo e($old['email']); ?>"></div>
                    <div class="form-group"><label for="phone">Phone (optional)</label><input id="phone" name="phone" type="tel" maxlength="50" autocomplete="tel" value="<?php echo e($old['phone']); ?>"></div>
                    <div class="form-group"><label for="subject">Subject *</label><input id="subject" name="subject" type="text" maxlength="180" required value="<?php echo e($old['subject']); ?>"></div>
                    <div class="form-group full">
                        <label for="message">Your message *</label>
                        <textarea id="message" name="message" maxlength="3000" required><?php echo e($old['message']); ?></textarea>
                        <span class="character-count" data-character-count>0 / 3,000</span>
                    </div>
                    <div class="form-group full">
                        <label class="form-meta"><input type="checkbox" name="consent" value="1" required> <span>I agree that KYEDI may use these details to review and respond to my enquiry. *</span></label>
                    </div>
                    <div class="form-group full"><button class="button" type="submit">Send message <span aria-hidden="true">↗</span></button></div>
                </div>
            </form>
        </div>
    </div>
</section>
<?php render_public_footer(); ?>
