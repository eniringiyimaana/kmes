<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
header('Content-Type: text/plain; charset=UTF-8');

echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /includes/\n";
echo "Disallow: /portal/\n";
echo "Disallow: /contact.php?\n";
echo "Disallow: /search.php\n";
echo "\n";
echo 'Sitemap: ' . public_url('sitemap.php') . "\n";
