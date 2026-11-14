<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
$storyCards = public_story_cards(24);
$isBlog = defined('KYEDI_PUBLIC_BLOG_VIEW') || basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'blog.php';
$pageLabel = $isBlog ? 'Blog' : 'Stories & updates';
render_public_header($pageLabel, $isBlog ? 'Read approved KYEDI stories, ideas and updates.' : 'Read approved stories, ideas and updates from KYEDI.', $isBlog ? 'blog' : 'stories', $isBlog ? 'blog.php' : 'stories.php');
?>

<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span><?php echo e($pageLabel); ?></span></div>
        <span class="eyebrow"><?php echo e($pageLabel); ?></span>
        <h1>Ideas, learning and progress worth sharing.</h1>
        <p>This space is for carefully approved public updates. We share what is useful, relevant and respectful — never private programme or personal information.</p>
    </div>
</section>

<section class="content-section stories-section">
    <div class="container">
        <?php if ($storyCards): ?>
            <div class="story-grid">
                <?php foreach ($storyCards as $card): ?>
                    <?php $story = $card['story']; $cover = $card['cover']; $mediaCount = count($card['media']); ?>
                    <article class="story-card" data-reveal>
                        <div class="story-card-media<?php echo $cover ? '' : ' is-placeholder'; ?>">
                            <?php if ($cover): ?>
                                <a class="story-card-media-link" href="<?php echo e(public_story_url($story['slug'])); ?>" aria-label="Read <?php echo e($story['title']); ?>"><img src="<?php echo e($cover['url']); ?>" alt="<?php echo e($cover['alt_text'] ?: $story['title']); ?>" loading="lazy"></a>
                            <?php endif; ?>
                            <?php if ($cover && $card['caption'] !== ''): ?><p class="story-card-caption"><?php echo e($card['caption']); ?></p><?php endif; ?>
                        </div>
                        <div class="story-card-body">
                            <div class="story-meta"><span><?php echo e($story['category']); ?></span><time datetime="<?php echo e($story['published_at']); ?>"><?php echo e(public_date($story['published_at'])); ?></time></div>
                            <h2><a href="<?php echo e(public_story_url($story['slug'])); ?>"><?php echo e($story['title']); ?></a></h2>
                            <p><?php echo e($story['excerpt']); ?></p>
                            <?php if ($mediaCount): ?><span class="story-media-count"><?php echo $mediaCount; ?> attachment<?php echo $mediaCount === 1 ? '' : 's'; ?></span><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" data-reveal>
                <span aria-hidden="true">✦</span>
                <h2>New stories are on the way.</h2>
                <p>Approved stories and updates will be published here. Until then, learn more about our work and the principles that guide it.</p>
                <a class="button button-outline" href="<?php echo e(public_url('work.php')); ?>">Explore our work</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><span class="eyebrow">Stay connected</span><h2>Have a story or idea to share?</h2><p>We welcome clear, thoughtful perspectives on practical progress.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Get in touch <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
