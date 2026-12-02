<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$query = trim((string) ($_GET['q'] ?? ''));
$results = $query !== '' ? public_search_results($query) : [];
$suggestions = ['poultry', 'bricks', 'savings', 'membership', 'constitution', 'digital bureau'];

render_public_header('Search', 'Search KYEDI stories, programmes, public documents, field media and opportunities.', 'search', 'search.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Search</span></div>
        <span class="eyebrow">Find information</span>
        <h1>Search the public website.</h1>
        <p>Look across approved stories, programmes, the public registry, field media, marketplace listings and current opportunities.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <form class="search-form" role="search" action="<?php echo e(public_url('search.php')); ?>" method="get">
            <label class="sr-only" for="search-page-query">Search KYEDI</label>
            <input id="search-page-query" name="q" type="search" value="<?php echo e($query); ?>" placeholder="Enter two or more keywords…" autocomplete="off" required>
            <button class="button" type="submit">Search <span aria-hidden="true">→</span></button>
        </form>

        <?php if ($query === ''): ?>
            <div class="module-intro centered" style="margin-top:55px" data-reveal>
                <span class="eyebrow">Start here</span>
                <h2>Popular searches</h2>
                <p>Only public information is indexed. Internal member, savings, loan and staff records are never searched from this page.</p>
            </div>
            <div class="pill-row" style="justify-content:center">
                <?php foreach ($suggestions as $suggestion): ?>
                    <a class="pill" href="<?php echo e(public_url('search.php?q=' . rawurlencode($suggestion))); ?>"><?php echo e(ucfirst($suggestion)); ?></a>
                <?php endforeach; ?>
            </div>
        <?php elseif (public_text_length($query) < 2): ?>
            <div class="empty-state" style="margin-top:45px" data-reveal>
                <h3>Use at least two characters.</h3>
                <p>Try a longer keyword such as “poultry”, “savings” or “membership”.</p>
            </div>
        <?php elseif ($results === []): ?>
            <div class="empty-state" style="margin-top:45px" data-reveal>
                <span aria-hidden="true">⌕</span>
                <h3>No public results for “<?php echo e($query); ?>”.</h3>
                <p>Check the spelling, try a broader word, or contact the secretariat if you are looking for an official document.</p>
                <a class="button button-outline" href="<?php echo e(public_url('contact.php')); ?>">Ask the secretariat</a>
            </div>
        <?php else: ?>
            <p class="search-count" role="status"><?php echo count($results); ?> public result<?php echo count($results) === 1 ? '' : 's'; ?> for “<?php echo e($query); ?>”</p>
            <div class="search-results">
                <?php foreach ($results as $result): ?>
                    <article class="search-result" data-reveal>
                        <span class="search-result-type"><?php echo e($result['type']); ?></span>
                        <div>
                            <h3><a href="<?php echo e($result['url']); ?>"><?php echo e($result['title']); ?></a></h3>
                            <?php if ($result['summary'] !== ''): ?><p><?php echo e($result['summary']); ?></p><?php endif; ?>
                            <span class="search-result-meta"><?php echo e($result['meta']); ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Could not find what you need?</h2><p>Ask the KYEDI secretariat. We can point you to the right public document or team.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact us <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
