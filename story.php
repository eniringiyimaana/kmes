<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$slug = public_clean_text($_GET['slug'] ?? '', 160);
$story = preg_match('/^[a-z0-9-]+$/i', $slug) ? public_story($slug) : null;
if (!$story) {
    http_response_code(404);
    render_public_header('Story not found', 'The requested story could not be found.', 'stories', 'stories.php');
} else {
    render_public_header($story['title'], $story['excerpt'], 'stories', 'story.php?slug=' . rawurlencode($story['slug']));
}
$relatedCards = array_values(array_filter(public_story_cards(4), static fn (array $card): bool => ($card['story']['slug'] ?? '') !== ($story['slug'] ?? '')));
$storyMedia = $story ? public_story_media((int) ($story['id'] ?? 0)) : [];
?>

<?php if ($story): ?>
    <article>
        <header class="article-hero">
            <div class="container content-narrow">
                <a class="back-link" href="<?php echo e(public_url('stories.php')); ?>">← All stories</a>
                <div class="article-meta"><span><?php echo e($story['category']); ?></span><time datetime="<?php echo e($story['published_at']); ?>"><?php echo e(public_date($story['published_at'])); ?></time></div>
                <h1><?php echo e($story['title']); ?></h1>
            </div>
        </header>
        <div class="article-body">
            <div class="container content-narrow prose">
                <?php if ($storyMedia): ?>
                    <div class="story-media-gallery" aria-label="Media attached to this story">
                        <?php foreach ($storyMedia as $mediaItem): ?>
                            <figure class="story-media-item story-media-<?php echo e($mediaItem['media_type']); ?>">
                                <?php if ($mediaItem['media_type'] === 'image'): ?>
                                    <img src="<?php echo e($mediaItem['url']); ?>" alt="<?php echo e($mediaItem['alt_text'] ?: $story['title']); ?>" loading="lazy">
                                <?php else: ?>
                                    <video controls preload="metadata" playsinline src="<?php echo e($mediaItem['url']); ?>"><a href="<?php echo e($mediaItem['url']); ?>">Download the video</a></video>
                                <?php endif; ?>
                                <?php if (!empty($mediaItem['caption'])): ?><figcaption><?php echo e($mediaItem['caption']); ?></figcaption><?php endif; ?>
                            </figure>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p><?php echo nl2br(e($story['content'])); ?></p>
            </div>
        </div>
    </article>
<?php else: ?>
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">404</span>
            <h1>We could not find that story.</h1>
            <p>It may have moved, been archived, or is not yet published. Explore the latest approved stories and updates instead.</p>
            <a class="button" href="<?php echo e(public_url('stories.php')); ?>">View all stories</a>
        </div>
    </section>
<?php endif; ?>

<?php if ($story && $relatedCards): ?>
    <section class="section stories-section">
        <div class="container">
            <div class="section-row"><div class="section-heading"><span class="eyebrow">Keep reading</span><h2>More from KYEDI.</h2></div><a class="text-link" href="<?php echo e(public_url('stories.php')); ?>">All stories <span aria-hidden="true">→</span></a></div>
            <div class="story-grid">
                <?php foreach (array_slice($relatedCards, 0, 3) as $card): ?>
                    <?php $item = $card['story']; $cover = $card['cover']; ?>
                    <article class="story-card" data-reveal>
                        <div class="story-card-media<?php echo $cover ? '' : ' is-placeholder'; ?>">
                            <?php if ($cover): ?>
                                <a class="story-card-media-link" href="<?php echo e(public_story_url($item['slug'])); ?>" aria-label="Read <?php echo e($item['title']); ?>"><img src="<?php echo e($cover['url']); ?>" alt="<?php echo e($cover['alt_text'] ?: $item['title']); ?>" loading="lazy"></a>
                            <?php endif; ?>
                            <?php if ($cover && $card['caption'] !== ''): ?><p class="story-card-caption"><?php echo e($card['caption']); ?></p><?php endif; ?>
                        </div>
                        <div class="story-card-body">
                            <div class="story-meta"><span><?php echo e($item['category']); ?></span><time datetime="<?php echo e($item['published_at']); ?>"><?php echo e(public_date($item['published_at'])); ?></time></div>
                            <h3><a href="<?php echo e(public_story_url($item['slug'])); ?>"><?php echo e($item['title']); ?></a></h3>
                            <p><?php echo e($item['excerpt']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
<?php render_public_footer(); ?>
