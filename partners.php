<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Our partners', 'The organisations that work with KYEDI, how partnerships are built and how to start one.', 'partners', 'partners.php');

/**
 * Public partners content.
 *
 * Layout follows buildingtomorrow.org/our-partners/: a short thank-you hero, a
 * wall of partner logos, a philosophy note, the kinds of partnership KYEDI works
 * under, and an invitation to partner with us.
 *
 * Each partner is one array entry:
 *   'name'     the organisation exactly as it should be displayed. Spell out an
 *              acronym if the partner prefers its full name.
 *   'monogram' the short letters shown until a logo file is available.
 *   'type'     optional sector label, for example 'Local business'.
 *   'note'     optional single line on what the partnership involves.
 *   'logo'     optional path relative to this public folder, for example
 *              'media/partners/tdk-cleaning.png'. The image is used as soon as
 *              the file exists; until then the letter tile is shown.
 *   'url'      optional website, opened in a new tab.
 *
 * Names, logos and descriptions are published only after the partner has agreed
 * and the Executive Committee has approved the wording, as on every other page.
 *
 * The rest of the page is written content: how KYEDI approaches partnership,
 * the kinds of relationship it works under ($ways) and the steps a partnership
 * follows from the first conversation to the final review ($steps).
 */
$partners = [
    [
        'name' => 'TDK Cleaning',
        'monogram' => 'TDK',
        'type' => 'Local business',
        'note' => '',
        'logo' => 'media/partners/tdk-cleaning.png',
        'url' => '',
    ],
    [
        'name' => 'UGF',
        'monogram' => 'UGF',
        'type' => '',
        'note' => '',
        'logo' => 'media/partners/ugf.png',
        'url' => '',
    ],
    [
        'name' => 'Kisenyi Potatoes Society',
        'monogram' => 'KPS',
        'type' => 'Farmers’ group',
        'note' => '',
        'logo' => 'media/partners/kisenyi-potatoes-society.png',
        'url' => '',
    ],
    [
        'name' => 'YCBN',
        'monogram' => 'YCBN',
        'type' => '',
        'note' => '',
        'logo' => 'media/partners/ycbn.png',
        'url' => '',
    ],
    [
        'name' => 'BeliJim Auto Parts',
        'monogram' => 'BJ',
        'type' => 'Local business',
        'note' => '',
        'logo' => 'media/partners/belijim-auto-parts.png',
        'url' => '',
    ],
];

/**
 * The kinds of relationship the Constitution provides for.
 */
$ways = [
    [
        'name' => 'Local government',
        'focus' => 'Coordinate with Sub-County and District Community Development Offices and other local structures.',
    ],
    [
        'name' => 'Training & education',
        'focus' => 'Practical skills, apprenticeships, mentorship and learning pathways with training partners.',
    ],
    [
        'name' => 'Markets & enterprise',
        'focus' => 'Buyers, technical advice, responsible finance, technology and business networks for members.',
    ],
    [
        'name' => 'NGOs & development partners',
        'focus' => 'Shared expertise, coordinated community development and stronger accountability.',
    ],
    [
        'name' => 'Community & faith leaders',
        'focus' => 'Trust, participation and connecting young people with useful local opportunities.',
    ],
    [
        'name' => 'Well-wishers & mentors',
        'focus' => 'Experience, advice and encouragement without taking control of KYEDI’s mission.',
    ],
];

/**
 * How a partnership is set up, from the first conversation to the review.
 */
$steps = [
    [
        'title' => 'A first conversation',
        'text' => 'You tell us what you work with — markets, training, tools, finance, technology or advice — and what you hope to achieve together. We listen, ask questions and take the idea to the Executive Committee.',
    ],
    [
        'title' => 'A shared understanding',
        'text' => 'We agree in writing what each side contributes, who is responsible for what, how long the arrangement runs and how members will benefit. A short written note is enough; unclear roles are not.',
    ],
    [
        'title' => 'Approval before work begins',
        'text' => 'The Executive Committee checks the proposal against the Constitution and our values before anything is signed, paid, announced or started, and reports the decision to the General Assembly.',
    ],
    [
        'title' => 'Work, records and review',
        'text' => 'Activities and support are recorded as they happen, promises are followed up, and the partnership is reviewed at the end of its term — continued, changed or closed honestly.',
    ],
];
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Our partners</span></div>
        <span class="eyebrow">Our partners</span>
        <h1>We are grateful for our partners.</h1>
        <p>We pride ourselves on working alongside people who share one belief: young people grow fastest when skills, savings and enterprise are within reach. These partners help make that real in Kisala.</p>
        <nav class="jump-nav" aria-label="Jump to a partners section">
            <span>Jump to:</span>
            <ul class="jump-links">
                <li><a href="#partners"><span aria-hidden="true">→</span> Our partners</a></li>
                <li><a href="#philosophy"><span aria-hidden="true">→</span> Our philosophy</a></li>
                <li><a href="#ways"><span aria-hidden="true">→</span> Ways to partner</a></li>
                <li><a href="#start"><span aria-hidden="true">→</span> Starting a partnership</a></li>
            </ul>
        </nav>
    </div>
