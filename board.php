<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Governance & Board of Directors', 'How KYEDI is governed: General Assembly, Trustees, Board of Directors and Executive Committee.', 'board', 'board.php');

/**
 * Public board content: loaded from the Leadership & Board manager in
 * admin/website.php (public_leadership table), with constitutional office
 * rows as a safe fallback when the database has no published entries.
 *
 * KYEDI Constitution: General Assembly (supreme authority) > Trustees
 * (3-5 custodians, Art 8.11) > Board of Directors / Funding Board
 * (5 members) > Executive / Management Committee (9 positions).
 */
$fallbackDirectors = [
    [
        'role' => 'Board Chairperson',
        'monogram' => 'BC',
        'name' => '',
        'title' => 'Board of Directors',
        'bio' => '',
        'photo' => '',
        'summary' => 'Chairs the 5-member Board of Directors / Funding Board, which oversees strategy, funds and accountability between General Assembly meetings.',
    ],
    [
        'role' => 'Board Member',
        'monogram' => 'BM',
        'name' => '',
        'title' => 'Board of Directors',
        'bio' => '',
        'photo' => '',
        'summary' => 'Member of the 5-member Board of Directors / Funding Board. Appointed for oversight of funds, strategy and organisational accountability.',
    ],
    [
        'role' => 'Board Member',
        'monogram' => 'BM',
        'name' => '',
        'title' => 'Board of Directors',
        'bio' => '',
        'photo' => '',
        'summary' => 'Member of the 5-member Board of Directors / Funding Board. Appointed for oversight of funds, strategy and organisational accountability.',
    ],
    [
        'role' => 'Board Member',
        'monogram' => 'BM',
        'name' => '',
        'title' => 'Board of Directors',
        'bio' => '',
        'photo' => '',
        'summary' => 'Member of the 5-member Board of Directors / Funding Board. Appointed for oversight of funds, strategy and organisational accountability.',
    ],
    [
        'role' => 'Board Member',
        'monogram' => 'BM',
        'name' => '',
        'title' => 'Board of Directors',
        'bio' => '',
        'photo' => '',
        'summary' => 'Member of the 5-member Board of Directors / Funding Board. Appointed for oversight of funds, strategy and organisational accountability.',
    ],
];

/**
 * Governance organs described by the KYEDI Constitution.
 */
$fallbackBodies = [
    [
        'name' => 'General Assembly',
        'focus' => 'The supreme authority of the organisation. All Full Members take part, approve the constitution, elect leaders and decide dissolution.',
    ],
    [
        'name' => 'Trustees (3-5)',
        'focus' => 'Custodians of the mission and assets (Article 8.11). Founding idea bearers who guard the constitution and long-term purpose.',
    ],
    [
        'name' => 'Board of Directors / Funding Board (5 members)',
        'focus' => 'Appointed oversight body for strategy, funds and accountability. Board Members contribute UGX 10,000 per month (Article 9.4).',
    ],
    [
        'name' => 'Executive / Management Committee (9 positions)',
        'focus' => 'Chairperson, Vice Chairperson, General Secretary, Assistant Secretary, Treasurer, Enterprise & Investment Coordinator, Youth Programs & Training Coordinator, ICT & Communications Officer, Safeguarding & Welfare Officer.',
    ],
    [
        'name' => 'Functional committees',
        'focus' => 'Finance and savings, enterprise, membership and training, ICT and communications, and safeguarding groups that support the offices.',
    ],
];
$dbDirectors = function_exists('public_leadership_entries') ? public_leadership_entries('board', 'person') : [];
$directors = [];
foreach ($dbDirectors as $entry) {
    $directors[] = [
        'role' => $entry['office'],
        'monogram' => public_leadership_monogram($entry['office'], $entry['monogram']),
        'name' => $entry['name'],
        'title' => $entry['outside_title'],
        'bio' => $entry['bio'],
        'photo' => $entry['photo_path'],
        'summary' => $entry['responsibility'] !== '' ? $entry['responsibility'] : 'Responsibilities are published after Executive Committee approval.',
    ];
}
if (empty($directors)) $directors = $fallbackDirectors;
$dbBodies = function_exists('public_leadership_entries') ? public_leadership_entries('board', 'role') : [];
$bodies = [];
foreach ($dbBodies as $entry) {
    $bodies[] = ['name' => $entry['office'], 'focus' => $entry['responsibility'], 'photo' => $entry['photo_path'] ?? ''];
}
if (empty($bodies)) $bodies = $fallbackBodies;
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Governance & Board</span></div>
        <span class="eyebrow">Governance & Board of Directors</span>
        <h1>How KYEDI is governed.</h1>
        <p>KYEDI is governed by its General Assembly, guided by Trustees, overseen by a 5-member Board of Directors and run day-to-day by a 9-member Executive Committee — as set out in the KYEDI Constitution. Thank you to everyone who serves.</p>
    </div>
