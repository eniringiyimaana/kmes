<?php
// Registry hero + search + tabs + cards + extract. Part 2 of 2.
// Expects: $regSearch, $regCategory, $regCategories, $regDocs, $regCount,
// $regTotal, $regExtract. Included by public/program-dashboard.php.
?>
<section class="section registry-section" id="registry" aria-labelledby="registry-title">
    <div class="registry-hero">
        <div class="container">
            <span class="registry-eyebrow">Public Accountability & Governance Registry</span>
            <h2 id="registry-title">Transparency, Legal Charters &amp; Farmer Resources</h2>
            <p class="lead">Access the legal Constitution of KYEDI, audited member savings statements, binding General Assembly resolutions, and technical manuals for youth farmers in <strong>Luwuuna Parish, Kyankwanzi District</strong>.</p>
            <div class="registry-path" aria-label="How to use this registry">
                <span class="step">1 · Find a record</span><span class="arrow">→</span>
                <span class="step">2 · Read the certified extract</span><span class="arrow">→</span>
                <span class="step">3 · Download or inspect at the Secretariat</span>
            </div>
            <div class="registry-badges">
                <span><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>100% Certified Public Extracts</span>
                <span><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>Kyankwanzi Local Government Aligned</span>
                <span><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>Uganda Data Protection Act 2019 Compliant</span>
            </div>
        </div>
    </div>
    <div class="container">
        <form class="registry-tools" method="get" action="<?php echo e(public_url('program-dashboard.php')); ?>#registry">
            <label class="registry-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="search" name="q" maxlength="120" placeholder="Search by title, reference code, or signatory..." value="<?php echo e($regSearch); ?>">
            </label>
            <input type="hidden" name="cat" value="<?php echo e($regCategory); ?>">
            <span class="registry-count">Showing <?php echo $regCount; ?> of <?php echo $regTotal; ?> certified records</span>
        </form>
<?php $regMeta = function_exists('public_registry_category_meta') ? public_registry_category_meta() : []; ?>
        <nav class="registry-tabs" aria-label="Registry categories">
            <a href="<?php echo e(public_url('program-dashboard.php') . ($regSearch !== '' ? '?q=' . urlencode($regSearch) : '')); ?>#registry" class="<?php echo $regCategory === 'all' ? 'active' : ''; ?>"<?php echo $regCategory === 'all' ? ' style="border-left-color:#0b3d7b;"' : ''; ?>>All Documents</a>
            <?php foreach ($regCategories as $catKey => $catLabel): ?>
            <?php $catColor = $regMeta[$catKey]['color'] ?? '#0b3d7b'; ?>
            <a href="<?php echo e(public_url('program-dashboard.php') . '?cat=' . $catKey . ($regSearch !== '' ? '&q=' . urlencode($regSearch) : '')); ?>#registry" class="<?php echo $regCategory === $catKey ? 'active' : ''; ?>" style="border-left-color:<?php echo e($catColor); ?>;"><?php echo e($catLabel); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($regCategory === 'all' && $regSearch === '' && !empty($regMeta)): ?>
        <div class="registry-meaning" aria-label="What each registry shelf holds">
            <?php foreach ($regMeta as $metaKey => $meta): ?>
            <div class="m" style="border-left-color:<?php echo e($meta['color']); ?>;"><strong><?php echo e($meta['label']); ?></strong><?php echo e($meta['blurb']); ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
