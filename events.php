<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$programs = public_programs();
$openings = public_team_openings();
$programCategories = [
    'agriculture' => 'Agriculture & poultry',
    'enterprises' => 'Enterprise development',
    'savings' => 'Savings discipline',
    'skills' => 'Skills for opportunity',
];

render_public_header('Programme calendar', 'Intake windows and recurring programme activity across KYEDI’s work in Luwuuna Parish.', 'events', 'events.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Programme calendar</span></div>
        <span class="eyebrow">Plan with us</span>
        <h1>When the work happens.</h1>
        <p>KYEDI publishes intake windows and recurring programme activity here. Fixed public event dates are added only after they are confirmed by the secretariat.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="notice-card" data-reveal>
            <span aria-hidden="true">◈</span>
            <div><strong>No unverified dates are shown.</strong><p>Programme windows below come from live KYEDI records. For a specific visit, training or community meeting, confirm with the secretariat before travelling.</p></div>
        </div>

        <div class="module-intro" data-reveal>
            <span class="eyebrow">Recurring activity</span>
            <h2>Programme windows.</h2>
            <p>Each entry links to the programme overview on the Our Work page.</p>
        </div>
        <div class="module-grid">
            <?php if ($programs === []): ?>
                <div class="empty-state" style="grid-column:1/-1" data-reveal>
                    <h3>Programme timetable to be published.</h3>
                    <p>Approved programme records will appear here when available.</p>
                </div>
            <?php else: ?>
                <?php foreach (array_slice($programs, 0, 6) as $program): ?>
                    <article class="module-card" data-reveal>
                        <span><?php echo e($programCategories[$program['category']] ?? 'KYEDI programme'); ?></span>
                        <h3><?php echo e($program['title']); ?></h3>
                        <p><?php echo e(public_clean_text($program['description'], 220)); ?></p>
                        <div class="search-result-meta" style="margin-top:18px"><?php echo e($program['status_label'] !== '' ? $program['status_label'] : 'Active'); ?></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="content-section" style="background:var(--surface-alt)">
    <div class="container">
        <div class="module-intro" data-reveal>
            <span class="eyebrow">Intake notices</span>
            <h2>Current openings and cohorts.</h2>
            <p>These windows are drawn from KYEDI’s active opportunity records.</p>
        </div>
        <?php if ($openings === []): ?>
            <div class="empty-state" data-reveal>
                <h3>No intake notices are open right now.</h3>
                <p>Check the <a href="<?php echo e(public_url('opportunities.php')); ?>">opportunities page</a> or contact the secretariat for the next cohort.</p>
            </div>
        <?php else: ?>
            <div class="opportunity-list">
                <?php foreach (array_slice($openings, 0, 8) as $opening): ?>
                    <article class="opportunity-card" data-reveal>
                        <div>
                            <h3><?php echo e($opening['title']); ?></h3>
                            <div class="op-meta">
                                <span><?php echo e($opening['unit_label']); ?></span>
                                <span>·</span>
                                <span><?php echo e($opening['location'] !== '' ? $opening['location'] : 'Luwuuna Parish'); ?></span>
                            </div>
                            <p><strong>Window:</strong> <?php echo e($opening['intake_label'] !== '' ? $opening['intake_label'] : 'Rolling intake'); ?></p>
                        </div>
                        <div class="op-actions"><a class="button button-small button-accent" href="<?php echo e(public_url('opportunities.php#openings')); ?>">See details →</a></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Request a community event.</h2><p>Schools, farmer groups and local leaders can request a training session or field visit.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Make a request <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
