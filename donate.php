<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Donate', 'Support practical learning, stronger education systems and community education teams.', 'donate', 'donate.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Donate</span></div>
        <span class="eyebrow">Support KYEDI</span>
        <h1>Help build what lasts.</h1>
        <p>Your support can help young people learn, strengthen the systems around them and build more capable communities.</p>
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

<section class="section mission-section">
    <div class="container split-grid">
        <div data-reveal>
            <span class="eyebrow">Give through an official channel</span>
            <h2>We are not publishing unverified payment details.</h2>
            <p>KYEDI’s secure online donation connection and official payment instructions will be added only after the organisation approves them. Until then, please contact us through the official enquiry form and ask how you can support the work.</p>
            <a class="button" href="<?php echo e(public_url('contact.php')); ?>">Contact KYEDI <span aria-hidden="true">↗</span></a>
        </div>
        <div class="feature-panel gold" data-reveal aria-hidden="true"><div class="panel-symbol">♥</div></div>
    </div>
</section>

<section class="section cta-section">
    <div class="container quote-panel" data-reveal>
        <blockquote>“Together We Work, Earn, Save and Grow.”</blockquote>
        <p>Support the work. Strengthen the community. Build something that lasts.</p>
    </div>
</section>
<?php render_public_footer(); ?>
