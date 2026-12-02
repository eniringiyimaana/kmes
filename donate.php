<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$supportSent = isset($_GET['sent']);
$supportToken = public_csrf_token();
render_public_header('Support KYEDI', 'Support practical learning, stronger systems and community enterprise in Luwuuna Parish.', 'donate', 'donate.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Donate</span></div>
        <span class="eyebrow">Support KYEDI</span>
        <h1>Help build what lasts.</h1>
        <p>Your support can help young people learn, build enterprise and strengthen their communities in Luwuuna Parish.</p>
        <?php if ($supportSent): ?><div class="alert alert-success" role="status" style="max-width:680px;margin-top:24px">Thank you. Your support enquiry has been received for review by the secretariat.</div><?php endif; ?>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <h2>Give with purpose and transparency.</h2>
            <p>KYEDI is committed to using resources responsibly, documenting decisions and applying support to approved organisational purposes. We will publish appropriate public information about our work and accountability as it becomes available.</p>
        </div>
        <div class="topic-grid" style="margin-top: 55px">
            <article class="topic-card" data-reveal><span class="card-number">01</span><h3>Stronger learning</h3><p>Support practical skills and learning opportunities for children and young people.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">02</span><h3>Stronger systems</h3><p>Help education teams and local structures become more capable, connected and consistent.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">03</span><h3>Community opportunity</h3><p>Support participation, enterprise, responsible savings and community development.</p></article>
        </div>
    </div>
</section>

<section class="content-section" style="background:var(--surface-alt)">
    <div class="container">
        <div class="module-intro" data-reveal>
            <span class="eyebrow">Give through an official channel</span>
            <h2>We publish payment details only after approval.</h2>
            <p>KYEDI does not publish unverified bank or mobile-money details. Until official instructions are approved, the safe way to begin is to send a support enquiry. The secretariat will confirm the current legitimate channel directly.</p>
        </div>
        <div class="module-grid">
            <article class="module-card" data-reveal><span>Skills</span><h3>Tools and training</h3><p>Practical workshops in poultry, bricks, agro-services and digital work.</p></article>
            <article class="module-card" data-reveal><span>Savings</span><h3>Disciplined growth</h3><p>Records, mentoring and structures that help young people save responsibly.</p></article>
            <article class="module-card" data-reveal><span>Enterprise</span><h3>Real livelihoods</h3><p>Field equipment, stock and market links for lawful youth enterprise.</p></article>
        </div>
    </div>
</section>

<section class="content-section">
    <div class="container split-grid">
        <div data-reveal>
            <div class="section-heading"><span class="eyebrow">Support enquiry</span><h2>Tell us how you would like to help.</h2><p>This is not a payment form. It records your interest so an authorised KYEDI contact can reply with verified instructions.</p></div>
            <ul class="check-list">
                <li>One-off contribution, regular giving, equipment or materials</li>
                <li>Mentorship, professional skills or market connections</li>
                <li>Partnership, research or community event support</li>
            </ul>
            <p class="search-result-meta">Never send money in response to an unverified message. Ask the secretariat to confirm any request.</p>
        </div>
        <div class="form-card" data-reveal>
            <form method="post" action="<?php echo e(public_url('contact.php')); ?>">
                <input type="hidden" name="public_csrf_token" value="<?php echo e($supportToken); ?>">
                <input type="hidden" name="subject" value="Support enquiry">
                <input type="hidden" name="redirect" value="donate.php">
                <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="form-grid">
                    <div class="form-group"><label for="support-name">Your name *</label><input id="support-name" name="name" type="text" maxlength="120" autocomplete="name" required></div>
                    <div class="form-group"><label for="support-email">Email address *</label><input id="support-email" name="email" type="email" maxlength="150" autocomplete="email" required></div>
                    <div class="form-group full"><label for="support-message">How would you like to support KYEDI? *</label><textarea id="support-message" name="message" maxlength="3000" required minlength="20" placeholder="Tell us about the kind of support you have in mind…"></textarea></div>
                    <div class="form-group full"><label class="form-meta"><input type="checkbox" name="consent" value="1" required> <span>I agree that KYEDI may use these details to respond to my support enquiry. *</span></label></div>
                    <div class="form-group full"><button class="button" type="submit">Send support enquiry <span aria-hidden="true">↗</span></button></div>
                </div>
            </form>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container quote-panel" data-reveal>
        <blockquote>“Together We Work, Earn, Save and Grow.”</blockquote>
        <p>Support the work. Strengthen the community. Build something that lasts.</p>
    </div>
</section>
<?php render_public_footer(); ?>
