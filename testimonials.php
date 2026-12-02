<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$voices = [];
foreach (public_story_cards(12) as $card) {
    $category = (string) ($card['story']['category'] ?? '');
    if (stripos($category, 'voice') !== false || stripos($category, 'testimonial') !== false) {
        $voices[] = $card;
    }
}

render_public_header('Community voices', 'Approved first-hand accounts and testimonials from the KYEDI community.', 'testimonials', 'testimonials.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Community voices</span></div>
        <span class="eyebrow">From the field</span>
        <h1>Heard from the people doing the work.</h1>
        <p>First-hand accounts are published here only after approval and safeguarding review. No quotes are invented or attributed without consent.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <?php if ($voices === []): ?>
            <div class="empty-state" data-reveal>
                <span aria-hidden="true">✦</span>
                <h3>Approved testimonials are on the way.</h3>
                <p>We do not publish attributed quotes until the speaker has consented and the text has been checked. Until then, read the latest field stories and updates.</p>
                <a class="button button-outline" href="<?php echo e(public_url('stories.php')); ?>">Read stories <span aria-hidden="true">→</span></a>
            </div>
        <?php else: ?>
            <div class="module-grid two">
                <?php foreach ($voices as $card): ?>
                    <?php $story = $card['story']; ?>
                    <article class="voice-card" data-reveal>
                        <p class="voice-quote">“<?php echo e(public_clean_text((string) ($story['excerpt'] ?? ''), 300)); ?>”</p>
                        <h3><a href="<?php echo e(public_story_url((string) $story['slug'])); ?>"><?php echo e($story['title']); ?></a></h3>
                        <div class="voice-meta"><?php echo e($story['category']); ?> · <?php echo e(public_date((string) ($story['published_at'] ?? ''))); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Share your experience.</h2><p>If you have taken part in KYEDI training, enterprise or volunteer work, tell us what changed. We will ask for consent before publishing anything.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Get in touch <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
