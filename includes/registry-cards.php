<?php
// Registry cards + extract + inspection banner. Part 3 of 3.
// Same expected variables as registry-body.php.
?>
        <?php if (empty($regDocs)): ?>
        <div class="registry-empty">
            <p style="font-size:1.05rem;font-weight:700;color:#0f172a;margin-bottom:6px;">No certified records match.</p>
            <p style="margin:0;">Try another keyword or category — or inspect physical counterfoils at the Secretariat.</p>
        </div>
        <?php else: ?>
        <div class="registry-grid">
            <?php foreach ($regDocs as $doc): ?>
            <?php $docColor = $regMeta[$doc['category']]['color'] ?? '#0b3d7b'; ?>
            <?php $docTint = $regMeta[$doc['category']]['tint'] ?? '#e8eef7'; ?>
            <article class="registry-card" style="border-top-color:<?php echo e($docColor); ?>;">
                <div class="registry-card-top">
                    <span class="registry-cat" style="background:<?php echo e($docTint); ?>;color:<?php echo e($docColor); ?>;"><?php echo e(strtoupper($regCategories[$doc['category']] ?? $doc['category'])); ?></span>
                    <span class="registry-file"><?php echo e($doc['file_format']); ?><?php echo $doc['file_size_label'] !== '' ? ' · ' . e($doc['file_size_label']) : ''; ?></span>
                </div>
                <div class="registry-code"><?php echo e($doc['registry_code']); ?></div>
                <h3><?php echo e($doc['title']); ?></h3>
                <p><?php echo e($doc['summary']); ?></p>
                <?php if (!empty($doc['provisions_list'])): ?>
                <div class="registry-prov">
                    <p>CORE PROVISIONS:</p>
                    <ul>
                        <?php foreach (array_slice($doc['provisions_list'], 0, 2) as $prov): ?>
                        <li><svg viewBox="0 0 24 24" fill="none" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span><?php echo e(strlen($prov) > 62 ? substr($prov, 0, 60) . '...' : $prov); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                <div class="registry-meta">
                    <span><?php echo e($doc['publish_label'] !== '' ? $doc['publish_label'] : 'KYEDI Registry'); ?></span>
                    <span><?php echo e($doc['page_label'] !== '' ? $doc['page_label'] : ($doc['page_count'] > 0 ? $doc['page_count'] . ' Pages' : '')); ?></span>
                </div>
                <div class="registry-actions">
                    <a class="registry-btn registry-extract-btn" href="<?php echo e(public_url('program-dashboard.php') . '?extract=' . urlencode($doc['registry_code']) . ($regCategory !== 'all' ? '&cat=' . $regCategory : '') . ($regSearch !== '' ? '&q=' . urlencode($regSearch) : '')); ?>#registry-extract">Read Extract</a>
                    <?php if ($doc['file_url'] !== ''): ?>
                    <a class="registry-btn registry-download" href="<?php echo e($doc['file_url']); ?>" <?php echo str_starts_with($doc['file_url'], 'http') ? 'target="_blank" rel="noopener"' : 'download'; ?>>Download</a>
                    <?php else: ?>
                    <span class="registry-btn registry-download disabled">Download</span>
                    <?php endif; ?>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($regExtract): ?>
        <?php $exColor = $regMeta[$regExtract['category']]['color'] ?? '#e67a0c'; ?>
        <div class="registry-inspect" id="registry-extract" style="border-top-color:<?php echo e($exColor); ?>;">
            <h2>Certified extract — <?php echo e($regExtract['title']); ?></h2>
            <p style="font-size:.85rem;color:#9db4d4;margin:0 0 14px;"><?php echo e($regExtract['registry_code']); ?> · <?php echo e(strtoupper($regCategories[$regExtract['category']] ?? '')); ?> · signed by <?php echo e($regExtract['signatory'] !== '' ? $regExtract['signatory'] : 'KYEDI'); ?></p>
            <pre><?php echo e($regExtract['extract_text']); ?></pre>
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal style="background:#072e5e;border:0;border-top:6px solid #e67a0c;color:#fff;">
        <div><h2 style="color:#fff;">Physical Registry Inspection in Luwuuna Parish</h2><p style="color:#d6e2f2;">Interested stakeholders, local council authorities, and development partners can inspect physical counterfoils, signed meeting minutes, and receipt books at the KYEDI Secretariat Office during public hours (Monday–Friday, 9:00 AM – 4:00 PM EAT).</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Request Official Copy <span aria-hidden="true">↗</span></a>
    </div>
</section>