</section>

<section class="section board-section">
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Board of Directors (5 members)</span>
            <h2>Who oversees KYEDI.</h2>
            <p>The KYEDI Constitution provides for a 5-member Board of Directors / Funding Board: a Board Chairperson and four Board Members. They are appointed for oversight of strategy, funds and accountability — distinct from the 9-member Executive Committee that runs daily work (see <a href="<?php echo e(public_url('team.php')); ?>">Our team</a>).</p>
        </div>
        <div class="board-list">
            <?php foreach ($directors as $person): ?>
                <?php $hasName = $person['name'] !== ''; ?>
                <article class="board-member" data-reveal>
                    <div class="board-portrait">
                        <?php if ($person['photo'] !== ''): ?>
                            <img src="<?php echo e(public_url($person['photo'])); ?>" alt="<?php echo e(($hasName ? $person['name'] . ', ' : '') . $person['role']); ?>" loading="lazy">
                        <?php else: ?>
                            <span class="board-monogram" aria-hidden="true"><?php echo e($person['monogram']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="board-info">
                        <span class="board-role"><?php echo e($person['role']); ?></span>
                        <h3><?php echo e($hasName ? $person['name'] : $person['role']); ?></h3>
                        <?php if ($person['title'] !== ''): ?>
                            <p class="board-position"><?php echo e($person['title']); ?></p>
                        <?php endif; ?>
                        <div class="board-bio">
                            <span class="board-bio-label"><?php echo $hasName ? 'Bio' : 'Responsibilities'; ?></span>
                            <p><?php echo e($person['bio'] !== '' ? $person['bio'] : $person['summary']); ?></p>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="board-note">Names, photographs and biographies appear on this page only after each Board Member consents and the wording is approved. Signatures, NINs, private member records and confidential governance documents are never published.</p>
    </div>
</section>

<section class="section board-section board-section-alt" id="governance">
    <style>#governance .role-list li{display:flex;gap:14px;align-items:flex-start}#governance .role-thumb{flex:0 0 64px;width:64px;height:64px;border-radius:14px;overflow:hidden;background:#fff;border:1px solid #e5e7eb;display:inline-flex;align-items:center;justify-content:center;padding:4px}#governance .role-thumb img{width:100%;height:100%;object-fit:contain;display:block}#governance .role-text{display:block;min-width:0}#governance .role-list .role-name{display:block}#governance .role-list .role-focus{display:block}</style>
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">How KYEDI is governed</span>
            <h2>Oversight belongs to the whole organisation.</h2>
            <p>Responsibility is shared across elected offices and committees so that decisions stay transparent, records stay proper and members keep taking part.</p>
        </div>
        <ul class="role-list" data-reveal>
            <?php foreach ($bodies as $body): ?>
                <li>
                    <?php if (!empty($body['photo'])): ?>
                        <span class="role-thumb"><img src="<?php echo e(public_url($body['photo'])); ?>" alt="<?php echo e($body['name']); ?>" loading="lazy"></span>
                    <?php endif; ?>
                    <span class="role-text"><span class="role-name"><?php echo e($body['name']); ?></span>
                    <span class="role-focus"><?php echo e($body['focus']); ?></span></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section board-section">
    <div class="container">
        <div class="section-heading" data-reveal><span class="eyebrow">Public information</span><h2>What we can share responsibly.</h2></div>
        <ul class="role-list" data-reveal>
            <li>
                <span class="role-name">Trustees (Article 8.11)</span>
                <span class="role-focus">The 3-5 Trustees are custodians of the mission and assets. Trustee identities are published here only after consent and General Assembly approval.</span>
            </li>
            <li>
                <span class="role-name">Approved biographies</span>
                <span class="role-focus">Professional and community roles are published only after consent and verification.</span>
            </li>
            <li>
                <span class="role-name">Accountability</span>
                <span class="role-focus">Governance and reporting information is published in a clear, accessible and privacy-conscious way.</span>
            </li>
            <li>
                <span class="role-name">No private records</span>
                <span class="role-focus">Signatures, NINs, personal records and confidential governance documents remain protected.</span>
            </li>
            <li>
                <span class="role-name">Open participation</span>
                <span class="role-focus">Members can learn how the organisation is structured and how accountability is maintained.</span>
            </li>
        </ul>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Questions about governance</span><h2>Ask how KYEDI is organised.</h2><p>We welcome respectful questions from members, partners and community members.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact KYEDI <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>


