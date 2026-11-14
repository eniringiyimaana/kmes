<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Meet our team', 'The 9-member KYEDI Executive Committee and the programmes and operations roles that carry the work.', 'team', 'team.php');

/**
 * Public team content: loaded from the Leadership & Board manager in
 * admin/website.php (public_leadership table), with the constitutional
 * 9-member Executive Committee as a safe fallback when the database has
 * no published entries.
 */
$fallbackLeadership = [
    [
        'title' => 'Chairperson',
        'monogram' => 'CH',
        'focus' => 'Chairs the General Assembly and Executive Committee, provides overall leadership and represents KYEDI in official engagements.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'Vice Chairperson',
        'monogram' => 'VC',
        'focus' => 'Deputises for the Chairperson, supports oversight of decisions and follows up agreed action points.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'General Secretary',
        'monogram' => 'GS',
        'focus' => 'Keeps official records, correspondence, the membership register and meeting documentation.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'Assistant Secretary',
        'monogram' => 'AS',
        'focus' => 'Supports records, meeting notices and minutes, and helps members with official information.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'Treasurer',
        'monogram' => 'TR',
        'focus' => 'Maintains income and expenditure records, coordinates savings and reports on accountability.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'Enterprise & Investment Coordinator',
        'monogram' => 'EI',
        'focus' => 'Coordinates income-generating activities, market linkages and responsible business practice.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'Youth Programs & Training Coordinator',
        'monogram' => 'YP',
        'focus' => 'Coordinates recruitment, induction, member support and practical skills training.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'ICT & Communications Officer',
        'monogram' => 'IC',
        'focus' => 'Website, social media, digital records and practical ICT skills training.',
        'name' => '',
        'photo' => '',
    ],
    [
        'title' => 'Safeguarding & Welfare Officer',
        'monogram' => 'SW',
        'focus' => 'Protects participants, responds to concerns and supports member wellbeing.',
        'name' => '',
        'photo' => '',
    ],
];

$fallbackOperations = [
    [
        'title' => 'Communications & ICT',
        'focus' => 'Website, social media, digital records and practical ICT skills training.',
    ],
    [
        'title' => 'Enterprise & investment',
        'focus' => 'Income-generating activities, market linkages and responsible business practice.',
    ],
    [
        'title' => 'Finance & savings',
        'focus' => 'Savings groups, budgeting, financial records and accountability.',
    ],
    [
        'title' => 'Membership & training',
        'focus' => 'Recruitment, induction, member support and practical skills training.',
    ],
    [
        'title' => 'Monitoring & reporting',
        'focus' => 'Tracking activities, results and lessons so members and partners can see progress.',
    ],
    [
        'title' => 'Safeguarding & welfare',
        'focus' => 'Protecting participants, responding to concerns and supporting member wellbeing.',
    ],
];
$dbLeadership = function_exists('public_leadership_entries') ? public_leadership_entries('team', 'person') : [];
$leadership = [];
foreach ($dbLeadership as $entry) {
    $leadership[] = [
        'title' => $entry['office'],
        'monogram' => public_leadership_monogram($entry['office'], $entry['monogram']),
        'focus' => $entry['responsibility'] !== '' ? $entry['responsibility'] : ($entry['bio'] !== '' ? $entry['bio'] : 'Responsibilities are published after Executive Committee approval.'),
        'name' => $entry['name'],
        'photo' => $entry['photo_path'],
    ];
}
if (empty($leadership)) $leadership = $fallbackLeadership;
$dbOperations = function_exists('public_leadership_entries') ? public_leadership_entries('team', 'role') : [];
$operations = [];
foreach ($dbOperations as $entry) {
    $operations[] = ['title' => $entry['office'], 'focus' => $entry['responsibility'], 'photo' => $entry['photo_path'] ?? '', 'name' => $entry['name'] ?? ''];
}
if (empty($operations)) $operations = $fallbackOperations;
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Our team</span></div>
        <span class="eyebrow">Our team</span>
        <h1>Meet our team.</h1>
        <p>The KYEDI team is made up of driven, practical and accountable young people united by a shared vision: enterprise, skills and savings that create lasting opportunity in Kisala. We are proud to work together to make that vision a reality.</p>
        <nav class="jump-nav" aria-label="Jump to a team section">
            <span>Jump to:</span>
            <ul class="jump-links">
                <li><a href="#leadership"><span aria-hidden="true">→</span> Leadership team</a></li>
                <li><a href="#operations"><span aria-hidden="true">→</span> Programmes &amp; operations</a></li>
            </ul>
        </nav>
    </div>
