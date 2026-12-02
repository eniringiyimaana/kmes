<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$fallbackOpenings = [
    [
        'unit_label' => 'Luwuuna Demonstration Poultry & Layer Unit',
        'engagement_type' => 'enterprise',
        'title' => 'Assistant Poultry Unit Caretaker & Flock Supervisor',
        'location' => 'KYEDI Youth Farm Compound, Luwuuna Parish',
        'intake_label' => 'Ongoing Intake (Quarterly Cohort)',
        'terms' => 'Direct egg sales dividend share + daily enterprise shift stipend',
        'responsibilities' => ['Supervise layer feeding and egg grading', 'Maintain drinker disinfection and footbath biosecurity'],
        'eligibility' => ['KYEDI member in good standing or eligible applicant aged 18–35', 'Diligence and interest in commercial poultry'],
    ],
    [
        'unit_label' => 'KYEDI Farm Labour & Agro-Service Brigade',
        'engagement_type' => 'enterprise',
        'title' => 'Farm Labour Brigade Field Coordinator',
        'location' => 'Luwuuna Farmlands, Kisala Sub-County',
        'intake_label' => 'Immediate Openings for Planting Season',
        'terms' => 'Guaranteed 70% direct wage pay per client contract',
        'responsibilities' => ['Mobilise youth labour teams for farm assignments', 'Maintain daily muster rolls and verify task completion'],
        'eligibility' => ['Experience in ox-ploughing, land clearing or spraying', 'Strong peer leadership and dispute resolution'],
    ],
    [
        'unit_label' => 'Agriculture & Crops Demonstration',
        'engagement_type' => 'volunteer',
        'title' => 'Volunteer Agronomist & Organic Extension Mentor',
        'location' => 'Luwuuna Parish & Kyankwanzi District',
        'intake_label' => 'Open for Q4 Season',
        'terms' => 'Field transport facilitation + official volunteer certificate',
        'responsibilities' => ['Train youth cohorts on seedbed spacing and compost', 'Conduct weekly farm walks'],
        'eligibility' => ['Certificate, diploma or degree in agriculture or agronomy', 'Availability for two half-days per week'],
    ],
];

$dbOpenings = public_team_openings();
$openings = $dbOpenings !== [] ? $dbOpenings : $fallbackOpenings;
$managed = $dbOpenings !== [];

render_public_header('Opportunities', 'Current KYEDI enterprise roles, volunteer placements and mentorship opportunities.', 'opportunities', 'opportunities.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Opportunities</span></div>
        <span class="eyebrow">Join the work</span>
        <h1>Find your place in the field.</h1>
        <p>Enterprise roles, contract shifts, volunteer placements and mentorship opportunities currently published by KYEDI.</p>
    </div>
</section>

<section class="content-section" id="openings">
    <div class="container">
        <div class="module-intro" data-reveal>
            <span class="eyebrow">Current openings</span>
            <h2>Work, learn and contribute.</h2>
            <p><?php echo $managed ? 'The list below is maintained by the KYEDI secretariat.' : 'A short starter list is shown until the secretariat publishes live openings.'; ?> Select a role to pre-fill the application form.</p>
        </div>

        <div class="pill-row" role="tablist" aria-label="Filter opportunities">
            <button type="button" class="filter-pill is-active" role="tab" aria-selected="true" data-openings-filter="all">All openings <span><?php echo count($openings); ?></span></button>
            <button type="button" class="filter-pill" role="tab" aria-selected="false" data-openings-filter="enterprise">Enterprise roles</button>
            <button type="button" class="filter-pill" role="tab" aria-selected="false" data-openings-filter="volunteer">Volunteer &amp; mentor</button>
        </div>

        <div class="opportunity-list" data-openings-grid>
            <?php foreach ($openings as $opening): ?>
                <?php $engagement = (string) ($opening['engagement_type'] ?? 'enterprise'); ?>
                <?php $roleTitle = (string) ($opening['title'] ?? 'KYEDI opportunity'); ?>
                <article class="opportunity-card" data-reveal data-engagement="<?php echo e($engagement); ?>">
                    <div>
                        <h3><?php echo e($roleTitle); ?></h3>
                        <div class="op-meta">
                            <span><?php echo e((string) ($opening['unit_label'] ?? 'KYEDI team')); ?></span>
                            <span>·</span>
                            <span><?php echo e((string) ($opening['location'] ?? 'Luwuuna Parish')); ?></span>
                            <span>·</span>
                            <span><?php echo e((string) ($opening['intake_label'] ?? 'Open intake')); ?></span>
                        </div>
                        <?php if (($opening['terms'] ?? '') !== ''): ?><p><strong>Terms:</strong> <?php echo e($opening['terms']); ?></p><?php endif; ?>
                        <?php if (!empty($opening['responsibilities'])): ?>
                            <p><strong>What you will do</strong></p>
                            <ul><?php foreach (array_slice($opening['responsibilities'], 0, 4) as $line): ?><li><?php echo e($line); ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                        <?php if (!empty($opening['eligibility'])): ?>
                            <p><strong>Who should apply</strong></p>
                            <ul><?php foreach (array_slice($opening['eligibility'], 0, 4) as $line): ?><li><?php echo e($line); ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                    </div>
                    <div class="op-actions">
                        <a class="button button-small button-accent" href="<?php echo e(public_url('membership.php?role=' . rawurlencode($roleTitle) . '#apply')); ?>">Apply for this role →</a>
                        <a class="button button-small button-outline" href="<?php echo e(public_url('membership.php')); ?>">View all pathways</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="programs-empty" data-openings-empty hidden>No openings in this category right now. Try another filter.</p>
    </div>
</section>

<section class="content-section" style="background:var(--surface-alt)">
    <div class="container">
        <div class="module-intro centered" data-reveal>
            <span class="eyebrow">How it works</span>
            <h2>A clear, fair process.</h2>
        </div>
        <div class="module-grid">
            <article class="module-card" data-reveal><span>Step 01</span><h3>Choose a role</h3><p>Review the responsibilities and eligibility above. Apply using the pre-filled form.</p></article>
            <article class="module-card" data-reveal><span>Step 02</span><h3>Meet the team</h3><p>The relevant unit captain or mentor reviews your details and may invite you to the Luwuuna secretariat.</p></article>
            <article class="module-card" data-reveal><span>Step 03</span><h3>Start with clarity</h3><p>Terms, wage shares and savings responsibilities are explained before you begin. No recruitment fees are charged.</p></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Not sure which role fits?</h2><p>Tell us your skills and availability. The team can suggest the right pathway.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Ask the team <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
