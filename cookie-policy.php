<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

render_public_header('Cookie policy', 'How KYEDI uses cookies and local storage on the public website.', 'cookie-policy', 'cookie-policy.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Cookie policy</span></div>
        <span class="eyebrow">Your data</span>
        <h1>Cookies, used carefully.</h1>
        <p>This public website uses only what is needed to keep forms secure and to remember that you have read the cookie notice.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <h2>What we use</h2>
            <table class="data-table">
                <thead><tr><th>Item</th><th>Purpose</th><th>Duration</th></tr></thead>
                <tbody>
                    <tr><td><strong>KYEDI_PUBLIC</strong> session cookie</td><td>Holds the security token for contact, newsletter, application and marketplace forms. It prevents forged submissions.</td><td>Ends when you close your browser.</td></tr>
                    <tr><td><strong>kyedi_cookie_notice</strong> local storage entry</td><td>Remembers that you dismissed the essential-cookie notice so it does not reappear.</td><td>Stored on your device until you clear site data.</td></tr>
                </tbody>
            </table>

            <h2>What we do not use</h2>
            <p>We do not use advertising cookies, analytics trackers, social-media pixels, fingerprinting or cross-site profiling. Embedded third-party content, such as the OpenStreetMap on the home page, may set its own cookies under its own policy.</p>

            <h2>Managing cookies</h2>
            <p>You can block or delete cookies in your browser settings. If you block the session cookie, public forms may stop working because the security token cannot be verified. You can clear the notice preference at any time by clearing site data for this website.</p>

            <h2>Questions</h2>
            <p>Read the <a href="<?php echo e(public_url('privacy.php')); ?>">privacy notice</a> for how submitted information is handled, or contact the secretariat if you have a question about data on this website.</p>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Want to know more?</h2><p>Ask the team about privacy, safeguarding or how public information is approved.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact KYEDI <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
