<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Reports & Financials', 'Approved public reports and financial information for KYEDI.', 'reports', 'reports.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Reports &amp; Financials</span></div>
        <span class="eyebrow">Reports &amp; Financials</span>
        <h1>Accountability makes trust possible.</h1>
        <p>This page is reserved for KYEDI reports, financial summaries and learning documents that have been reviewed and approved for public release.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="empty-state" data-reveal>
            <span aria-hidden="true">▤</span>
            <h2>No public reports have been published yet.</h2>
            <p>When approved reports are available, they will be listed here with a clear title, publication date and description. Internal financial records and member information are never placed on the public website.</p>
        </div>
        <div class="topic-grid" style="margin-top: 55px">
            <article class="topic-card" data-reveal><span class="card-number">01</span><h3>Annual reports</h3><p>Approved summaries of activities, participation, learning and community impact.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">02</span><h3>Financial summaries</h3><p>Public-facing financial information prepared for transparency and accountability.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">03</span><h3>Learning & evaluation</h3><p>Findings that help KYEDI and its partners understand what is working and what should improve.</p></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Questions and requests</span><h2>Ask about KYEDI’s accountability work.</h2><p>Contact the organisation through the public enquiry form. Do not send private financial documents through this website.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact KYEDI <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
