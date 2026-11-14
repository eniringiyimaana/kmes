<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Research', 'KYEDI research, learning, evaluation and evidence priorities.', 'research', 'research.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url('impact.php')); ?>">Our Impact</a><span aria-hidden="true">/</span><span>Research</span></div>
        <span class="eyebrow">Our Impact</span>
        <h1>Research that helps the work improve.</h1>
        <p>KYEDI’s research and learning approach will help us ask better questions, understand what works and strengthen community-led practice.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <h2>Learning should belong to the people doing the work.</h2>
            <p>Our research will combine practical reflection, learner and community feedback, programme data and careful review. Findings will be used to improve programmes, share useful learning and support honest accountability.</p>
        </div>
        <div class="topic-grid" style="margin-top: 55px">
            <article class="topic-card" data-reveal><span class="card-number">01</span><h3>Foundational skills</h3><p>Which learning approaches help children and young people build durable foundational skills?</p></article>
            <article class="topic-card" data-reveal><span class="card-number">02</span><h3>Education systems</h3><p>What support helps education structures and community education teams work consistently?</p></article>
            <article class="topic-card" data-reveal><span class="card-number">03</span><h3>Community practice</h3><p>How can participation, feedback and local leadership strengthen lasting progress?</p></article>
        </div>
    </div>
</section>

<section class="section mission-section">
    <div class="container split-grid">
        <div data-reveal>
            <span class="eyebrow">Research principles</span>
            <h2>Use evidence with care.</h2>
            <ul class="check-list">
                <li>Respect consent, dignity, privacy and safeguarding.</li>
                <li>Be clear about limitations, context and what evidence cannot show.</li>
                <li>Share findings in accessible language with communities and partners.</li>
                <li>Use learning to improve practice, not only to produce reports.</li>
            </ul>
        </div>
        <div class="feature-panel gold" data-reveal aria-hidden="true"><div class="panel-symbol">?</div></div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Research with us</span><h2>Bring a question or an area of experience.</h2><p>Schools, education teams, researchers, local authorities and community partners can help shape useful learning.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact KYEDI <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