</section>

<section class="section team-section team-anchor" id="leadership">
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Executive Committee (9 positions)</span>
            <h2>Leadership is a shared responsibility.</h2>
            <p>The Constitution provides for a 9-member Executive / Management Committee supported by functional committees: Chairperson, Vice Chairperson, General Secretary, Assistant Secretary, Treasurer, Enterprise & Investment Coordinator, Youth Programs & Training Coordinator, ICT & Communications Officer, and Safeguarding & Welfare Officer.</p>
        </div>
        <div class="team-grid">
            <?php foreach ($leadership as $person): ?>
                <?php $hasName = $person['name'] !== ''; ?>
                <article class="person-card" data-reveal>
                    <div class="person-portrait">
                        <?php if ($person['photo'] !== ''): ?>
                            <img src="<?php echo e(public_url($person['photo'])); ?>" alt="<?php echo e(($hasName ? $person['name'] . ', ' : '') . $person['title']); ?>" loading="lazy">
                        <?php else: ?>
                            <span class="person-monogram" aria-hidden="true"><?php echo e($person['monogram']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="person-body">
                        <?php if ($hasName): ?><span class="person-role"><?php echo e($person['title']); ?></span><?php endif; ?>
                        <h3><?php echo e($hasName ? $person['name'] : $person['title']); ?></h3>
                        <p><?php echo e($person['focus']); ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="team-note">Individual names, photographs and biographies appear on this page only after each office holder consents and the Executive Committee approves the wording. Signatures, NINs, private member records and confidential documents are never published.</p>
    </div>
</section>

<section class="section team-section team-section-alt team-anchor" id="operations">
    <style>#operations .role-list li{display:flex;gap:14px;align-items:flex-start}#operations .role-thumb{flex:0 0 64px;width:64px;height:64px;border-radius:14px;overflow:hidden;background:#fff;border:1px solid #e5e7eb;display:inline-flex;align-items:center;justify-content:center;padding:4px}#operations .role-thumb img{width:100%;height:100%;object-fit:contain;display:block}#operations .role-list .role-text{display:block;min-width:0}#operations .role-list .role-name{display:block}#operations .role-list .role-focus{display:block}</style>
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Programmes &amp; operations</span>
            <h2>Programmes &amp; operations staff.</h2>
            <p>Day-to-day work sits with the people who plan, teach, record, save, connect and follow up. These are the working roles that carry KYEDI's programmes and operations.</p>
        </div>
        <ul class="role-list">
            <?php foreach ($operations as $role): ?>
                <li data-reveal>
                    <?php if (!empty($role['photo'])): ?>
                        <span class="role-thumb"><img src="<?php echo e(public_url($role['photo'])); ?>" alt="<?php echo e($role['title']); ?>" loading="lazy"></span>
                    <?php endif; ?>
                    <span class="role-text"><span class="role-name"><?php echo e($role['title']); ?></span>
                    <span class="role-focus"><?php echo e($role['focus']); ?></span></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="section mission-section">
    <div class="container quote-panel" data-reveal>
        <blockquote>“Together We Work, Earn, Save and Grow.”</blockquote>
        <p>Every office and role on this page comes from the KYEDI Constitution and the approved public profile. Nothing about our members is published without consent.</p>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Join the team</span><h2>Interested in joining our team?</h2><p>We are always looking for the next KYEDI builder. Whether you can teach, organise, build, advise or connect people to opportunity, there is a place to start.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('membership.php')); ?>">View opportunities <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
