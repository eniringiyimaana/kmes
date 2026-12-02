<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$tracks = [
    ['num' => '01', 'tone' => 'amber', 'title' => 'Youth Enterprise Member', 'desc' => 'For youth aged 18–35 in Luwuuna or Kyankwanzi looking to master trades in poultry, brick production, agro-services, or digital bureau.', 'terms' => ['One-time admission fee: UGX 5,000', 'Monthly savings target: Min UGX 5,000', 'Access to 70% paid contract shifts'], 'foot' => 'Immediate Apprenticeship Intake'],
    ['num' => '02', 'tone' => 'purple', 'title' => 'Enterprise Team Lead', 'desc' => 'Take operational responsibility as a crew captain: supervising kiln firing, managing layer flock feeding, or leading land clearing brigades.', 'terms' => ['Practical field supervision', 'Daily stock & muster roll logging', 'Performance dividend bonus'], 'foot' => 'Supervisory Experience Built'],
    ['num' => '03', 'tone' => 'blue', 'title' => 'Volunteer & Mentor', 'desc' => 'Share professional skills as a visiting agronomist, veterinary officer, accounting mentor, or computer literacy coach.', 'terms' => ['Part-time or weekend schedule', 'Field travel facilitation', 'Official NGO fellowship letter'], 'foot' => 'Meaningful Grassroots Impact'],
    ['num' => '04', 'tone' => 'green', 'title' => 'Supporter & Partner', 'desc' => 'Community elders, business leaders, and supporters providing institutional support, mentorship and strategic funding. (Board Members are appointed under the Constitution — not through this track.)', 'terms' => ['Voluntary support contributions', 'Partnership recognition', 'Impact updates'], 'foot' => 'Strategic Support Role'],
];

/**
 * Constitutional membership categories (KYEDI Constitution):
 * Full Members (voting, UGX 5,000 admission + min UGX 5,000/month savings),
 * Associate Members, Honorary Members, and Trustees (3-5 custodians).
 */

$fallbackOpenings = [
    ['unit_label' => 'Luwuuna Demonstration Poultry & Layer Unit', 'engagement_type' => 'enterprise', 'title' => 'Assistant Poultry Unit Caretaker & Flock Supervisor', 'location' => 'KYEDI Youth Farm Compound, Luwuuna Parish', 'intake_label' => 'Ongoing Intake (Quarterly Cohort)', 'terms' => 'Direct egg sales dividend share + daily enterprise shift stipend', 'responsibilities' => ['Supervise daily morning and afternoon layer flock feeding (32kg layers mash)', 'Conduct shell candling, grading, and packaging of over 210 table eggs daily', 'Maintain drinker disinfection and strict footbath biosecurity protocols'], 'eligibility' => ['KYEDI Ordinary Member in good standing (or eligible youth applicant aged 18–35)', 'Demonstrated diligence and passion for commercial poultry husbandry']],
    ['unit_label' => 'KYEDI Farm Labour & Agro-Service Brigade', 'engagement_type' => 'enterprise', 'title' => 'Farm Labour Brigade Field Coordinator', 'location' => 'Luwuuna Farmlands, Kisala Sub-County', 'intake_label' => 'Immediate Openings for Planting Season', 'terms' => 'Guaranteed 70% direct wage pay per client contract (EX-RES-2026-012)', 'responsibilities' => ['Mobilize and coordinate 14-member youth labour teams for client farm assignments', 'Measure field acreage, inspect land clearing conditions, and assign safety gear', 'Maintain daily brigade muster rolls and verify task completion with the farmer'], 'eligibility' => ['Practical experience in ox-ploughing, land clearing, or knapsack chemical spraying', 'Strong peer leadership and dispute resolution skills among rural youth']],
    ['unit_label' => 'Agriculture & Crops Demonstration', 'engagement_type' => 'volunteer', 'title' => 'Volunteer Agronomist & Organic Extension Mentor', 'location' => 'Luwuuna Parish & Kyankwanzi District', 'intake_label' => 'Open for Q4 Season', 'terms' => 'Field transport facilitation stipend + official volunteer certificate', 'responsibilities' => ['Train youth cohorts on seedbed spacing, compost manure formulation, and crop hygiene', 'Conduct weekly farm walks to inspect vegetable demonstration nursery beds', 'Provide basic soil testing guidance and advise on low-cost organic pest deterrents'], 'eligibility' => ['Certificate, Diploma, or Degree in Agriculture, Agronomy, or Rural Development', 'Availability for 2 half-days per week or weekend coaching sessions']],
    ['unit_label' => 'Kisala Digital Bureau & Secretarial Center', 'engagement_type' => 'enterprise', 'title' => 'Digital Bureau & e-Citizen Service Assistant', 'location' => 'Kisala Trading Centre, Main Road', 'intake_label' => 'Rolling Admission', 'terms' => 'Bureau service commission share + free ICT apprenticeship', 'responsibilities' => ['Assist local residents with computer typesetting, official photocopying, and scanning', 'Guide community members through online government portal forms (URA, NIRA, UNEB)', 'Monitor solar battery inverter systems and ensure device security'], 'eligibility' => ['Basic typing skills (minimum 25 WPM) and familiarity with Microsoft Office / PDF tools', 'Friendly, patient customer service demeanor with community elders']],
    ['unit_label' => 'Luwuuna Youth Handcraft & Fiber Guild', 'engagement_type' => 'volunteer', 'title' => 'Handcraft & Fiber Guild Master Artisan Trainer', 'location' => 'Luwuuna Community Hall, Kasozi Village', 'intake_label' => 'Open Intake', 'terms' => 'Artisan workshop materials allowance + sales commission bonus', 'responsibilities' => ['Train young mothers in traditional banana-fiber drying, splitting, and tight weaving', 'Introduce modern color dyeing using sustainable local plant roots and extracts', 'Inspect finished shopping baskets and decorative mats for export standard finishing'], 'eligibility' => ['Proven expertise in traditional Ugandan fiber weaving and craft design', 'Empathetic mentoring style for young rural mothers and single parents']],
    ['unit_label' => 'KYEDI Secretariat & Financial Records', 'engagement_type' => 'volunteer', 'title' => 'Volunteer Community Bookkeeping & Records Mentor', 'location' => 'KYEDI Secretariat, Kisala', 'intake_label' => 'Immediate Opening', 'terms' => 'Volunteer fellowship certificate + lunch & field travel allowance', 'responsibilities' => ['Assist Treasurer Ssenabulya David with reconciling physical cash receipt vouchers', 'Cross-check member savings account passbooks against the master KIMES ledger', 'Deliver practical bookkeeping workshops for youth enterprise team captains'], 'eligibility' => ['Background in accounting, SACCO finance, business administration, or commerce', 'High personal integrity and confidentiality clearance']],
];

