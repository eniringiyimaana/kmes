<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';

$faqs = [
    ['Getting involved', 'Who can join KYEDI?', '<p>KYEDI welcomes young people aged 18–35 in Luwuuna Parish, Kisala Sub-County and the wider Kyankwanzi area. Membership, volunteer and supporter pathways are described on the <a href="' . e(public_url('membership.php')) . '">membership page</a>.</p>'],
    ['Getting involved', 'Does it cost anything to join?', '<p>The published youth enterprise membership terms state a one-time admission fee of UGX 5,000 and a monthly savings target of at least UGX 5,000. Savings are member-owned and are not mixed with enterprise income. Always confirm current terms with the secretariat before paying.</p>'],
    ['Getting involved', 'Can I volunteer or mentor without becoming a member?', '<p>Yes. The Volunteer &amp; Mentor pathway is for professionals such as agronomists, veterinary officers, accountants and ICT coaches. Current openings are listed under <a href="' . e(public_url('opportunities.php')) . '">opportunities</a>.</p>'],
    ['Work and enterprise', 'What kinds of work does KYEDI organise?', '<p>Programmes include poultry and eggs, brick works, farm labour brigades, a digital bureau, handcrafts, savings discipline and practical skills training. See <a href="' . e(public_url('work.php')) . '">our work</a> for the full list.</p>'],
    ['Work and enterprise', 'How are youth workers paid?', '<p>Under Executive Resolution EX-RES-2026-012, youth workers on farm labour and brick contracts receive 70% direct wage pay. Payouts are documented in muster rolls and checked by team captains.</p>'],
    ['Marketplace', 'How do I place an order?', '<p>Choose a product on the <a href="' . e(public_url('marketplace.php')) . '">marketplace</a>, enter your contact and delivery details, then submit. A reference number is displayed; keep it to track the order on the same page.</p>'],
    ['Marketplace', 'Can I pay online?', '<p>Not yet. KYEDI does not publish unverified payment details. The marketplace is currently a booking desk; the secretariat confirms payment and delivery arrangements after an order is received.</p>'],
    ['Accountability', 'Where can I find reports and public documents?', '<p>Approved public documents are listed in the <a href="' . e(public_url('program-dashboard.php')) . '">program dashboard registry</a> and on the <a href="' . e(public_url('reports.php')) . '">reports page</a>. Physical counterfoils can be inspected at the secretariat by appointment.</p>'],
    ['Accountability', 'How are the impact numbers calculated?', '<p>Headline figures come from KYEDI’s own active records. Detailed indicators are published only after approval in the program dashboard. The numbers change as the work grows.</p>'],
    ['Accountability', 'How do I raise a concern or complaint?', '<p>Use the <a href="' . e(public_url('safeguarding.php')) . '">safeguarding and feedback page</a> to understand the process, or send a confidential message through <a href="' . e(public_url('contact.php')) . '">contact us</a>. Please do not include National ID or NIN details.</p>'],
    ['Website', 'Do you store my information?', '<p>Contact messages, applications, newsletter sign-ups and marketplace orders are stored so the team can respond. The site uses one essential session cookie and no advertising trackers. Read the <a href="' . e(public_url('privacy.php')) . '">privacy notice</a> and <a href="' . e(public_url('cookie-policy.php')) . '">cookie policy</a>.</p>'],
    ['Website', 'Is this website available in other languages?', '<p>The site is currently published in English. Local-language materials are being prepared with field teams; contact the secretariat if you need interpretation support.</p>'],
];

render_public_header('Frequently asked questions', 'Answers about KYEDI membership, work, marketplace, accountability and the public website.', 'faq', 'faq.php');
?>
<section class="page-hero">
    <div class="container">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>FAQ</span></div>
        <span class="eyebrow">Help centre</span>
        <h1>Questions, answered plainly.</h1>
        <p>Quick answers about joining KYEDI, our enterprise work, the marketplace and public accountability.</p>
    </div>
</section>

<section class="content-section">
    <div class="container">
        <div class="module-intro centered" data-reveal>
            <span class="eyebrow">Public FAQ</span>
            <h2>Choose a question.</h2>
            <p>Every answer links to the relevant public page where you can find more detail.</p>
        </div>
        <div class="faq-list">
            <?php foreach ($faqs as $faq): ?>
                <details class="faq-item" data-reveal>
                    <summary><?php echo e($faq[1]); ?></summary>
                    <div class="faq-answer"><span class="search-result-meta"><?php echo e($faq[0]); ?></span><?php echo $faq[2]; ?></div>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section cta-section">
    <div class="container cta-card" data-reveal>
        <div><h2>Still need an answer?</h2><p>Send a short message to the secretariat. We will point you to the right person or document.</p></div>
        <a class="button button-accent" href="<?php echo e(public_url('contact.php')); ?>">Ask a question <span aria-hidden="true">↗</span></a>
    </div>
</section>
<?php render_public_footer(); ?>
