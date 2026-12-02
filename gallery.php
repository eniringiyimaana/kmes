<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$img = static function (string $id, string $seed): string {
    return 'https://images.unsplash.com/' . $id . '?auto=format&fit=crop&w=900&q=70';
};
$isReferenceImage = static function (string $url): bool {
    return preg_match('#images\.unsplash\.com|picsum\.photos#i', $url) === 1;
};
$referenceCount = 0;

$items = [
    [
        'id' => 'kiln-firing', 'category' => 'brick', 'label' => 'Brick & Construction',
        'date' => 'October 2025', 'location' => 'Luwuuna Central',
        'title' => 'Kiln Firing & Quality Inspection at Luwuuna Clay Quarry',
        'desc' => 'Youth bricklaying team inspecting newly fired burnt clay bricks prepared for community classroom construction.',
        'detail' => 'The enterprise team supervised a full clamp-kiln firing cycle, then sorted and graded every batch for cracks and uniformity before dispatch to a community classroom site.',
        'impact' => '14,000 bricks delivered',
        'members' => ['Ssemakula Peter', 'Kato Brian'],
        'image' => $img('photo-1541888946425-d81bb19240f5', 'kiln'),
        'fallback' => 'https://picsum.photos/seed/kyedi-kiln/900/600',
    ],
    [
        'id' => 'egg-sorting', 'category' => 'agriculture', 'label' => 'Agriculture & Poultry',
        'date' => 'September 2025', 'location' => 'Buleega',
        'title' => 'Daily Table Egg Sorting & Packaging Routine',
        'desc' => 'Poultry flock supervisor Nabirye Harriet candling and grading eggs from the 250-layer demonstration flock.',
        'detail' => 'Each morning the duty roster candles, grades and packs the previous day\'s lay. Cracked and underweight eggs are separated for home use while Grade A trays go to buyers.',
        'impact' => '210+ table eggs daily',
        'members' => ['Nabirye Harriet', 'Namono Sarah'],
        'image' => $img('photo-1548550023-2bdb3c5beed7', 'eggs'),
        'fallback' => 'https://picsum.photos/seed/kyedi-eggs/900/600',
    ],
    [
        'id' => 'brigade-valley', 'category' => 'labour', 'label' => 'Farm Labour Brigades',
        'date' => 'September 2025', 'location' => 'Luwuuna East',
        'title' => 'Farm Labour Brigade Preparing Valley Farmlands',
        'desc' => 'Fourteen youth brigade workers clearing land and preparing planting furrows under formal client contracts.',
        'detail' => 'A 14-member brigade cleared valley plots, dug planting furrows and logged every shift on the public muster roll, with 70% of the contract value paid directly as wages.',
        'impact' => '42 acres prepared this season',
        'members' => ['Mugisha Emmanuel', 'Brigade Team A'],
        'image' => $img('photo-1500382017468-9049fed747ef', 'valley'),
        'fallback' => 'https://picsum.photos/seed/kyedi-valley/900/600',
    ],
    [
        'id' => 'assembly-2025', 'category' => 'governance', 'label' => 'Governance & Assembly',
        'date' => 'January 2025', 'location' => 'Luwuuna Central',
        'title' => 'Annual General Assembly & Constitution Inauguration',
        'desc' => '38 founding and ordinary youth members meeting to ratify the KYEDI Constitution 2025 and fund custody rules.',
        'detail' => 'Founding and ordinary members debated and adopted the constitution clause by clause, then elected the executive committee and sealed the dual-key safe custody rules.',
        'impact' => 'Constitution unanimously ratified',
        'members' => ['Executive Committee', '38 members'],
        'image' => $img('photo-1540575467063-178a50c2df87', 'assembly'),
        'fallback' => 'https://picsum.photos/seed/kyedi-assembly/900/600',
    ],
    [
        'id' => 'basket-weaving', 'category' => 'crafts', 'label' => 'Handcrafts & Fiber',
        'date' => 'August 2025', 'location' => 'Kasozi',
        'title' => 'Eco-Fiber Basket Weaving Guild in Kasozi Village',
        'desc' => 'Young mothers and artisan members preparing wild palm leaves and banana fibers for durable shopping baskets.',
        'detail' => 'Nine guild artisans split, dry and weave palm and banana fiber into shopping baskets and mats, finishing each piece to a shared quality checklist before market day.',
        'impact' => '145 items completed',
        'members' => ['Nakalema Rose', 'Fiber Guild'],
        'image' => $img('photo-1452860606245-08befc0ff44b', 'baskets'),
        'fallback' => 'https://picsum.photos/seed/kyedi-baskets/900/600',
    ],
    [
        'id' => 'solar-bureau', 'category' => 'digital', 'label' => 'Digital Hub & Skills',
        'date' => 'July 2025', 'location' => 'Kisala Trading Centre',
        'title' => 'Solar-Powered Computer Literacy & Document Bureau',
        'desc' => 'Youth practicing computer typesetting, spreadsheet records, and government portal registrations.',
        'detail' => 'Running on a solar inverter, the bureau offers typing, printing, scanning and guided URA, NIRA and UNEB portal services alongside evening computer classes.',
        'impact' => '310 clients assisted monthly',
        'members' => ['Nalubega Joanita', 'Digital Team'],
        'image' => $img('photo-1517694712202-14aa839e6e14', 'bureau'),
        'fallback' => 'https://picsum.photos/seed/kyedi-bureau/900/600',
    ],
    [
        'id' => 'brick-moulding', 'category' => 'brick', 'label' => 'Brick & Construction',
        'date' => 'June 2025', 'location' => 'Luwuuna Hill',
        'title' => 'Standardized Hand-Moulding of Eco Clay Bricks',
        'desc' => 'Masons pressing conditioned clay into standardized dual-mould steel frames to guarantee uniform building strength.',
        'detail' => 'Apprentice masons condition, wedge and press clay into dual-steel moulds, then sun-dry green bricks on level racks before kiln loading.',
        'impact' => '100% adherence to standard 230x110x75mm dimensions',
        'members' => ['Ssemakula Peter', 'Mason Crew'],
        'image' => 'https://images.unsplash.com/photo-1504307651254-35680f356dfd?auto=format&fit=crop&w=900&q=70',
        'fallback' => 'https://picsum.photos/seed/kyedi-mould/900/600',
    ],
    [
        'id' => 'brooder-care', 'category' => 'agriculture', 'label' => 'Agriculture & Poultry',
        'date' => 'May 2025', 'location' => 'Buleega',
        'title' => 'Brooder Biosecurity Routine & Layer Vaccination',
        'desc' => 'Trainees administering oral vitamin supplements and inspecting drinker hygiene for young layer pullets.',
        'detail' => 'Strict footbaths, drinker disinfection and a dated vaccination calendar keep the replacement flock healthy through brooding.',
        'impact' => '0% disease outbreak recorded',
        'members' => ['Nabirye Harriet', 'Poultry Trainees'],
        'image' => 'https://images.unsplash.com/photo-1548550023-2bdb3c5beed7?auto=format&fit=crop&w=900&q=70',
        'fallback' => 'https://picsum.photos/seed/kyedi-chicks/900/600',
    ],
    [
        'id' => 'ox-ploughing', 'category' => 'labour', 'label' => 'Farm Labour Brigades',
        'date' => 'April 2025', 'location' => 'Luwuuna East',
        'title' => 'Ox-Ploughing & Furrow Preparation for Maize and Beans',
        'desc' => 'Trained youth brigade handling pair of draught oxen to prepare 6 acres for seasonal planting.',
        'detail' => 'Certified handlers yoke draught oxen at dawn, ploughing client plots in measured acre blocks signed off by the farmer.',
        'impact' => '6 acres prepared in 2 days',
        'members' => ['Brigade Team B', 'Kato Brian'],
        'image' => 'https://images.unsplash.com/photo-1625246333195-78d9c38ad449?auto=format&fit=crop&w=900&q=70',
        'fallback' => 'https://picsum.photos/seed/kyedi-oxen/900/600',
    ],
    [
        'id' => 'natural-dye', 'category' => 'crafts', 'label' => 'Handcrafts & Fiber',
        'date' => 'August 2025', 'location' => 'Kasozi',
        'title' => 'Natural Dye Extraction from Local Wild Roots & Bark',
        'desc' => 'Guild members boiling plant extracts to create warm earth tones for hand-woven palm shopping totes.',
        'detail' => 'Artisans harvest, pound and boil wild roots and bark, fixing warm earth tones on palm fiber without imported chemicals.',
        'impact' => '100% chemical-free organic dye formulation',
        'members' => ['Nakalema Rose', 'Fiber Guild'],
        'image' => 'https://images.unsplash.com/photo-1463320726281-696a485928c7?auto=format&fit=crop&w=900&q=70',
        'fallback' => 'https://picsum.photos/seed/kyedi-dye/900/600',
    ],
    [
        'id' => 'bookkeeping-class', 'category' => 'digital', 'label' => 'Digital Hub & Skills',
        'date' => 'August 2025', 'location' => 'Kisala Trading Centre',
        'title' => 'Spreadsheet Bookkeeping Class for Enterprise Team Leads',
        'desc' => 'Youth enterprise captains learning to track daily sales, input costs, and muster rolls on computer spreadsheets.',
        'detail' => 'Evening classes teach cashbook entry, net surplus calculation and member savings verification on shared bureau laptops.',
        'impact' => '12 enterprise captains certified in digital cashbook entry',
        'members' => ['Mugisha Emmanuel', 'Nalubega Joanita'],
        'image' => 'https://images.unsplash.com/photo-1509062522246-3755977927d7?auto=format&fit=crop&w=900&q=70',
        'fallback' => 'https://picsum.photos/seed/kyedi-class/900/600',
    ],
    [
        'id' => 'cash-custody', 'category' => 'governance', 'label' => 'Governance & Assembly',
        'date' => 'September 2025', 'location' => 'Luwuuna Central',
        'title' => 'Quarterly Cash Custody Verification Sitting',
        'desc' => 'Executive Committee cross-checking physical cash receipt books against the Treasurer temporary custody safe.',
        'detail' => 'Both key holders open the safe before witnesses, count cash against receipt books and minute every shilling.',
        'impact' => '100% audit reconciliation',
        'members' => ['Ssenabulya David', 'Executive Committee'],
        'image' => 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&w=900&q=70',
        'fallback' => 'https://picsum.photos/seed/kyedi-audit/900/600',
    ],
];

