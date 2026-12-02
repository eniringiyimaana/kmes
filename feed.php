<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/rss+xml; charset=UTF-8');

$stories = public_stories(20);
$organization = public_site_settings()['organization_name'];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0">
<channel>
    <title><?php echo e($organization); ?> — Stories &amp; Updates</title>
    <link><?php echo e(public_url('stories.php')); ?></link>
    <description>Approved public stories and updates from KYEDI.</description>
    <language>en</language>
    <lastBuildDate><?php echo e(date(DATE_RSS)); ?></lastBuildDate>
<?php foreach ($stories as $story): ?>
<?php $link = public_story_url((string) $story['slug']); ?>
    <item>
        <title><?php echo e((string) $story['title']); ?></title>
        <link><?php echo e($link); ?></link>
        <guid isPermaLink="true"><?php echo e($link); ?></guid>
        <pubDate><?php echo e(date(DATE_RSS, (int) strtotime((string) $story['published_at']))); ?></pubDate>
        <category><?php echo e((string) ($story['category'] ?? 'Update')); ?></category>
        <description><?php echo e((string) ($story['excerpt'] ?? '')); ?></description>
    </item>
<?php endforeach; ?>
</channel>
</rss>
