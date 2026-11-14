<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Our Impact', 'How KYEDI will understand, measure and share progress.', 'impact', 'impact.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Our Impact</span></div>
        <span class="eyebrow">Our Impact</span>
        <h1>What progress looks like.</h1>
        <p>Impact is more than activity. It is stronger learning, healthier education systems and young people and communities with more confidence to move forward.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="content-narrow prose" data-reveal>
            <h2>We will measure what matters.</h2>
            <p>KYEDI will use clear indicators, regular reflection and community feedback to understand whether our work is creating meaningful and sustained change.</p>
        </div>
        <div class="topic-grid" style="margin-top: 55px">
            <article class="topic-card" data-reveal><span class="card-number">01</span><h3>Learning progress</h3><p>Whether children and young people are building foundational skills and applying what they learn.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">02</span><h3>Stronger systems</h3><p>Whether education structures and community education teams are more capable, connected and consistent.</p></article>
            <article class="topic-card" data-reveal><span class="card-number">03</span><h3>Community participation</h3><p>Whether young people, families and partners are engaged, heard and able to contribute to shared progress.</p></article>
        </div>
    </div>
</section>

<section class="section mission-section">
    <div class="container content-narrow">
        <div class="section-heading" data-reveal><span class="eyebrow">How we will learn</span><h2>Listen. Measure. Improve. Share.</h2><p>Our impact approach will be practical, honest and accountable.</p></div>
        <div class="process-list" style="margin-top: 42px">
            <article class="process-step" data-reveal><div><h3>Listen to context</h3><p>Understand the needs, experiences and conditions that shape each programme area.</p></div></article>
            <article class="process-step" data-reveal><div><h3>Track meaningful indicators</h3><p>Agree on measures that show participation, learning, capability and change—not activity alone.</p></div></article>
            <article class="process-step" data-reveal><div><h3>Review and improve</h3><p>Use learning, feedback and evidence to adjust practice and strengthen what works.</p></div></article>
            <article class="process-step" data-reveal><div><h3>Share responsibly</h3><p>Publish approved findings in a clear way while protecting people, partners and confidential information.</p></div></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Explore our impact</span><h2>See how we will know progress.</h2><p>Visit the program dashboard for planned indicators or learn how our research and learning work will guide the journey.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('program-dashboard.php')); ?>">Program Dashboard <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
