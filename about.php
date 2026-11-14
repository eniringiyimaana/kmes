<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$site = public_site_settings();
render_public_header('About us', $site['about_summary'], 'about', 'about.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>About us</span></div>
        <span class="eyebrow">About KYEDI</span>
        <h1>Young people building stronger possibilities.</h1>
        <p><?php echo e($site['about_summary']); ?></p>
    </div>
</section>

<section id="where-we-work" class="content-section">
    <div class="container split-grid">
        <div data-reveal>
            <span class="eyebrow">Who we are</span>
            <h2>A youth-led community organization in Kisala.</h2>
            <p>The Kisala Youth Enterprise &amp; Development Initiative (KYEDI) is a community-based, youth-focused non-profit organization dedicated to economic empowerment, entrepreneurship, skills development, savings and community development.</p>
            <p>KYEDI primarily operates within Kisala Sub-County and surrounding communities, working in coordination with local government administrative structures, including the Sub-County and District Community Development Offices.</p>
        </div>
        <div class="feature-panel gold" data-reveal aria-hidden="true"><div class="panel-symbol">K</div></div>
    </div>
</section>

<section class="section vm-section">
    <div class="container">
        <div class="vm-heading" data-reveal>
            <h2>Building Economic Independence Through Youth Unity</h2>
            <p>The <strong>Kisala Youth Enterprise &amp; Development Initiative (KYEDI)</strong> was born out of a shared realization among rural youths in Luwuuna Parish: sustainable livelihood is created when young people pool their energy, learn practical trades, save consistently, and manage their own enterprises.</p>
        </div>
        <div class="vm-grid">
            <article class="vm-card" data-reveal>
                <span class="vm-icon vm-icon-eye" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg></span>
                <h3>Our Vision</h3>
                <p>A self-reliant and economically empowered generation of young people creating sustainable opportunities and transforming their communities.</p>
            </article>
            <article class="vm-card" data-reveal>
                <span class="vm-icon vm-icon-target" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg></span>
                <h3>Our Mission</h3>
                <p>To empower young people with skills, savings, enterprise opportunities, technology and collective action to establish sustainable livelihoods, businesses and community development initiatives.</p>
            </article>
            <article class="vm-card vm-card-motto" data-reveal>
                <span class="vm-icon vm-icon-star" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.5l2.95 6.02 6.64.96-4.8 4.68 1.13 6.6L12 17.6l-5.92 3.16 1.13-6.6-4.8-4.68 6.64-.96z"/></svg></span>
                <h3>Our Motto</h3>
                <p class="vm-motto-quote">&ldquo;Together We Work, Earn, Save and Grow&rdquo;</p>
                <p>Every word in our motto signifies an essential discipline: collective solidarity, honest effort, fair compensation, disciplined savings, and shared community growth.</p>
            </article>
        </div>
    </div>
</section>

<section class="section stories-section">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <span class="eyebrow">Governance and accountability</span>
            <h2>Built for participation, responsibility and continuity.</h2>
            <p>The Constitution provides for a General Assembly as the supreme authority, with daily management delegated to an Executive Committee and supported by functional committees. These include Finance/Savings, Enterprise, Membership and Training, ICT and Communications, and Safeguarding.</p>
            <p>Financial records, enterprise accounts, decisions and organizational resources are to be documented and properly managed. The Constitution also provides for formal CBO registration through the Kisala Sub-County Community Development Office and registration-file maintenance at Kyankwanzi District Local Government headquarters.</p>
        </div>
        <div class="value-grid" style="margin-top: 55px">
            <article class="value-card" data-reveal><span>01</span><h3>Integrity</h3><p>Honesty in decisions, finances and relationships.</p></article>
            <article class="value-card" data-reveal><span>02</span><h3>Accountability</h3><p>Responsibility for organizational resources and tasks.</p></article>
            <article class="value-card" data-reveal><span>03</span><h3>Transparency</h3><p>Proper documentation of decisions and financial activities.</p></article>
            <article class="value-card" data-reveal><span>04</span><h3>Teamwork</h3><p>Active cooperation toward common objectives.</p></article>
            <article class="value-card" data-reveal><span>05</span><h3>Innovation</h3><p>Encouraging practical solutions and new ideas.</p></article>
            <article class="value-card" data-reveal><span>06</span><h3>Self-reliance</h3><p>Promoting sustainable independent sources of income.</p></article>
            <article class="value-card" data-reveal><span>07</span><h3>Inclusiveness</h3><p>Meaningful youth participation regardless of background.</p></article>
            <article class="value-card" data-reveal><span>08</span><h3>Responsible enterprise</h3><p>Ethical and environmentally sound business practices.</p></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Join the work</span><h2>Together We Work, Earn, Save and Grow.</h2><p>Whether you want to join as a young person, mentor a member, support the work or partner with KYEDI, we welcome a conversation.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('membership.php')); ?>">Get involved <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
