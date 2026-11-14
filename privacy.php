<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Privacy', 'How KYEDI handles information submitted through this public website.', 'privacy', 'privacy.php');
?>

<section class="page-hero">
    <div class="container content-narrow">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Privacy</span></div>
        <span class="eyebrow">Privacy</span>
        <h1>Your information deserves care.</h1>
        <p>This page explains what this public website collects and how that information is used.</p>
    </div>
</section>

<section class="content-section">
    <div class="container content-narrow prose">
        <h2>Information you choose to share</h2>
        <p>When you use our contact form, we collect the name, email address, optional phone number, subject and message that you provide. We use this information only to review and respond to your enquiry, or to maintain a record of our correspondence.</p>

        <h2>How messages are protected</h2>
        <p>Contact messages are stored in KYEDI's internal management system. They are not published on this website and are available only to authorised team members. The form includes a security token and basic anti-spam protection.</p>

        <h2>Membership information</h2>
        <p>For ordinary membership, the Constitution may require a valid National Identification Number (NIN), verified contact details, an application, approved fees and agreement to the Code of Conduct. Please use the official KYEDI registration process. Do not submit a NIN through this website.</p>

        <h2>Internal organisational records</h2>
        <p>The public website does not display internal member, financial, contact, project, activity, procurement, savings, loan, certificate or staff records. Any information shown publicly must be deliberately created and approved for publication.</p>

        <h2>Technical information</h2>
        <p>This website does not intentionally use advertising cookies or cross-site tracking. Your web host may keep standard server logs for security and reliability. Any future optional analytics service should be reviewed before it is added.</p>

        <h2>Your choices</h2>
        <p>If you have asked us to contact you and later want your information removed, or if you have a privacy question, use the contact details published on this website and identify your message clearly. For data protection matters, address your message to the Data Protection contact via the <a href="<?php echo e(public_url('contact.php')); ?>">contact form</a> with the subject "Data Protection".</p>

        <h2>Policy updates</h2>
        <p>This privacy notice may be updated as the website or organisation changes. The current version will always be available on this page.</p>

        <p><a class="button" href="<?php echo e(public_url('contact.php')); ?>">Contact us</a></p>
    </div>
</section>
<?php render_public_footer(); ?>
