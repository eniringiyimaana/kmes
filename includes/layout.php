<?php
declare(strict_types=1);

function public_safe_link(string $url): string
{
    return preg_match('#^https://#i', trim($url)) ? trim($url) : '';
}

function render_public_header(
    string $pageTitle,
    string $pageDescription,
    string $currentPage = 'home',
    string $canonicalPath = 'index.php',
    array $extraStyles = [],
    array $extraScripts = []
): void {
    $site = public_site_settings();
    $organization = $site['organization_name'];
    $title = $pageTitle === '' ? $organization : $pageTitle . ' | ' . $organization;
    $description = $pageDescription !== '' ? $pageDescription : $site['about_summary'];
    public_canonical_path($canonicalPath);

    // Structured data uses only verified, HTTPS social profiles from settings.
    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $organization,
        'url' => public_url(),
        'description' => $site['about_summary'],
    ];
    $sameAs = [];
    foreach (['facebook_url', 'instagram_url', 'x_url', 'linkedin_url', 'youtube_url'] as $socialKey) {
        $socialUrl = public_safe_link((string) ($site[$socialKey] ?? ''));
        if ($socialUrl !== '') $sameAs[] = $socialUrl;
    }
    if ($sameAs !== []) $structuredData['sameAs'] = $sameAs;
    $jsonLd = json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="<?php echo e($description); ?>">
        <meta name="theme-color" content="#0b3d7b">
        <?php if ($currentPage === 'search' || $currentPage === '404'): ?><meta name="robots" content="noindex,follow"><?php endif; ?>
        <link rel="icon" href="<?php echo e(public_url('assets/logo-clean.png')); ?>" type="image/png">
        <link rel="icon" href="<?php echo e(public_url('assets/favicon-new.ico')); ?>" sizes="16x16 32x32 48x48">
        <link rel="apple-touch-icon" href="<?php echo e(public_url('assets/apple-touch-icon.png')); ?>">
        <meta property="og:title" content="<?php echo e($title); ?>">
        <meta property="og:description" content="<?php echo e($description); ?>">
        <meta property="og:type" content="website">
        <meta property="og:url" content="<?php echo e(public_url($canonicalPath)); ?>">
        <meta property="og:site_name" content="<?php echo e($organization); ?>">
        <meta property="og:image" content="<?php echo e(public_url('assets/og-image.png')); ?>">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="canonical" href="<?php echo e(public_url($canonicalPath)); ?>">
        <link rel="alternate" type="application/rss+xml" title="<?php echo e($organization); ?> stories" href="<?php echo e(public_url('feed.php')); ?>">
        <?php if (is_string($jsonLd)): ?>
        <script type="application/ld+json"><?php echo $jsonLd; ?></script>
        <?php endif; ?>
        <title><?php echo e($title); ?></title>
        <link rel="stylesheet" href="<?php echo e(public_url('assets/css/site.css')); ?>">
        <link rel="stylesheet" href="<?php echo e(public_url('assets/css/dispatches.css')); ?>">
        <link rel="stylesheet" href="<?php echo e(public_url('assets/css/public-extras.css')); ?>">
        <?php foreach ($extraStyles as $extraStyle): ?>
        <link rel="stylesheet" href="<?php echo e(public_url($extraStyle)); ?>">
        <?php endforeach; ?>
        <script src="<?php echo e(public_url('assets/js/site.js')); ?>" defer></script>
        <?php foreach ($extraScripts as $extraScript): ?>
        <script src="<?php echo e(public_url($extraScript)); ?>" defer></script>
        <?php endforeach; ?>
    </head>
    <body>
        <a class="skip-link" href="#main-content">Skip to main content</a>
        <div class="announcement-bar">
            <div class="container announcement-inner">
                <span>Young people. Shared opportunity. Sustainable enterprise.</span>
                <a href="<?php echo e(public_url('membership.php')); ?>">Get involved <span aria-hidden="true">↗</span></a>
            </div>
        </div>
        <header class="site-header" data-site-header>
            <div class="container header-inner">
                <a class="brand" href="<?php echo e(public_url()); ?>" aria-label="<?php echo e($organization); ?> home">
                    <img class="brand-mark brand-mark-photo" src="<?php echo e(public_url('assets/logo-clean.png')); ?>" alt="KYEDI logo" width="40" height="52">
                    <span class="brand-copy">
                        <strong>KYEDI</strong>
                        <small><?php echo e($site['tagline']); ?></small>
                    </span>
                </a>
                <form class="header-search" role="search" action="<?php echo e(public_url('search.php')); ?>" method="get">
                    <label class="sr-only" for="site-search">Search KYEDI</label>
                    <input id="site-search" name="q" type="search" placeholder="Search stories, work, documents…" autocomplete="off">
                    <button type="submit" aria-label="Submit search">⌕</button>
                </form>
                <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-navigation" data-menu-toggle>
                    <span class="sr-only">Open navigation</span>
                    <span></span><span></span><span></span>
                </button>
                <nav class="site-nav" id="site-navigation" aria-label="Main navigation" data-site-nav>
                    <a class="nav-link<?php echo $currentPage === 'about' ? ' active' : ''; ?>" href="<?php echo e(public_url('about.php')); ?>">About</a>
                    <a class="nav-link<?php echo $currentPage === 'work' || $currentPage === 'program' ? ' active' : ''; ?>" href="<?php echo e(public_url('work.php')); ?>">Our Work</a>
                    <a class="nav-link<?php echo in_array($currentPage, ['impact', 'dashboard'], true) ? ' active' : ''; ?>" href="<?php echo e(public_url('impact.php')); ?>">Impact</a>
                    <a class="nav-link<?php echo $currentPage === 'gallery' ? ' active' : ''; ?>" href="<?php echo e(public_url('gallery.php')); ?>">Gallery</a>
                    <a class="nav-link<?php echo $currentPage === 'stories' || $currentPage === 'blog' ? ' active' : ''; ?>" href="<?php echo e(public_url('stories.php')); ?>">Stories</a>
                    <a class="nav-link<?php echo $currentPage === 'membership' ? ' active' : ''; ?>" href="<?php echo e(public_url('membership.php')); ?>">Join</a>
                    <a class="nav-link<?php echo $currentPage === 'marketplace' ? ' active' : ''; ?>" href="<?php echo e(public_url('marketplace.php')); ?>">Marketplace</a>
                    <a class="button button-small nav-donate" href="<?php echo e(public_url('donate.php')); ?>">Donate</a>
                </nav>
            </div>
        </header>
        <main id="main-content">
    <?php
}

