<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

render_public_header('Accessibility', 'Our commitment to a usable and accessible public website.', 'accessibility', 'accessibility.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Accessibility</span></div>
        <span class="eyebrow">For everyone</span>
        <h1>Accessibility statement.</h1>
        <p>KYEDI wants this website to be usable by young people, families, partners and public authorities on any device and with assistive technology.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <h2>What we aim for</h2>
            <p>We work toward the Web Content Accessibility Guidelines (WCAG) 2.1 Level AA. In practice this means clear headings, descriptive links, keyboard-operable menus and forms, visible focus indicators, sufficient colour contrast, captions or alt text for published media, and layouts that adapt to small screens.</p>

            <h2>How the site is built</h2>
            <ul class="check-list">
                <li>A skip link takes keyboard users directly to the main content.</li>
                <li>Navigation menus and dropdowns can be opened with a keyboard and closed with Escape.</li>
                <li>Form fields have visible labels and error messages use plain language.</li>
                <li>Animation is reduced when a visitor requests reduced motion in their device settings.</li>
                <li>Text can be zoomed without losing content or controls.</li>
            </ul>

            <h2>Known limitations</h2>
            <p>Some older field photographs and third-party media may not yet have complete alternative text. The embedded OpenStreetMap is provided by a third party and may not be fully accessible to every screen reader. We are working through the archive and will replace untagged media as records are reviewed.</p>

            <h2>Need help accessing information?</h2>
            <p>If a page or document is difficult to use, contact the secretariat and describe what you need. We can provide the information in another format where possible. Please do not include National ID or NIN details in your message.</p>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Report an accessibility problem.</h2><p>Tell us the page, device and browser you were using. Your feedback helps us improve the public site.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Send feedback <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
