<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$programCategories = [
    'agriculture' => 'Agriculture & Poultry',
    'enterprises' => 'Enterprises & Labour',
    'savings' => 'Savings & Finance',
    'skills' => 'Skills & Digital',
];

$fallbackPrograms = [
    [
        'title' => 'Agriculture, Poultry & Agro-Livestock',
        'category' => 'agriculture',
        'description' => 'Hands-on production of commercial layers, local poultry multiplication, vegetable nursery beds, and sustainable soil management in Luwuuna.',
        'features' => ['250-layer demonstration unit', 'Vaccination & biosecurity protocols', 'Daily table egg distribution'],
        'status_label' => 'Active & Operating',
    ],
    [
        'title' => 'Brick Production, Masonry & Construction',
        'category' => 'enterprises',
        'description' => 'Eco-conscious hand-moulded fired clay bricks and basic masonry training for youth, directly supplying local school and community home construction.',
        'features' => ['Over 14,000 bricks moulded per batch', 'Practical mason apprenticeship', 'Zero youth idle time'],
        'status_label' => 'Active & Operating',
    ],
    [
        'title' => 'Farm Labour & Agro-Service Brigade',
        'category' => 'agriculture',
        'description' => 'Organized mobile youth teams offering land preparation, weeding, ox-ploughing, and harvesting services to smallholder farmers under guaranteed fair-wage contracts.',
        'features' => ['70% direct wage pay to youth', '15% equipment fund & 15% reserve', 'Over 42 acres prepared'],
        'status_label' => 'Active & Operating',
    ],
    [
        'title' => 'Savings & Investment Education',
        'category' => 'savings',
        'description' => 'Instilling disciplined financial literacy. Ordinary members commit to saving at least UGX 5,000 monthly in personal ledgers strictly protected from operational budgets.',
        'features' => ['Individual member passbooks', 'Separation of funds mandate', 'Emergency mutual solidarity'],
        'status_label' => 'Active & Expanding',
    ],
    [
        'title' => 'Digital Services & Rural Information Hub',
        'category' => 'skills',
        'description' => 'Operating the Kisala Digital Bureau to bridge the rural-urban digital divide, offering typing, government e-citizen portal support, and basic ICT training.',
        'features' => ['Solar-backed computing power', 'Typing & spreadsheet classes', 'NIRA / URA portal assistance'],
        'status_label' => 'Active & Operating',
    ],
    [
        'title' => "Handcrafts & Women's Fiber Guild",
        'category' => 'enterprises',
        'description' => 'Empowering young women and single mothers through palm-leaf basket weaving, banana fiber mat production, and local garment stitching for craft markets.',
        'features' => ['9 female artisan members', 'Eco-friendly natural fibers', 'Direct household income'],
        'status_label' => 'Active & Operating',
    ],
];

$dbPrograms = public_programs();
$programs = $dbPrograms !== [] ? $dbPrograms : $fallbackPrograms;
$programsManaged = $dbPrograms !== [];

$programIcons = [
    'agriculture' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 20h10"/><path d="M12 20c0-4 0-8 0-12"/><path d="M12 12c0-3 2-5 5-5 0 3-2 5-5 5z"/><path d="M12 10C12 7 10 5 7 5c0 3 2 5 5 5z"/></svg>',
    'enterprises' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m14 6 4 4L8 20H4v-4z"/><path d="m13 7 4 4"/></svg>',
    'savings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M2 10h20"/><path d="M6 15h4"/></svg>',
    'skills' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/></svg>',
];

render_public_header('Our work', 'Explore the practical areas where KYEDI focuses on stronger skills, enterprise and community-led progress.', 'work', 'work.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Our work</span></div>
        <span class="eyebrow">Our work</span>
        <h1>From skills to sustainable enterprise.</h1>
        <p>KYEDI connects practical learning, responsible savings, enterprise development and community action so young people can turn energy into opportunity.</p>
    </div>
</section>

<section class="section programs-section">
    <div class="container">
        <div class="programs-heading" data-reveal>
            <span class="programs-pill">Core Initiatives</span>
            <h2>KYEDI Empowerment Programs</h2>
            <p>Every program combines practical hands-on apprenticeship with productive economic activity and savings discipline.</p>
        </div>
        <div class="programs-filters" data-reveal role="tablist" aria-label="Filter programs by category">
            <button type="button" class="programs-filter is-active" data-programs-filter="all" role="tab" aria-selected="true">All Programs</button>
            <?php foreach ($programCategories as $categoryKey => $categoryLabel): ?>
            <button type="button" class="programs-filter" data-programs-filter="<?php echo e($categoryKey); ?>" role="tab" aria-selected="false"><?php echo e($categoryLabel); ?></button>
            <?php endforeach; ?>
        </div>
        <span class="section-anchor" id="enterprise-development"></span>
        <span class="section-anchor" id="skills-for-opportunity"></span>
        <span class="section-anchor" id="stronger-organisations"></span>
        <div class="programs-grid" data-programs-grid>
            <?php foreach ($programs as $program): ?>
            <?php $programCategory = isset($programCategories[$program['category']]) ? $program['category'] : 'agriculture'; ?>
            <article class="program-card" data-reveal data-category="<?php echo e($programCategory); ?>">
                <div class="program-top"><span class="program-icon" aria-hidden="true"><?php echo $programIcons[$programCategory]; ?></span><span class="program-status"><?php echo e($program['status_label']); ?></span></div>
                <h3><?php echo e($program['title']); ?></h3>
                <p><?php echo e($program['description']); ?></p>
                <?php if (!empty($program['features'])): ?>
                <div class="program-features"><span>Key Program Features:</span><ul><?php foreach ($program['features'] as $feature): ?><li><?php echo e($feature); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <div class="program-foot"><a href="<?php echo e(public_url('membership.php')); ?>">Enrol via Membership <span aria-hidden="true">&rarr;</span></a></div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="programs-empty" data-programs-empty hidden>No programs found in this category yet. Try another filter.</p>
        <?php if (!$programsManaged): ?>
        <!-- Default programs shown. Import db/public_programs.sql, then manage via Admin > Website > Programs. -->
        <?php endif; ?>
    </div>
</section>

<section id="kyedi-pathway" class="section mission-section">
    <div class="container content-narrow">
        <div class="section-heading" data-reveal><span class="eyebrow">The KYEDI pathway</span><h2>Organize. Train. Save. Build. Grow.</h2><p>Each step strengthens the next, creating a disciplined route from participation to enterprise and community development.</p></div>
        <div id="membership-training-savings-enterprise-community-development" class="process-list" style="margin-top: 42px">
            <article class="process-step" data-reveal><div><h3>Membership and organization</h3><p>Bring committed young people together around shared responsibilities, meetings and a Code of Conduct.</p></div></article>
            <article class="process-step" data-reveal><div><h3>Skills and savings</h3><p>Build practical capability, financial discipline and confidence through learning and responsible saving.</p></div></article>
            <article class="process-step" data-reveal><div><h3>Enterprise and income</h3><p>Apply skills in lawful businesses, agriculture, poultry, services and other approved income-generating activities.</p></div></article>
            <article class="process-step" data-reveal><div><h3>Investment and community development</h3><p>Reinvest learning, relationships and enterprise results into stronger livelihoods and the wider community.</p></div></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Work with us</span><h2>Have expertise or a market connection to share?</h2><p>KYEDI welcomes practical partnerships with local government, NGOs, businesses, training institutions and community leaders.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Start a conversation <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
