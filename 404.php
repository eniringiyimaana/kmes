<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
http_response_code(404);

render_public_header('Page not found', 'The page you requested could not be found on the KYEDI public website.', '404', '404.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>404</span></div>
        <span class="eyebrow">Error 404</span>
        <h1>That page is not here.</h1>
        <p>The address may have changed, or the page may not have been published. Try the search below or choose one of the useful links.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <form class="search-form" role="search" action="<?php echo e(public_url('search.php')); ?>" method="get">
            <label class="sr-only" for="not-found-search">Search KYEDI</label>
            <input id="not-found-search" name="q" type="search" placeholder="What were you looking for?" required>
            <button class="button" type="submit">Search <span aria-hidden="true">→</span></button>
        </form>

        <div class="module-grid" style="margin-top:60px">
            <article class="module-card" data-reveal><span>Start</span><h3><a href="<?php echo e(public_url()); ?>">Home page</a></h3><p>Return to the main KYEDI introduction and latest updates.</p></article>
            <article class="module-card" data-reveal><span>Explore</span><h3><a href="<?php echo e(public_url('work.php')); ?>">Our work</a></h3><p>See the programmes and enterprise activity taking place in Luwuuna Parish.</p></article>
            <article class="module-card" data-reveal><span>Help</span><h3><a href="<?php echo e(public_url('faq.php')); ?>">Frequently asked questions</a></h3><p>Find quick answers about membership, work, marketplace and accountability.</p></article>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Still stuck?</h2><p>Tell the secretariat which link brought you here and we will help you find the right page.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Contact us <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