</section>

<section class="section partner-section partner-anchor" id="partners">
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Working with KYEDI</span>
            <h2>Our partners.</h2>
            <p>Organisations, businesses and groups that support our work with goods, services, markets, knowledge or practical help.</p>
        </div>
        <div class="partner-grid">
            <?php foreach ($partners as $partner): ?>
                <?php $logo = $partner['logo'] !== '' && is_file(__DIR__ . '/' . ltrim($partner['logo'], '/')); ?>
                <?php $hasUrl = $partner['url'] !== ''; ?>
                <?php if ($hasUrl): ?>
                <a class="partner-card" data-reveal href="<?php echo e($partner['url']); ?>" target="_blank" rel="noopener noreferrer">
                <?php else: ?>
                <div class="partner-card" data-reveal>
                <?php endif; ?>
                    <span class="partner-logo">
                        <?php if ($logo): ?>
                            <img src="<?php echo e(public_url($partner['logo'])); ?>" alt="<?php echo e($partner['name']); ?> logo" loading="lazy">
                        <?php else: ?>
                            <span class="partner-mark" aria-hidden="true"><?php echo e($partner['monogram']); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="partner-body">
                        <?php if ($partner['type'] !== ''): ?><span class="partner-type"><?php echo e($partner['type']); ?></span><?php endif; ?>
                        <span class="partner-name"><?php echo e($partner['name']); ?></span>
                        <?php if ($partner['note'] !== ''): ?><span class="partner-note-text"><?php echo e($partner['note']); ?></span><?php endif; ?>
                    </span>
                <?php if ($hasUrl): ?>
                </a>
                <?php else: ?>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <p class="partner-ack">In addition to the organisations named here, KYEDI thanks its members, well-wishers, mentors and the local government structures whose support makes this work possible. An organisation’s name or logo appears on this page only after it has agreed and the Executive Committee has approved the wording.</p>
    </div>
</section>

<section class="section partner-section partner-section-alt partner-anchor" id="philosophy">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <span class="eyebrow">Philosophy</span>
            <h2>Partnership that protects the mission.</h2>
            <p>The Constitution identifies relationships with government institutions, local authorities, NGOs, businesses, training institutions, financial institutions, technology organizations and development partners. Every relationship should support KYEDI’s objectives and protect its independence and integrity.</p>
            <p>We look for partners who bring more than money: market access, technical advice, teaching, tools, time and honest feedback. Agreements stay simple and written down, roles are clear on both sides, and support that would compromise KYEDI’s values or its members is declined.</p>
            <h3>What we ask of a partner</h3>
            <ul class="check-list">
                <li>Respect for our members, their savings and their time — no pressure, no exploitation and no hidden charges.</li>
                <li>Commitments put in writing, with a named contact on each side and a clear period of arrangement.</li>
                <li>Something practical added: a market, a skill, a tool, advice, technology or time.</li>
                <li>Willingness to be accountable for what was promised and to hear feedback from members.</li>
            </ul>
        </div>
    </div>
</section>

<section class="section partner-section partner-anchor" id="ways">
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Ways to partner</span>
            <h2>The kinds of partnership we work under.</h2>
            <p>Most partnerships begin with one practical activity — a training day, a market for members’ produce, a piece of equipment — and grow from there. These are the relationships the Constitution provides for.</p>
        </div>
        <ul class="role-list">
            <?php foreach ($ways as $way): ?>
                <li data-reveal>
                    <span class="role-name"><?php echo e($way['name']); ?></span>
                    <span class="role-focus"><?php echo e($way['focus']); ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section partner-section partner-section-alt partner-anchor" id="start">
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Starting a partnership</span>
            <h2>Four steps, kept simple.</h2>
            <p>No long tender process, and no informal handshake that leaves members unsure of what was agreed. This is how a partnership with KYEDI is set up.</p>
        </div>
        <div class="process-list" data-reveal>
            <?php foreach ($steps as $step): ?>
                <article class="process-step">
                    <div>
                        <h3><?php echo e($step['title']); ?></h3>
                        <p><?php echo e($step['text']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="partner-ask" data-reveal>
            <div>
                <h3>Not sure where you fit?</h3>
                <p>Tell us what you work with and what you are looking for. We will say honestly whether a partnership with KYEDI is the right match, and if it is not, we will say that too.</p>
            </div>
            <a class="text-link" href="<?php echo e(public_url('contact.php')); ?>">Start the conversation <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div>
            <span class="eyebrow">Work with us</span>
            <h2>Build something that lasts in Kisala.</h2>
            <p>Skills, savings, enterprise and markets — if you have any of these and want them within reach of young people in Kisala, we should be talking.</p>
        </div>
        <div class="cta-actions">
            <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Partner with KYEDI <span aria-hidden="true">↗</span></a>
            <a class="button button-outline" href="<?php echo e(public_url('donate.php')); ?>">Support KYEDI <span aria-hidden="true">↗</span></a>
        </div>
    </div>
</section>
<?php render_public_footer(); ?>

