<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Our approach', 'Learn how KYEDI approaches practical skills, enterprise development and continuous learning.', 'approach', 'approach.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Our approach</span></div>
        <span class="eyebrow">Our approach</span>
        <h1>Work together. Learn openly. Grow sustainably.</h1>
        <p>KYEDI’s approach joins youth participation, practical skills, responsible savings, enterprise and accountability so progress can last.</p>
    </div>
</section>

<section class="section model-section">
    <div class="container">
        <div class="model-heading" data-reveal>
            <h2>The KYEDI Development Model</h2>
            <p>Our sequential roadmap guides young people from initial skill acquisition to sustained enterprise ownership.<br>Every phase reinforces the next in a self-sustaining cycle.</p>
        </div>
        <div class="model-grid">
            <article class="model-card" data-reveal>
                <div class="model-top"><span class="model-num">01</span><span class="model-tag">Skills Foundation</span></div>
                <span class="model-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h6a4 4 0 0 1 4 4v12a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v12a3 3 0 0 1 3-3h7z"/></svg></span>
                <h3>LEARN</h3>
                <p>Practical, market-relevant vocational training in poultry management, bricklaying, farm labour methods, and digital office tools.</p>
                <div class="model-foot"><span>Phase 01 of 06</span><span class="model-next">&mdash; Next Stage</span></div>
            </article>
            <article class="model-card" data-reveal>
                <div class="model-top"><span class="model-num">02</span><span class="model-tag">Productive Labor</span></div>
                <span class="model-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg></span>
                <h3>WORK</h3>
                <p>Forming disciplined youth enterprise teams to execute real commercial contracts, land prep, and building projects.</p>
                <div class="model-foot"><span>Phase 02 of 06</span><span class="model-next">&mdash; Next Stage</span></div>
            </article>
            <article class="model-card" data-reveal>
                <div class="model-top"><span class="model-num">03</span><span class="model-tag">Income Generation</span></div>
                <span class="model-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/></svg></span>
                <h3>EARN</h3>
                <p>Receiving fair, prompt remuneration: 70% direct wage pay from farm contracts, brick sales, and digital bureau services.</p>
                <div class="model-foot"><span>Phase 03 of 06</span><span class="model-next">&mdash; Next Stage</span></div>
            </article>
            <article class="model-card" data-reveal>
                <div class="model-top"><span class="model-num">04</span><span class="model-tag">Capital Accumulation</span></div>
                <span class="model-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 5c-1.5 0-2.8 1.4-3 2-3.5-1.5-11-.3-11 5 0 1.8 0 3 2 4.5V20h4v-2h3v2h4v-4c1.2-1.1 2-2.7 2-4.5 0-1-.2-1.9-.5-2.7C20.4 6.4 20 5 19 5z"/><path d="M2 9v1c0 1.1.9 2 2 2h1"/><path d="M16 11h.01"/></svg></span>
                <h3>SAVE</h3>
                <p>Mandatory savings culture with members depositing at least UGX 5,000 monthly into individual protected accounts.</p>
                <div class="model-foot"><span>Phase 04 of 06</span><span class="model-next">&mdash; Next Stage</span></div>
            </article>
            <article class="model-card" data-reveal>
                <div class="model-top"><span class="model-num">05</span><span class="model-tag">Productive Assets</span></div>
                <span class="model-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></span>
                <h3>INVEST</h3>
                <p>Reinvesting collective surpluses into agricultural inputs, knapsack sprayers, layer flocks, and solar power equipment.</p>
                <div class="model-foot"><span>Phase 05 of 06</span><span class="model-next">&mdash; Next Stage</span></div>
            </article>
            <article class="model-card" data-reveal>
                <div class="model-top"><span class="model-num">06</span><span class="model-tag">Sustainable Future</span></div>
                <span class="model-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/><path d="M14.1 6a7 7 0 0 0-1.1 4c4.1-.1 5.9-.8 6.9-2.5-1.5-1.7-3.6-2-5.8-1.5z"/></svg></span>
                <h3>GROW</h3>
                <p>Transitioning from vulnerability to dignified economic resilience, resilient families, and community transformation.</p>
                <div class="model-foot"><span>Phase 06 of 06</span><span class="model-next">&mdash; Next Stage</span></div>
            </article>
        </div>
    </div>
</section>

<section class="section stories-section">
    <div class="container">
        <div class="section-heading" data-reveal><span class="eyebrow">Core values</span><h2>The values behind the work.</h2></div>
        <div class="value-grid" style="margin-top: 45px">
            <article class="value-card" data-reveal><span>01</span><h3>Integrity and accountability</h3><p>Honesty in decisions, finances and relationships, with responsibility for resources and tasks.</p></article>
            <article class="value-card" data-reveal><span>02</span><h3>Transparency</h3><p>Proper documentation of decisions, activities and financial affairs.</p></article>
            <article class="value-card" data-reveal><span>03</span><h3>Teamwork</h3><p>Active cooperation toward common objectives and the wellbeing of the wider community.</p></article>
            <article class="value-card" data-reveal><span>04</span><h3>Innovation</h3><p>Practical solutions, new ideas and thoughtful responses to changing needs.</p></article>
            <article class="value-card" data-reveal><span>05</span><h3>Self-reliance</h3><p>Responsible independent income and the confidence to contribute to community development.</p></article>
            <article class="value-card" data-reveal><span>06</span><h3>Inclusiveness</h3><p>Meaningful youth participation regardless of background.</p></article>
            <article class="value-card" data-reveal><span>07</span><h3>Community service</h3><p>Enterprise and development that positively impacts the wider community.</p></article>
            <article class="value-card" data-reveal><span>08</span><h3>Responsible enterprise</h3><p>Ethical and environmentally sound business practices.</p></article>
        </div>
    </div>
</section>

<section class="section">
    <div class="container quote-panel" data-reveal>
        <blockquote>“Together We Work, Earn, Save and Grow.”</blockquote>
        <p>The KYEDI motto and a reminder that sustainable enterprise is built through participation, discipline and care.</p>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Let’s work together</span><h2>Bring a perspective. Build a partnership.</h2><p>Tell us what responsible, community-led enterprise looks like from where you work.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact KYEDI <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
