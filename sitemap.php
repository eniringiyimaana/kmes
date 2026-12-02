<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/xml; charset=UTF-8');

$paths = ['', 'work.php', 'impact.php', 'program-dashboard.php', 'research.php', 'donate.php', 'approach.php', 'stories.php', 'blog.php', 'gallery.php', 'team.php', 'board.php', 'partners.php', 'reports.php', 'membership.php', 'marketplace.php', 'about.php', 'contact.php', 'safeguarding.php', 'privacy.php', 'faq.php', 'opportunities.php', 'events.php', 'testimonials.php', 'accessibility.php', 'cookie-policy.php'];
$entries = array_map(static fn (string $path): array => ['loc' => public_url($path), 'lastmod' => date('Y-m-d')], $paths);
foreach (public_stories(100) as $story) {
    $entries[] = [
        'loc' => public_story_url($story['slug']),
        'lastmod' => date('Y-m-d', strtotime((string) $story['published_at'])),
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($entries as $entry) {
    echo "  <url><loc>" . htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc><lastmod>" . e($entry['lastmod']) . "</lastmod></url>\n";
}
echo '</urlset>' . "\n";
