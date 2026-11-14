<?php
require_once __DIR__ . '/../includes/page_start.php';
$auth->requirePermission('certificates.view');

$db = Database::getInstance();

$certificate_id = (int)($_GET['id'] ?? 0);

if (!$certificate_id) {
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

// Get certificate info
$sql = "SELECT c.*, 
               CONCAT(m.first_name, ' ', m.last_name) as member_name,
               m.member_number,
               COALESCE(tc.course_name, tp.title) as course_name
        FROM certificates c
        LEFT JOIN members m ON c.member_id = m.id
        LEFT JOIN training_registrations tr ON c.training_registration_id = tr.id
        LEFT JOIN training_sessions ts ON tr.session_id = ts.id
        LEFT JOIN training_courses tc ON ts.course_id = tc.id
        LEFT JOIN training_programs tp ON c.program_id = tp.id
        WHERE c.id = ?";
$stmt = $db->prepare($sql);
$stmt->bind_param("i", $certificate_id);
$stmt->execute();
$certificate = $stmt->get_result()->fetch_assoc();

if (!$certificate) {
    $_SESSION['flash_message'] = 'Certificate not found.';
    $_SESSION['flash_type'] = 'error';
    header('Location: ' . BASE_URL . '/certificates/index.php');
    exit;
}

// Check if file exists, if not generate HTML certificate
if ($certificate['file_path'] && file_exists(BASE_PATH . '/' . $certificate['file_path'])) {
    // Serve existing file
    $file_path = BASE_PATH . '/' . $certificate['file_path'];
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="certificate_' . $certificate['certificate_number'] . '.pdf"');
    header('Content-Length: ' . filesize($file_path));
    readfile($file_path);
    exit;
}

// Generate HTML certificate
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: inline; filename="certificate_' . $certificate['certificate_number'] . '.html"');
?>
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Times New Roman', serif; margin: 0; padding: 0; background: #f5f5f5; }
        .certificate { 
            width: 900px; 
            margin: 40px auto; 
            padding: 60px 80px; 
            background: white; 
            border: 8px solid #1a365d; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            position: relative;
            border-radius: 4px;
        }
        .certificate::before {
            content: '';
            position: absolute;
            top: 12px;
            left: 12px;
            right: 12px;
            bottom: 12px;
            border: 2px solid #1a365d;
            pointer-events: none;
        }
        .header { text-align: center; border-bottom: 2px solid #1a365d; padding-bottom: 20px; margin-bottom: 30px; }
        .org-name { font-size: 28px; font-weight: bold; color: #1a365d; letter-spacing: 2px; }
        .org-sub { font-size: 14px; color: #4a5568; margin-top: 4px; }
        .cert-title { text-align: center; font-size: 36px; font-weight: bold; color: #2d3748; margin: 30px 0 10px 0; letter-spacing: 4px; }
        .cert-subtitle { text-align: center; font-size: 18px; color: #4a5568; margin-bottom: 30px; }
        .member-name { text-align: center; font-size: 42px; font-weight: bold; color: #1a365d; margin: 30px 0; padding: 10px 0; border-top: 3px solid #e2e8f0; border-bottom: 3px solid #e2e8f0; }
        .cert-body { text-align: center; font-size: 18px; color: #4a5568; line-height: 1.8; padding: 20px 40px; }
        .cert-body strong { color: #1a365d; }
        .course-name { font-size: 22px; font-weight: bold; color: #2b6cb0; }
        .cert-footer { display: flex; justify-content: space-between; margin-top: 40px; padding-top: 30px; border-top: 2px solid #e2e8f0; }
        .signature { text-align: center; width: 40%; }
        .signature-line { width: 80%; margin: 8px auto; border-bottom: 2px solid #1a365d; }
        .signature-name { font-weight: bold; color: #1a365d; }
        .cert-number { text-align: center; font-size: 12px; color: #a0aec0; margin-top: 30px; }
        .seal { text-align: center; font-size: 14px; color: #1a365d; }
        .date { text-align: center; font-size: 16px; color: #4a5568; margin: 10px 0; }
        .status-badge { 
            display: inline-block; 
            padding: 4px 16px; 
            border-radius: 4px; 
            font-size: 12px; 
            font-weight: bold;
            background: <?php echo $certificate['status'] === 'issued' ? '#48bb78' : ($certificate['status'] === 'revoked' ? '#fc8181' : '#ecc94b'); ?>;
            color: white;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="header">
            <div class="org-name">KYEDI Management & Enterprise System</div>
            <div class="org-sub">Kisala Youth Enterprise & Development Initiative</div>
        </div>
        
        <div class="cert-title">CERTIFICATE</div>
        <div class="cert-subtitle">of Completion</div>
        
        <div class="cert-body">
            This is to certify that
        </div>
        
        <div class="member-name"><?php echo htmlspecialchars($certificate['member_name'] ?? 'N/A'); ?></div>
        
        <div class="cert-body">
            has successfully completed the training program
        </div>
        
        <div class="cert-body">
            <span class="course-name"><?php echo htmlspecialchars($certificate['course_name'] ?? 'Training Program'); ?></span>
        </div>
        
        <div class="cert-body">
            <br>
            Issued on this day, <strong><?php echo formatDate($certificate['issue_date']); ?></strong>
            <?php if ($certificate['expiry_date']): ?>
            <br><small>Valid until: <?php echo formatDate($certificate['expiry_date']); ?></small>
            <?php endif; ?>
        </div>
        
        <div class="cert-footer">
            <div class="signature">
                <div class="signature-line"></div>
                <div class="signature-name">Issued By</div>
                <div style="font-size: 12px; color: #718096;">Authorized Signatory</div>
            </div>
            <div class="signature">
                <div class="signature-line"></div>
                <div class="signature-name"><?php echo htmlspecialchars($certificate['issued_by_name'] ?? 'System'); ?></div>
                <div style="font-size: 12px; color: #718096;">Issue Date: <?php echo formatDate($certificate['issue_date']); ?></div>
            </div>
        </div>
        
        <div class="cert-number">
            Certificate Number: <?php echo htmlspecialchars($certificate['certificate_number']); ?>
            <br>
            <span class="status-badge"><?php echo strtoupper($certificate['status']); ?></span>
        </div>
    </div>
</body>
</html>
<?php
exit;
?>