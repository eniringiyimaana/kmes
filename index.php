<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$site = public_site_settings();
$storyCards = public_story_cards(3);
$impactFigures = public_impact_figures();
$figureItems = [
    'members' => ['singular' => 'Active member', 'plural' => 'Active members', 'url' => 'membership.php'],
    'projects' => ['singular' => 'Project worked on', 'plural' => 'Projects worked on', 'url' => 'work.php'],
    'programmes' => ['singular' => 'Training programme', 'plural' => 'Training programmes', 'url' => 'work.php#skills-for-opportunity'],
    'connections' => ['singular' => 'Community connection', 'plural' => 'Community connections', 'url' => 'partners.php'],
];
$impactMetrics = [
    'members' => [
        'tone' => 'gold',
        'description' => 'Young people organized into the KYEDI pathway through membership, training and shared enterprise.',
    ],
    'programmes' => [
        'tone' => 'coral',
        'description' => 'Training programmes building practical skills, financial discipline and confidence.',
    ],
    'connections' => [
        'tone' => 'leaf',
        'description' => 'Community connections and partners linked to KYEDI’s work in Kisala.',
    ],
];
$impactMetricItems = [];
foreach ($impactMetrics as $metricKey => $metric) {
    if (!array_key_exists($metricKey, $impactFigures)) {
        continue;
    }
    $impactMetricItems[$metricKey] = [
        'tone' => $metric['tone'],
        'description' => $metric['description'],
        'value' => number_format((int) $impactFigures[$metricKey]),
    ];
}
render_public_header('', '', 'home', '');
?>

<section class="hero video-hero">
    <?php
    $heroVideoPath = trim((string) ($site['hero_video_path'] ?? ''));
    $heroVideoUrl = $heroVideoPath !== '' ? public_url($heroVideoPath) : public_url('assets/video-of-ed.mp4');
    $heroVideoMime = $heroVideoPath !== '' ? (match (strtolower(pathinfo($heroVideoPath, PATHINFO_EXTENSION))) { 'webm' => 'video/webm', 'ogv', 'ogg' => 'video/ogg', default => 'video/mp4' }) : 'video/mp4';
    ?>
    <video class="hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true" data-background-video>
        <source src="<?php echo e($heroVideoUrl); ?>" type="<?php echo e($heroVideoMime); ?>">
        Your browser does not support embedded video.
    </video>
    <div class="container hero-grid video-hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><?php echo e($site['hero_eyebrow']); ?></span>
            <h1><?php echo e($site['hero_title']); ?></h1>
            <p class="hero-lead"><?php echo e($site['hero_text']); ?></p>
            <div class="hero-actions">
                <a class="button" href="<?php echo e(public_url('work.php')); ?>">Explore our work <span aria-hidden="true">↗</span></a>
                <a class="button button-outline" href="<?php echo e(public_url('about.php')); ?>">Meet KYEDI</a>
            </div>
            <div class="hero-note" aria-label="Our focus areas">
                <span><i></i> Organize</span>
                <span><i></i> Train</span>
                <span><i></i> Save</span>
                <span><i></i> Build</span>
            </div>
        </div>
    </div>
    <button class="video-toggle" type="button" aria-label="Pause background video" aria-pressed="true" data-video-toggle>Pause video</button>
</section>