function render_public_footer(): void
{
    $site = public_site_settings();
    $organization = $site['organization_name'];
    $socialLinks = [];
    foreach ([
        'Facebook' => 'facebook_url',
        'Instagram' => 'instagram_url',
        'X' => 'x_url',
        'LinkedIn' => 'linkedin_url',
        'YouTube' => 'youtube_url',
    ] as $network => $settingKey) {
        $socialUrl = public_safe_link((string) ($site[$settingKey] ?? ''));
        if ($socialUrl !== '') $socialLinks[$network] = $socialUrl;
    }
    $dispatchTopics = [
        'all' => 'All Dispatches & Notices',
        'reports' => 'Verified quarterly reports',
        'skills' => 'Vocational skills intake notices',
        'commercial' => 'Public commercial announcements',
        'events' => 'Events & community notices',
    ];
    $dispatchState = function_exists('public_dispatch_state') ? public_dispatch_state() : ['status' => '', 'message' => '', 'old' => ['name' => '', 'email' => '', 'topic' => 'all']];
    $dispatchOld = $dispatchState['old'];
    ?>
        </main>
        <div class="dispatches-wrap" id="dispatches">
            <div class="container">
                <div class="dispatches-card" data-reveal>
                    <div>
                        <span class="dispatches-eyebrow"><span aria-hidden="true">◈</span> KYEDI Community Dispatches</span>
                        <h2>Stay Informed on Youth Enterprise &amp; Events</h2>
                        <p>Subscribe to verified quarterly reports, upcoming vocational skills intake notices, and public commercial announcements in Luwuuna Parish.</p>
                    </div>
                    <form class="dispatches-form" method="post" action="<?php echo e(public_url('subscribe.php')); ?>">
                        <input type="hidden" name="public_csrf_token" value="<?php echo e(public_csrf_token()); ?>">
                        <input type="hidden" name="redirect" value="<?php echo e(public_canonical_path()); ?>">
                        <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <?php if (!empty($dispatchState['message'])): ?>
                        <p class="dispatches-alert <?php echo $dispatchState['status'] === 'success' ? 'success' : 'error'; ?>" role="<?php echo $dispatchState['status'] === 'success' ? 'status' : 'alert'; ?>"><?php echo e($dispatchState['message']); ?></p>
                        <?php endif; ?>
                        <div><label class="sr-only" for="dispatch-name">Your name (optional)</label><input id="dispatch-name" name="name" type="text" maxlength="120" autocomplete="name" placeholder="Your Name (Optional)" value="<?php echo e($dispatchOld['name']); ?>"></div>
                        <div><label class="sr-only" for="dispatch-topic">Dispatch topics</label><select id="dispatch-topic" name="topic"><?php foreach ($dispatchTopics as $value => $label): ?><option value="<?php echo e($value); ?>"<?php echo ($dispatchOld['topic'] ?? 'all') === $value ? ' selected' : ''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select></div>
                        <div class="dispatches-email-row">
                            <div class="dispatches-email-field">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6L22 7"/></svg>
                                <label class="sr-only" for="dispatch-email">Email address</label><input id="dispatch-email" name="email" type="email" maxlength="150" autocomplete="email" required placeholder="Enter your email address (e.g. member@email.com)" value="<?php echo e($dispatchOld['email']); ?>">
                            </div>
                            <button class="dispatches-submit" type="submit">Subscribe <span aria-hidden="true">→</span></button>
                        </div>
                        <p class="dispatches-note">We send only verified KYEDI updates. Unsubscribe anytime via <a href="<?php echo e(public_url('contact.php')); ?>">Contact us</a>. See our <a href="<?php echo e(public_url('privacy.php')); ?>">Privacy notice</a>.</p>
                    </form>
                </div>
            </div>
        </div>
        <footer class="site-footer">
            <div class="container footer-grid">
                <div class="footer-intro">
                    <a class="brand brand-footer" href="<?php echo e(public_url()); ?>">
                        <img class="brand-mark brand-mark-photo" src="<?php echo e(public_url('assets/logo-clean.png')); ?>" alt="KYEDI logo" width="44" height="56">
                        <span class="brand-copy"><strong>KYEDI</strong><small><?php echo e($site['tagline']); ?></small></span>
                    </a>
                    <p><?php echo e($site['about_summary']); ?></p>
                    <?php if ($socialLinks): ?>
                        <div class="social-links" aria-label="Social media">
                            <?php foreach ($socialLinks as $network => $link): ?>
                                <a href="<?php echo e($link); ?>" rel="noopener noreferrer" target="_blank"><?php echo e($network); ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div>
                    <h2>Explore</h2>
                    <a href="<?php echo e(public_url('work.php')); ?>">Our work</a>
                    <a href="<?php echo e(public_url('impact.php')); ?>">Our impact</a>
                    <a href="<?php echo e(public_url('program-dashboard.php')); ?>">Program dashboard</a>
                    <a href="<?php echo e(public_url('research.php')); ?>">Research</a>
                    <a href="<?php echo e(public_url('approach.php')); ?>">Our approach</a>
                    <a href="<?php echo e(public_url('stories.php')); ?>">Stories & updates</a>
                    <a href="<?php echo e(public_url('gallery.php')); ?>">Field gallery</a>
                    <a href="<?php echo e(public_url('team.php')); ?>">Our team</a>
                    <a href="<?php echo e(public_url('board.php')); ?>">Governance & Board</a>
                    <a href="<?php echo e(public_url('safeguarding.php')); ?>">Safeguarding & Feedback</a>
                    <a href="<?php echo e(public_url('partners.php')); ?>">Our partners</a>
                    <a href="<?php echo e(public_url('reports.php')); ?>">Reports &amp; Financials</a>
                    <a href="<?php echo e(public_url('blog.php')); ?>">Blog</a>
                    <a href="<?php echo e(public_url('membership.php')); ?>">Get involved</a>
                    <a href="<?php echo e(public_url('marketplace.php')); ?>">Marketplace &amp; Booking Desk</a>
                    <a href="<?php echo e(public_url('about.php')); ?>">About us</a>
                </div>
                <div class="footer-location">
                    <h2>Official Location</h2>
                    <?php $footerPhones = public_contact_phones(); ?>
                    <?php $footerEmails = public_contact_emails(); ?>
                    <?php if (site_setting('contact_address')): ?><address><?php echo nl2br(e(site_setting('contact_address'))); ?></address><?php endif; ?>
                    <?php foreach ($footerPhones as $phone): ?>
                    <a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo e($phone); ?> (Secretariat)</a>
                    <?php endforeach; ?>
                    <?php foreach ($footerEmails as $email): ?>
                    <a href="mailto:<?php echo e($email); ?>"><?php echo e($email); ?></a>
                    <?php endforeach; ?>
                    <a href="<?php echo e(public_url('contact.php')); ?>">Contact us</a>
                </div>
            </div>
            <nav class="container footer-utility" aria-label="Public services">
                <a href="<?php echo e(public_url('search.php')); ?>">Search</a>
                <a href="<?php echo e(public_url('faq.php')); ?>">FAQ</a>
                <a href="<?php echo e(public_url('opportunities.php')); ?>">Opportunities</a>
                <a href="<?php echo e(public_url('events.php')); ?>">Programme calendar</a>
                <a href="<?php echo e(public_url('testimonials.php')); ?>">Community voices</a>
                <a href="<?php echo e(public_url('accessibility.php')); ?>">Accessibility</a>
                <a href="<?php echo e(public_url('cookie-policy.php')); ?>">Cookie policy</a>
                <a href="<?php echo e(public_url('feed.php')); ?>">RSS</a>
            </nav>
            <div class="container footer-bottom">
                <span>© <?php echo date('Y'); ?> <?php echo e($organization); ?>. All rights reserved.</span>
                <a href="<?php echo e(public_url('privacy.php')); ?>">Privacy</a>
                <a href="<?php echo e(public_url('safeguarding.php')); ?>">Safeguarding</a>
                <a href="<?php echo e(public_url('contact.php')); ?>">Complaints</a>
                <a href="<?php echo e(public_portal_url('login.php')); ?>" rel="nofollow">Staff Login</a>
            </div>
        </footer>
        <aside class="cookie-notice" data-cookie-notice hidden aria-label="Cookie notice">
            <h2>Essential cookies only</h2>
            <p>KYEDI uses one session cookie to keep forms secure and remembers this notice on your device. We do not use advertising or analytics trackers. <a href="<?php echo e(public_url('cookie-policy.php')); ?>">Read the cookie policy</a>.</p>
            <div class="cookie-actions">
                <button class="button button-small" type="button" data-cookie-accept>Understood</button>
            </div>
        </aside>
    </body>
    </html>
    <?php
}