$items = public_gallery_items($items);
$referenceCount = count(array_filter($items, static fn (array $item): bool => $isReferenceImage((string) ($item['image'] ?? ''))));
$counts = ['all' => count($items)];
foreach ($items as $entry) { $counts[$entry['category']] = ($counts[$entry['category']] ?? 0) + 1; }
$cats = ['all' => 'All Field Media', 'agriculture' => 'Agriculture & Poultry', 'brick' => 'Brick & Construction', 'labour' => 'Farm Labour Brigades', 'crafts' => 'Handcrafts & Fiber', 'digital' => 'Digital Hub & Skills', 'governance' => 'Governance & Assembly'];
render_public_header('Field Gallery', 'Field media and programme records from KYEDI’s work in Luwuuna Parish.', 'gallery', 'gallery.php');
?>
<section class="gal-hero">
<div class="container">
<span class="gal-eyebrow">KYEDI Field Media &amp; Photographic Archive</span>
<h1>Visual Field Records of Youth Enterprise &amp; Progress</h1>
<p>A visual record of the activities KYEDI documents across <strong>Luwuuna Parish, Kisala Sub-County, Kyankwanzi District.</strong> Explore brick kiln firings, poultry units, farm labour brigades, handcraft guilds, the digital bureau and community assemblies.</p>
<?php if ($referenceCount > 0): ?>
<ul class="gal-assure"><li><?php echo $referenceCount; ?> reference image<?php echo $referenceCount === 1 ? '' : 's'; ?> clearly labelled</li><li>Consent review before publication</li><li>Captions checked with field teams</li></ul>
<?php else: ?>
<ul class="gal-assure"><li>Field records from Luwuuna Parish</li><li>Consent review before publication</li><li>Captions checked with field teams</li></ul>
<?php endif; ?>
</div>
</section>
<section class="gal-controls"><div class="container">
<div class="gal-toolbar">
<label class="gal-search"><span class="sr-only">Search field records</span><input type="search" data-gal-search placeholder="Search by activity, member, or village..." autocomplete="off"></label>
<span class="gal-count" data-gal-count role="status"></span>
<div class="gal-view" role="group" aria-label="Change gallery layout">
<button type="button" class="is-active" data-gal-view="grid" aria-pressed="true">Grid</button>
<button type="button" data-gal-view="list" aria-pressed="false">List</button>
</div>
</div>
<div class="gal-pills" role="tablist" aria-label="Filter by programme">
<?php $first = true; ?>
<?php foreach ($cats as $key => $label): ?>
<button type="button" role="tab" class="gal-pill<?php echo $first ? ' is-active' : ''; ?>" data-gal-filter="<?php echo e($key); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>"><?php echo e($label); ?> <span><?php echo (int) ($counts[$key] ?? 0); ?></span></button>
<?php $first = false; ?>
<?php endforeach; ?>
</div>
</div></section>
<section class="gal-grid-sec"><div class="container">
<div class="gal-grid" data-gal-grid>
<?php foreach ($items as $i => $it): ?>
<?php $hay = strtolower($it['title'].' '.$it['desc'].' '.$it['location'].' '.$it['label'].' '.implode(' ', $it['members'])); ?>
<article class="gal-card" data-reveal data-gal-card data-cat="<?php echo e($it['category']); ?>" data-hay="<?php echo e($hay); ?>" data-idx="<?php echo $i; ?>">
<div class="gal-media"><span class="gal-tag"><?php echo e($it['label']); ?></span><?php if ($isReferenceImage((string) ($it['image'] ?? ''))): ?><span class="gal-reference">Reference image</span><?php endif; ?><img src="<?php echo e($it['image']); ?>" alt="<?php echo e($it['title']); ?>" loading="lazy" onerror="this.onerror=null;this.src='<?php echo e($it['fallback']); ?>';"></div>
<div class="gal-body">
<div class="gal-meta"><span><?php echo e($it['date']); ?></span><span>·</span><span><?php echo e($it['location']); ?></span></div>
<h3><?php echo e($it['title']); ?></h3>
<p><?php echo e($it['desc']); ?></p>
<div class="gal-foot"><span class="gal-impact"><?php echo e($it['impact']); ?></span><button type="button" class="gal-inspect" data-gal-open="<?php echo $i; ?>">Inspect Photo →</button></div>
</div>
</article>
<?php endforeach; ?>
</div>
<p class="gal-empty" data-gal-empty hidden>No records match. Try another keyword or category.</p>
</div></section>
<section class="gal-policy"><div class="container"><div class="gal-policy-card" data-reveal>
<div><h2>Safeguarding &amp; Ethical Visual Documentation Policy</h2><p>In line with the Uganda Data Protection and Privacy Act 2019 and KYEDI safeguarding standards, personal images are published only after voluntary consent and review. Records that still use reference imagery are labelled “Reference image” and are not presented as field photographs. Captions are checked with field teams before publication, and concerns can be reported privately through the safeguarding page.</p></div>
<div class="gal-policy-btns"><a class="button button-accent" href="<?php echo e(public_url('membership.php')); ?>">Join Our Field Teams →</a><a class="button team-ghost" href="<?php echo e(public_url('contact.php')); ?>">Visit Luwuuna Compound</a></div>
</div></div></section>
<div class="gal-light" data-gal-light hidden role="dialog" aria-modal="true" aria-label="Photo inspector">
<div class="gal-light-card">
<div class="gal-light-top"><span class="gal-light-cat" data-gal-lcat></span><span class="gal-light-pos" data-gal-lpos></span><span class="gal-light-nav"><button type="button" data-gal-prev aria-label="Previous">‹</button><button type="button" data-gal-next aria-label="Next">›</button><button type="button" data-gal-close aria-label="Close">✕</button></span></div>
<img data-gal-limg src="" alt="">
<div class="gal-light-body"><h3 data-gal-ltitle></h3><div class="gal-meta"><span data-gal-ldate></span><span>·</span><span data-gal-lloc></span></div><p><strong data-gal-ldesc></strong></p><p data-gal-ldetail></p><div class="gal-light-cols"><div><span>Recorded milestone &amp; impact:</span><strong data-gal-limpact></strong></div><div><span>Featured members on duty:</span><span data-gal-lmembers></span></div></div><div class="gal-light-end"><span>KYEDI Field Documentation · Luwuuna Parish</span><button type="button" class="button button-accent button-small" data-gal-close>Close Inspector</button></div></div>
</div>
</div>
<?php $gal = []; foreach ($items as $it) { $gal[] = ['label' => $it['label'], 'date' => $it['date'], 'loc' => $it['location'], 'title' => $it['title'], 'desc' => $it['desc'], 'detail' => $it['detail'], 'impact' => $it['impact'], 'members' => implode(', ', $it['members']), 'image' => $it['image'], 'fallback' => $it['fallback']]; } ?>
<script>window.KYEDI_GALLERY = <?php echo json_encode($gal, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;</script>
<?php render_public_footer(); ?>