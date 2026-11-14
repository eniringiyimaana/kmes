<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

// Figures stay unpublished until an authorised officer approves them in Admin > Website > Settings.
$figuresApproved = site_setting('dashboard_figures_public') === '1';
$impactFigures = $figuresApproved ? public_impact_figures() : [];
$indicatorDefinitions = [
    'members' => [
        'tone' => 'gold',
        'description' => 'Young people organized into the KYEDI pathway through membership, training and shared enterprise.',
    ],
    'programmes' => [
        'tone' => 'coral',
        'description' => 'Training programmes building practical skills, financial discipline and confidence.',
    ],
    'connections' => [
        'tone' => 'leaf',
        'description' => 'Community connections and partners linked to KYEDI’s work in Kisala.',
    ],
];
$dashboardIndicators = [];
foreach ($indicatorDefinitions as $indicatorKey => $indicator) {
    if (!array_key_exists($indicatorKey, $impactFigures)) {
        continue;
    }
    $dashboardIndicators[] = [
        'tone' => $indicator['tone'],
        'description' => $indicator['description'],
        'value' => number_format((int) $impactFigures[$indicatorKey]),
    ];
}
$hasIndicators = $dashboardIndicators !== [];

// Accountability registry: certified documents managed in Admin > Website > Registry.
$regSearch = public_clean_text($_GET['q'] ?? '', 120);
$regCategory = strtolower(trim((string) ($_GET['cat'] ?? 'all')));
$regCategories = public_registry_categories();
if ($regCategory !== 'all' && !array_key_exists($regCategory, $regCategories)) {
    $regCategory = 'all';
}
$regDocs = public_registry_documents($regSearch !== '' ? $regSearch : null, $regCategory === 'all' ? null : $regCategory);
$regCount = count($regDocs);
$regTotal = $regSearch === '' && $regCategory === 'all' ? $regCount : count(public_registry_documents());
$regExtractCode = trim((string) ($_GET['extract'] ?? ''));
$regExtract = $regExtractCode !== '' ? public_registry_document($regExtractCode) : null;

render_public_header('Program Dashboard', 'Verified KYEDI programme indicators and the public accountability registry.', 'dashboard', 'program-dashboard.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url('impact.php')); ?>">Our Impact</a><span aria-hidden="true">/</span><span>Program Dashboard</span></div>
        <span class="eyebrow">Our Impact</span>
        <h1>Progress you can understand.</h1>
<?php if ($hasIndicators): ?>
        <p>The indicators below come from KYEDI’s own records and are published only after they have been checked, interpreted and approved for public use.</p>
<?php else: ?>
        <p>The Program Dashboard will share verified, public-facing indicators as KYEDI establishes baselines, implements activities and reviews results.</p>
<?php endif; ?>
    </div>
</section>

<?php if ($hasIndicators): ?>
<section class="section impact-metrics" aria-labelledby="dashboard-indicators-title">
    <div class="container">
        <div class="impact-metrics-head">
            <div class="impact-metrics-copy" data-reveal>
                <span class="eyebrow">Live indicators</span>
                <h2 id="dashboard-indicators-title">Counted from our own records.</h2>
                <p>Each figure is drawn from the KMES internal system and reviewed before it appears here. Definitions, reporting periods and limitations accompany every indicator we publish.</p>
            </div>
            <a class="button button-coral impact-metrics-cta" href="<?php echo e(public_url('impact.php')); ?>">Our impact <span aria-hidden="true">↗</span></a>
        </div>
        <div class="impact-metrics-list">
            <?php foreach ($dashboardIndicators as $indicator): ?>
                <div class="impact-metric impact-metric-<?php echo e($indicator['tone']); ?>">
                    <strong><?php echo e($indicator['value']); ?></strong>
                    <p><?php echo e($indicator['description']); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="impact-metrics-note" data-reveal>Figures update as the work grows. Read the story behind them on <a href="<?php echo e(public_url('impact.php')); ?>">our impact page</a>.</p>
    </div>
</section>
<?php endif; ?>

<section class="content-section">
    <div class="container">
<?php if (! $hasIndicators): ?>
        <div class="empty-state" data-reveal>
            <span aria-hidden="true">▦</span>
            <h2>Verified public indicators are coming soon.</h2>
            <p>We will publish figures only after they have been checked, interpreted and approved for public use. Until then, the measures below describe what the dashboard will track.</p>
        </div>
<?php endif; ?>
        <div class="topic-grid" style="margin-top: <?php echo $hasIndicators ? '0' : '55px'; ?>">
            <article class="topic-card" data-reveal><span class="card-number">01</span><h3>Foundational learning</h3><p>Participation, completion, foundational skill progress and learner support.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">02</span><h3>Education systems</h3><p>Education-team participation, training delivery, partnerships and implementation progress.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">03</span><h3>Community change</h3><p>Feedback, participation, inclusion and the practical changes communities identify.</p></article>
        </div>
    </div>
</section>

<section class="section stories-section">
    <div class="container content-narrow prose" data-reveal>
        <span class="eyebrow">Dashboard principles</span>
        <h2>Useful, honest and respectful.</h2>
        <p>Every public indicator will have a clear definition, reporting period, source and explanation of limitations. Sensitive personal, financial and internal governance information will not appear here.</p>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Learn more</span><h2>Interested in the evidence behind the work?</h2><p>Read about KYEDI’s research and learning priorities.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('research.php')); ?>">Research <span aria-hidden="true">↗</span></a>
    </div>
</section>

<?php require __DIR__ . '/includes/registry-head.php'; ?>
<?php require __DIR__ . '/includes/registry-body.php'; ?>
<?php require __DIR__ . '/includes/registry-cards.php'; ?>
<?php render_public_footer(); ?>
