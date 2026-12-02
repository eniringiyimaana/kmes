<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$registryDocs = public_registry_documents();
$registryCategories = public_registry_categories();
render_public_header('Reports & Financials', 'Approved public reports, registry extracts and financial information for KYEDI.', 'reports', 'reports.php');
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
        <?php if ($registryDocs !== []): ?>
            <div class="module-intro" data-reveal>
                <span class="eyebrow">Public registry</span>
                <h2>Approved documents you can read now.</h2>
                <p>These records are published through the KYEDI public registry. Where a downloadable file is not yet attached, use “Read extract” or request an official copy.</p>
            </div>
            <div class="module-grid two">
                <?php foreach (array_slice($registryDocs, 0, 6) as $doc): ?>
                    <article class="module-card" data-reveal>
                        <span><?php echo e($registryCategories[$doc['category']] ?? 'Public record'); ?></span>
                        <h3><?php echo e($doc['title']); ?></h3>
                        <p><?php echo e(public_clean_text((string) $doc['summary'], 230)); ?></p>
                        <div class="search-result-meta" style="margin-top:14px"><?php echo e($doc['registry_code']); ?></div>
                        <div class="pill-row" style="margin-top:18px">
                            <a class="pill" href="<?php echo e(public_url('program-dashboard.php?extract=' . rawurlencode((string) $doc['registry_code']) . '#registry-extract')); ?>">Read extract</a>
                            <?php if (($doc['file_url'] ?? '') !== ''): ?><a class="pill" href="<?php echo e($doc['file_url']); ?>">Download</a><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" data-reveal>
                <span aria-hidden="true">▤</span>
                <h2>No public reports have been published yet.</h2>
                <p>When approved reports are available, they will be listed here with a clear title, publication date and description. Internal financial records and member information are never placed on the public website.</p>
            </div>
        <?php endif; ?>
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