<?php if ($impactFigures): ?>
<section class="figures-strip" aria-labelledby="figures-title">
    <div class="container figures-strip-inner">
        <h2 class="sr-only" id="figures-title">KYEDI at a glance</h2>
        <div class="figures-list">
            <?php foreach ($figureItems as $key => $figure): ?>
                <?php if (!array_key_exists($key, $impactFigures)) continue; ?>
                <a class="figure-item" href="<?php echo e(public_url($figure['url'])); ?>">
                    <span class="figure-dot" aria-hidden="true"></span>
                    <span><strong><?php echo e((string) $impactFigures[$key]); ?></strong> <?php echo e($impactFigures[$key] === 1 ? $figure['singular'] : $figure['plural']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-intro">
    <div class="container intro-layout">
        <div class="intro-copy">
            <div class="section-heading centered" data-reveal>
                <span class="eyebrow">Why we exist</span>
                <h2>Young people deserve<br>real opportunity.</h2>
                <p>KYEDI exists to help young people move from limited access to skills, capital and markets toward sustainable livelihoods and stronger communities.</p>
            </div>
            <div class="focus-grid">
                <article class="focus-card focus-card-sage" data-reveal>
                    <span class="card-number">01</span>
                    <h3>Organize</h3>
                    <p>Bring committed young people together around shared responsibilities, learning and a clear Code of Conduct.</p>
                </article>
                <article class="focus-card focus-card-cream" data-reveal>
                    <span class="card-number">02</span>
                    <h3>Train and save</h3>
                    <p>Build practical skills, financial discipline and confidence through learning and responsible saving.</p>
                </article>
                <article class="focus-card focus-card-gold" data-reveal>
                    <span class="card-number">03</span>
                    <h3>Build enterprise</h3>
                    <p>Apply learning through lawful businesses, agriculture, poultry, services, handcrafts and other approved activities.</p>
                </article>
                <article class="focus-card focus-card-coral" data-reveal>
                    <span class="card-number">04</span>
                    <h3>Grow together</h3>
                    <p>Strengthen livelihoods, partnerships and community development through disciplined, accountable action.</p>
                </article>
            </div>
        </div>
        <aside class="location-card" data-reveal aria-labelledby="location-title">
            <div class="map-frame">
                <iframe
                    title="Map showing Luwuuna Parish in Kisala Sub-County, Uganda"
                    src="https://www.openstreetmap.org/export/embed.html?bbox=31.4749724%2C0.8822904%2C31.5149724%2C0.9222904&amp;layer=mapnik&amp;marker=0.9022904%2C31.4949724"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
                <div class="map-overlay">
                    <span class="eyebrow">Where we work</span>
                    <h2 id="location-title">Luwuuna Parish, Kisala.</h2>
                    <p>Kyankwanzi District, Uganda</p>
                </div>
            </div>
            <div class="map-card-footer">
                <a href="https://www.openstreetmap.org/?mlat=0.9022904&amp;mlon=31.4949724#map=14/0.9022904/31.4949724" target="_blank" rel="noopener noreferrer">Open larger map <span aria-hidden="true">↗</span></a>
                <span>Map data © OpenStreetMap contributors</span>
            </div>
        </aside>
    </div>
</section>

<section class="section impact-metrics" aria-labelledby="impact-metrics-title">
    <div class="container">
        <div class="impact-metrics-head">
            <div class="impact-metrics-copy" data-reveal>
                <span class="eyebrow">Impact</span>
                <h2 id="impact-metrics-title">Data-driven and evidence-based.</h2>
                <p>KYEDI collects, reviews and uses data to understand what is changing on the ground — who joins, what they learn, what they earn and what they save — so decisions are guided by evidence rather than assumption.</p>
            </div>
            <a class="button button-coral impact-metrics-cta" href="<?php echo e(public_url('impact.php')); ?>">Impact <span aria-hidden="true">↗</span></a>
        </div>
        <?php if ($impactMetricItems): ?>
            <div class="impact-metrics-list">
                <?php foreach ($impactMetricItems as $metric): ?>
                    <div class="impact-metric impact-metric-<?php echo e($metric['tone']); ?>">
                        <strong><?php echo e($metric['value']); ?></strong>
                        <p><?php echo e($metric['description']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="impact-metrics-note" data-reveal>Figures are drawn from KYEDI’s own records and update as the work grows. See the <a href="<?php echo e(public_url('program-dashboard.php')); ?>">program dashboard</a> for the indicators we track.</p>
        <?php endif; ?>
    </div>
</section>

<section class="section mission-section">
    <div class="container mission-grid">
        <div class="mission-art" data-reveal aria-hidden="true">
            <div class="mission-circle"><span>People<br>first</span></div>
            <div class="mission-line line-one"></div><div class="mission-line line-two"></div>
            <div class="mission-dot dot-one"></div><div class="mission-dot dot-two"></div><div class="mission-dot dot-three"></div>
        </div>
        <div class="mission-copy" data-reveal>
            <span class="eyebrow">What KYEDI is building</span>
            <h2>From shared effort to sustainable opportunity.</h2>
            <p>KYEDI brings young people together around a clear pathway: organize, train, save, build enterprise, invest and create community development.</p>
            <p>The goal is not activity for its own sake. It is practical capability, responsible enterprise and stronger choices for young people and their families.</p>
            <a class="text-link" href="<?php echo e(public_url('membership.php')); ?>">Join the beginning <span aria-hidden="true">→</span></a>
        </div>
    </div>
</section>

<section class="section stories-section">
    <div class="container">
        <div class="section-row" data-reveal>
            <div class="section-heading"><span class="eyebrow">Stories & updates</span><h2>Ideas worth sharing.</h2></div>
            <a class="text-link" href="<?php echo e(public_url('stories.php')); ?>">View all stories <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($storyCards): ?>
            <div class="story-grid">
                <?php foreach ($storyCards as $card): ?>
                    <?php $story = $card['story']; $cover = $card['cover']; ?>
                    <article class="story-card" data-reveal>
                        <div class="story-card-media<?php echo $cover ? '' : ' is-placeholder'; ?>">
                            <?php if ($cover): ?>
                                <a class="story-card-media-link" href="<?php echo e(public_story_url($story['slug'])); ?>" aria-label="Read <?php echo e($story['title']); ?>"><img src="<?php echo e($cover['url']); ?>" alt="<?php echo e($cover['alt_text'] ?: $story['title']); ?>" loading="lazy"></a>
                            <?php endif; ?>
                            <?php if ($cover && $card['caption'] !== ''): ?><p class="story-card-caption"><?php echo e($card['caption']); ?></p><?php endif; ?>
                        </div>
                        <div class="story-card-body">
                            <div class="story-meta"><span><?php echo e($story['category']); ?></span><time datetime="<?php echo e($story['published_at']); ?>"><?php echo e(public_date($story['published_at'])); ?></time></div>
                            <h3><a href="<?php echo e(public_story_url($story['slug'])); ?>"><?php echo e($story['title']); ?></a></h3>
                            <p><?php echo e($story['excerpt']); ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state" data-reveal>
                <span aria-hidden="true">✦</span>
                <h3>New stories are on the way.</h3>
                <p>Approved stories and updates will appear here. Until then, explore the work and approach that guide KYEDI.</p>
                <a class="button button-outline" href="<?php echo e(public_url('work.php')); ?>">Explore our work</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section impact-section">
    <div class="container impact-grid">
        <div data-reveal><span class="eyebrow light">The KYEDI pathway</span><h2>Work. Earn.<br>Save. Grow.</h2></div>
        <div class="impact-list" data-reveal>
            <div><strong>01</strong><span>Organize young people around shared purpose</span></div>
            <div><strong>02</strong><span>Build practical skills and financial discipline</span></div>
            <div><strong>03</strong><span>Create lawful enterprise and income</span></div>
            <div><strong>04</strong><span>Invest in livelihoods and community development</span></div>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div>
            <span class="eyebrow">Let’s build what lasts</span>
            <h2>Join the beginning of KYEDI.</h2>
            <p>Bring your energy, experience or support. Together We Work, Earn, Save and Grow.</p>
        </div>
        <a class="button button-accent" href="<?php echo e(public_url('membership.php')); ?>">Get involved <span aria-hidden="true">↗</span></a>
    </div>
</section>

<?php render_public_footer(); ?>