$dbOpenings = public_team_openings();
$openings = $dbOpenings !== [] ? $dbOpenings : $fallbackOpenings;
$openCount = count($openings);
$formErrors = [];
$formSuccess = false;
$formOld = ['full_name' => '', 'gender' => 'Male', 'phone' => '', 'email' => '', 'village' => '', 'pathway' => 'Enterprise Team Lead / Captain', 'target_role' => '', 'availability' => 'Contract Shifts (Flexible call-up based on field jobs)', 'skills' => '', 'motivation' => ''];
$requestedRole = public_clean_text((string) ($_GET['role'] ?? ''), 200);
if ($requestedRole !== '' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $formOld['target_role'] = $requestedRole;
}
$formToken = public_csrf_token();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['team_application'])) {
    foreach (array_keys($formOld) as $f) {
        $lim = $f === 'motivation' ? 2000 : ($f === 'skills' ? 1000 : 200);
        $formOld[$f] = public_clean_text($_POST[$f] ?? '', $lim);
    }
    if (!public_csrf_is_valid((string) ($_POST['public_csrf_token'] ?? ''))) $formErrors[] = 'Your session expired. Please review the form and try again.';
    if (($_POST['website'] ?? '') !== '') { header('Location: ' . public_url('membership.php?sent=1#apply')); exit; }
    if ($formOld['full_name'] === '') $formErrors[] = 'Please enter your full legal name.';
    if ($formOld['phone'] === '') $formErrors[] = 'Please enter an active telephone contact.';
    if ($formOld['village'] === '') $formErrors[] = 'Please enter your village of residence.';
    if (public_text_length($formOld['motivation']) < 10) $formErrors[] = 'Please tell us why you want to join (at least 10 characters).';
    $database = public_db();
    if (!$formErrors && (!$database || !public_table_exists($database, 'public_team_applications'))) $formErrors[] = 'The application service is temporarily unavailable. Please try again later.';
    if (!$formErrors) {
        $stmt = $database->prepare('INSERT INTO public_team_applications (full_name, gender, phone, email, village, pathway, target_role, availability, skills, motivation, consent_given) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
        $appEmail = $formOld['email'] !== '' ? $formOld['email'] : null;
        if ($stmt && $stmt->bind_param('ssssssssss', $formOld['full_name'], $formOld['gender'], $formOld['phone'], $appEmail, $formOld['village'], $formOld['pathway'], $formOld['target_role'], $formOld['availability'], $formOld['skills'], $formOld['motivation']) && $stmt->execute()) {
            $_SESSION['public_csrf_token'] = bin2hex(random_bytes(32));
            $formToken = $_SESSION['public_csrf_token'];
            $formSuccess = true;
            foreach (array_keys($formOld) as $f) $formOld[$f] = '';
            $formOld['gender'] = 'Male';
        } else {
            $formErrors[] = 'We could not send your application right now. Please try again later.';
        }
    }
}
if (isset($_GET['sent']) && !$formSuccess && !$formErrors) $formSuccess = true;
render_public_header('Join Our Team', 'Work, lead, and build community livelihoods with KYEDI in Luwuuna Parish.', 'membership', 'membership.php');
?>
<section class="team-hero">
    <div class="container">
        <span class="team-eyebrow" data-reveal>KYEDI People &amp; Livelihoods · Luwuuna Parish</span>
        <h1 data-reveal>Work, Lead, and Build Community Livelihoods With KYEDI</h1>
        <div class="team-ethos" data-reveal><span>Our Operational Ethos</span><strong>&ldquo;Together We Work, Earn, Save and Grow&rdquo;</strong></div>
        <p class="team-hero-copy" data-reveal>Whether you are an ambitious young person seeking paid enterprise work, an experienced craftsperson, a volunteer agronomist, or a community patron, KYEDI provides structured, dignified pathways to earn, save, and transform Kyankwanzi District.</p>
        <div class="team-hero-actions" data-reveal>
            <a class="button button-accent" href="#apply">Submit Expression of Interest <span aria-hidden="true">&rarr;</span></a>
            <a class="button team-ghost" href="#openings">View <?php echo $openCount; ?> Active Openings</a>
        </div>
        <ul class="team-assurances" data-reveal>
            <li>70% Direct Wage Allocation (EX-RES-2026-012)</li>
            <li>Zero Commingling of Savings</li>
            <li>Dual-Key Safe Custody Transparency</li>
        </ul>
    </div>
</section>

<section class="section tracks-section">
    <div class="container">
        <div class="tracks-heading" data-reveal><span>Structured Engagement Tracks</span><h2>Four Ways You Can Join Our Team</h2><p>We operate as a community youth enterprise and cooperative development body. Find the path that fits your current goals and stage of life.</p></div>
        <div class="tracks-grid">
            <?php foreach ($tracks as $track): ?>
            <article class="track-card track-<?php echo e($track['tone']); ?>" data-reveal>
                <span class="track-num"><?php echo e($track['num']); ?></span>
                <h3><?php echo e($track['title']); ?></h3>
                <p><?php echo e($track['desc']); ?></p>
                <div class="track-terms"><span>Key Terms:</span><ul><?php foreach ($track['terms'] as $term): ?><li><?php echo e($term); ?></li><?php endforeach; ?></ul></div>
                <span class="track-foot"><?php echo e($track['foot']); ?></span>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section content-section" id="categories">
    <div class="container">
        <div class="section-heading" data-reveal>
            <span class="eyebrow">Constitutional membership</span>
            <h2>Four membership categories.</h2>
            <p>The KYEDI Constitution recognises four categories. The tracks above are engagement pathways — formal admission follows the constitutional process below.</p>
        </div>
        <div class="topic-grid" data-reveal>
            <article class="topic-card"><span class="card-number">01</span><h3>Full Members</h3><p>Voting members (youth 18–35). One-time admission fee UGX 5,000, minimum monthly savings UGX 5,000, NIN and Code of Conduct agreement. The General Assembly is composed of Full Members.</p></article>
            <article class="topic-card"><span class="card-number">02</span><h3>Associate Members</h3><p>Supporters who take part without full voting rights, admitted under the constitutional criteria.</p></article>
            <article class="topic-card"><span class="card-number">03</span><h3>Honorary Members</h3><p>Conferred for distinguished service to KYEDI and the community, per the constitutional process.</p></article>
            <article class="topic-card"><span class="card-number">04</span><h3>Trustees (3–5)</h3><p>Custodians of the mission and assets under Article 8.11 — the founding idea bearers. Trustee appointment follows the constitutional process, not the engagement tracks.</p></article>
        </div>
    </div>
</section>

<section class="section openings-section" id="openings">
    <div class="container">
        <div class="openings-head" data-reveal>
            <div><span>Active Calls for Expressions of Interest</span><h2>Current Open Team Roles in Luwuuna</h2><p>Explore available paid enterprise shifts, supervisory opportunities, and technical volunteer fellowships.</p></div>
            <div class="programs-filters openings-filters" role="tablist" aria-label="Filter openings">
                <button type="button" class="programs-filter is-active" data-openings-filter="all" role="tab" aria-selected="true">All Openings (<?php echo $openCount; ?>)</button>
                <button type="button" class="programs-filter" data-openings-filter="enterprise" role="tab" aria-selected="false">Enterprise Leads</button>
                <button type="button" class="programs-filter" data-openings-filter="volunteer" role="tab" aria-selected="false">Volunteer Mentors</button>
            </div>
        </div>
        <div class="openings-grid" data-openings-grid>
            <?php foreach ($openings as $opening): ?>
            <article class="opening-card" data-reveal data-engagement="<?php echo e($opening['engagement_type']); ?>">
                <div class="opening-top"><span class="opening-unit"><?php echo e($opening['unit_label']); ?></span><span class="opening-badge"><?php echo $opening['engagement_type'] === 'volunteer' ? 'Volunteer Mentorship' : 'Paid Enterprise Shift'; ?></span></div>
                <h3><?php echo e($opening['title']); ?></h3>
                <p class="opening-meta"><?php echo e($opening['location']); ?> &nbsp;·&nbsp; <?php echo e($opening['intake_label']); ?></p>
                <div class="opening-terms"><span>Remuneration / Terms:</span><p><?php echo e($opening['terms']); ?></p></div>
                <?php if (!empty($opening['responsibilities'])): ?><div class="opening-list"><span>Core Responsibilities:</span><ul><?php foreach ($opening['responsibilities'] as $item): ?><li><?php echo e($item); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if (!empty($opening['eligibility'])): ?><div class="opening-list"><span>Eligibility &amp; Fit:</span><ul><?php foreach ($opening['eligibility'] as $item): ?><li><?php echo e($item); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <div class="opening-foot"><span>KYEDI Secretariat Intake</span><a class="button button-accent button-small" href="#apply" data-apply-role="<?php echo e($opening['title']); ?>">Apply for this Role <span aria-hidden="true">&rarr;</span></a></div>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="programs-empty" data-openings-empty hidden>No openings in this category right now. Try another filter.</p>
    </div>
</section>

<section class="section apply-section" id="apply">
    <div class="container">
        <div class="apply-card" data-reveal>
            <span class="apply-kicker">Official KYEDI Secretariat Form</span>
            <h2>Team Expression of Interest &amp; Application</h2>
            <p class="apply-sub">Submit your details directly to the General Secretary and Executive Committee for vetting and onboarding in Luwuuna Parish.</p>
            <div class="apply-guarantee"><strong>Constitutional Remuneration &amp; Transparency Guarantee:</strong><p>Under Executive Resolution EX-RES-2026-012, youth workers on farm labour and brick contracts receive <strong>70% direct wage pay</strong>. Member personal savings are never commingled. No recruitment fees are charged.</p></div>
            <form method="post" action="<?php echo e(public_url('membership.php')); ?>#apply">
                <input type="hidden" name="public_csrf_token" value="<?php echo e($formToken); ?>">
                <input type="hidden" name="team_application" value="1">
                <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <?php if ($formSuccess): ?><div class="alert alert-success" role="status">Thank you. Your team application has been received for review.</div><?php endif; ?>
                <?php if ($formErrors): ?><div class="alert alert-error" role="alert"><ul style="padding-left:18px;margin:0"><?php foreach ($formErrors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <h3>1. Applicant Personal Coordinates</h3>
                <div class="form-grid">
                    <div class="form-group"><label for="tf-name">Full Legal Name *</label><input id="tf-name" name="full_name" type="text" maxlength="200" required placeholder="e.g. Mukasa Denis" value="<?php echo e($formOld['full_name']); ?>"></div>
                    <div class="form-group"><label for="tf-gender">Gender *</label><select id="tf-gender" name="gender"><option <?php echo $formOld['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option><option <?php echo $formOld['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option></select></div>
                    <div class="form-group"><label for="tf-phone">Active Telephone Contact *</label><input id="tf-phone" name="phone" type="tel" maxlength="50" required placeholder="+256 772 000 000" value="<?php echo e($formOld['phone']); ?>"></div>
                    <div class="form-group"><label for="tf-email">Email Address (Optional)</label><input id="tf-email" name="email" type="email" maxlength="150" placeholder="name@email.com" value="<?php echo e($formOld['email']); ?>"></div>
                    <div class="form-group"><label for="tf-village">Village of Residence *</label><input id="tf-village" name="village" type="text" maxlength="160" required placeholder="e.g. Luwuuna Central, Kasozi, Buleega" value="<?php echo e($formOld['village']); ?>"></div>
                    <div class="form-group"><label for="tf-parish">Parish &amp; Sub-County</label><input id="tf-parish" type="text" value="Luwuuna Parish, Kisala Sub-County" readonly></div>
                </div>
                <h3>2. Role &amp; Engagement Track</h3>
                <div class="form-grid">
                    <div class="form-group"><label for="tf-pathway">Engagement Pathway *</label><select id="tf-pathway" name="pathway"><option>Youth Enterprise Member</option><option <?php echo $formOld['pathway'] === 'Enterprise Team Lead / Captain' ? 'selected' : ''; ?>>Enterprise Team Lead / Captain</option><option <?php echo $formOld['pathway'] === 'Volunteer & Mentor' ? 'selected' : ''; ?>>Volunteer &amp; Mentor</option><option <?php echo $formOld['pathway'] === 'Supporter & Partner' ? 'selected' : ''; ?>>Supporter &amp; Partner</option></select></div>
                    <div class="form-group"><label for="tf-role">Target Role / Position *</label><input id="tf-role" name="target_role" type="text" maxlength="200" data-target-role placeholder="Select a role below or type your interest" value="<?php echo e($formOld['target_role']); ?>"></div>
                    <div class="form-group full"><label for="tf-avail">Availability Schedule *</label><select id="tf-avail" name="availability"><option <?php echo $formOld['availability'] === 'Contract Shifts (Flexible call-up based on field jobs)' ? 'selected' : ''; ?>>Contract Shifts (Flexible call-up based on field jobs)</option><option <?php echo $formOld['availability'] === 'Part-time / Weekends' ? 'selected' : ''; ?>>Part-time / Weekends</option><option <?php echo $formOld['availability'] === 'Full-time Placement' ? 'selected' : ''; ?>>Full-time Placement</option></select></div>
                </div>
                <h3>3. Background &amp; Motivation</h3>
                <div class="form-grid">
                    <div class="form-group full"><label for="tf-skills">Relevant Skills, Experience, or Trades</label><input id="tf-skills" name="skills" type="text" maxlength="1000" placeholder="e.g. Masonry, brick firing, knapsack sprayers, layer vaccination, typing" value="<?php echo e($formOld['skills']); ?>"></div>
                    <div class="form-group full"><label for="tf-why">Why do you want to join the KYEDI team? *</label><textarea id="tf-why" name="motivation" maxlength="2000" required placeholder="State your dedication to honest manual work, team leadership, or community service..."><?php echo e($formOld['motivation']); ?></textarea></div>
                </div>
                <div class="apply-foot"><span>Data protected under Uganda Data Protection &amp; Privacy Act 2019</span><button class="button button-accent" type="submit">Transmit Team Application <span aria-hidden="true">&rarr;</span></button></div>
            </form>
        </div>
    </div>
</section>

<section class="section trust-section">
    <div class="container trust-grid">
        <article data-reveal><h3>Equal Youth Opportunity</h3><p>KYEDI welcomes all young men and women regardless of background. We ensure safe working environments for young mothers and provide protective gear on all construction and farm sites.</p></article>
        <article data-reveal><h3>Zero Tolerance for Exploitation</h3><p>All client contracts are executed under formal transparent rates. Wage payouts are documented in public muster rolls and counter-signed by team captains.</p></article>
        <article data-reveal><h3>Physical Secretariat Presence</h3><p>Have questions before submitting? Visit the Luwuuna Parish Field Secretariat or contact General Secretary Mugisha Emmanuel at secretariat@kyedi.org.</p></article>
    </div>
</section>
<?php render_public_footer(); ?>
