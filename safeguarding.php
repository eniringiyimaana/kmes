<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/layout.php';
render_public_header('Safeguarding & Feedback', 'How KYEDI protects participants, and how to raise a safeguarding concern, complaint or whistleblowing report.', 'safeguarding', 'safeguarding.php');
?>

<section class="page-hero">
    <div class="container content-narrow">
        <div class="breadcrumbs"><a href="<?php echo e(public_url()); ?>">Home</a><span aria-hidden="true">/</span><span>Safeguarding & Feedback</span></div>
        <span class="eyebrow">Safeguarding & Feedback</span>
        <h1>Everyone deserves to be safe.</h1>
        <p>KYEDI has zero tolerance for exploitation, abuse or harm. The Safeguarding & Welfare Officer (Executive Committee) is responsible for protecting participants and responding to concerns.</p>
    </div>
</section>

<section class="content-section">
    <div class="container content-narrow prose">
        <h2>Our safeguarding commitment</h2>
        <p>All KYEDI activities, enterprise shifts, training sessions and community engagements must be safe, respectful and inclusive — especially for young people, young mothers and vulnerable participants. Protective gear is provided on construction and farm sites, and wage payouts are documented in public muster rolls.</p>

        <h2>Raise a concern</h2>
        <p>If you have a safeguarding concern, a complaint about our work, or a confidential whistleblowing report (fraud, misuse of funds, misconduct), contact us:</p>
        <ul>
            <li>Through the <a href="<?php echo e(public_url('contact.php')); ?>">contact form</a> — use the subject "Safeguarding", "Complaint" or "Confidential report".</li>
            <li>In person at the Luwuuna Parish Field Secretariat.</li>
        </ul>
        <p>Reports are handled confidentially by authorised officers only. Retaliation against anyone who reports in good faith is not tolerated. You may request that your identity be protected.</p>

        <h2>What happens next</h2>
        <p>Concerns are recorded, reviewed by the responsible officer and escalated under the KYEDI Safeguarding Policy, Complaints and Grievance Policy, and Risk Management and Fraud Prevention Policy. Urgent safeguarding matters are prioritised.</p>

        <h2>Data protection</h2>
        <p>Information you share when raising a concern is used only to review and respond, in line with our <a href="<?php echo e(public_url('privacy.php')); ?>">privacy notice</a> and the Uganda Data Protection and Privacy Act 2019.</p>

        <p><a class="button" href="<?php echo e(public_url('contact.php')); ?>">Contact us</a></p>
    </div>
</section>
<?php render_public_footer(); ?>
