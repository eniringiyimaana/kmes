<?php
/**
 * Shared page template for module pages.
 * Reduces duplication by providing a renderPage() function
 * that wraps content with the standard layout (sidebar, header, footer).
 */

function renderPage($title, $desc, $content_html, $permission = null) {
    global $auth, $db, $user;
    
    // Check permission if required
    if ($permission && isset($auth)) {
        $auth->requirePermission($permission);
    }
    
    // Ensure $user is defined
    if (!isset($user)) {
        $user = isset($auth) ? $auth->getCurrentUser() : null;
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title><?php echo htmlspecialchars($title); ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* ===== RESET & BASE ===== */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; background: #f1f5f9; color: #1e293b; overflow-x: hidden; }

        /* ===== MAIN CONTENT ===== */
        .main-content { margin-left: 260px; padding: 20px; min-height: 100vh; background: #f1f5f9; transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1); padding-top: 20px; }

        /* ===== STAT CARDS ===== */
        .stat-card { background: #ffffff; border-radius: 12px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; transition: all 0.2s ease; }
        .stat-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); transform: translateY(-1px); }

        /* ===== SIDEBAR ICON FIX ===== */
        .sidebar-link i { width: 22px; text-align: center; font-size: 1.1rem; flex-shrink: 0; color: inherit; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) { .main-content { margin-left: 0 !important; padding: 16px; padding-top: 76px !important; } .stat-card { padding: 12px; } }
        @media (max-width: 640px) { .main-content { padding: 10px; padding-top: 68px !important; } .stat-card { padding: 10px; } .stat-card .text-2xl { font-size: 1.3rem !important; } }
        @media (max-width: 480px) { .main-content { padding: 8px; padding-top: 62px !important; } }

        /* ===== TABLE RESPONSIVE ===== */
        .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        table { width: 100%; min-width: 600px; border-collapse: collapse; }
        th { background: #f8fafc; padding: 10px 14px; text-align: left; font-size: 0.7rem; font-weight: 600; color: #64748b; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; white-space: nowrap; }
        td { padding: 10px 14px; border-bottom: 1px solid #e2e8f0; font-size: 0.875rem; }
        tr:hover { background: #f8fafc; }
        @media (max-width: 640px) { th, td { padding: 6px 10px; font-size: 0.75rem; } }

        /* ===== FORM RESPONSIVE ===== */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; gap: 10px; } }
        .form-control { width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; transition: all 0.2s; font-size: 0.95rem; background: white; }
        .form-control:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); }
        @media (max-width: 640px) { .form-control { font-size: 16px; padding: 10px 12px; } }

        /* ===== GRID RESPONSIVE ===== */
        .grid-responsive { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
        @media (max-width: 480px) { .grid-responsive { grid-template-columns: 1fr 1fr; gap: 10px; } }
    </style>
</head>
<body>
<?php 
if (file_exists(__DIR__ . '/sidebar.php')) {
    include __DIR__ . '/sidebar.php'; 
}
?>
<div class="main-content" id="mainContent">
<?php 
if (file_exists(__DIR__ . '/header.php')) {
    include __DIR__ . '/header.php'; 
}
?>
<?php echo $content_html; ?>
<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    include __DIR__ . '/footer.php'; 
}
?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Fix for mobile viewport height issues
    const setVH = () => {
        const vh = window.innerHeight * 0.01;
        document.documentElement.style.setProperty('--vh', vh + 'px');
    };
    setVH();
    window.addEventListener('resize', setVH);
});

// Mobile sidebar toggle
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggleBtn = document.getElementById('sidebarToggle');
    const closeBtn = document.getElementById('sidebarClose');

    function openSidebar() {
        if (sidebar) {
            sidebar.classList.remove('hidden');
            sidebar.classList.add('visible');
        }
        if (overlay) overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) {
            sidebar.classList.remove('visible');
            sidebar.classList.add('hidden');
        }
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (toggleBtn) toggleBtn.addEventListener('click', function(e) {
        e.preventDefault();
        if (sidebar && sidebar.classList.contains('visible')) {
            closeSidebar();
        } else {
            openSidebar();
        }
    });

    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (overlay) overlay.addEventListener('click', closeSidebar);

    // Close sidebar on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('visible')) {
            closeSidebar();
        }
    });
});
</script>
</body>
</html>
<?php 
}

// ============================================================
// renderListPage function
// ============================================================

function renderListPage($db, $table, $title, $desc, $permission = null, $searchCols = []) {
    global $auth, $user;
    
    if ($permission && isset($auth)) {
        $auth->requirePermission($permission);
    } elseif (isset($auth)) {
        $auth->requireLogin();
    }
    
    if (!isset($user)) {
        $user = isset($auth) ? $auth->getCurrentUser() : null;
    }
    
    $search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    
    $where = '';
    $params = [];
    $types = '';
    
    if ($search && !empty($searchCols)) {
        $conds = [];
        foreach ($searchCols as $col) {
            $conds[] = "$col LIKE ?";
            $params[] = "%$search%";
            $types .= 's';
        }
        $where = 'WHERE ' . implode(' OR ', $conds);
    }
    
    $cols = [];
    try {
        $cs = $db->query("DESCRIBE $table");
        while ($r = $cs->fetch_assoc()) {
            $cols[] = $r['Field'];
        }
    } catch (Exception $e) {
        error_log("Error describing table $table: " . $e->getMessage());
        $cols = ['id'];
    }
    $show = array_slice($cols, 0, 6);
    
    try {
        $cs2 = $db->prepare("SELECT COUNT(*) as t FROM $table $where");
        if ($params) {
            $cs2->bind_param($types, ...$params);
        }
        $cs2->execute();
        $total = $cs2->get_result()->fetch_assoc()['t'] ?? 0;
    } catch (Exception $e) {
        error_log("Error counting table $table: " . $e->getMessage());
        $total = 0;
    }
    $totalPages = ceil($total / $limit);
    
    try {
        $allParams = $params;
        $allParams[] = $limit;
        $allParams[] = $offset;
        $allTypes = $types . 'ii';
        
        $stmt = $db->prepare("SELECT * FROM $table $where ORDER BY id DESC LIMIT ? OFFSET ?");
        if (count($allParams) > 2) {
            $stmt->bind_param($allTypes, ...$allParams);
        } else {
            $stmt->bind_param('ii', $limit, $offset);
        }
        $stmt->execute();
        $rows = $stmt->get_result();
    } catch (Exception $e) {
        error_log("Error fetching from table $table: " . $e->getMessage());
        $rows = null;
    }
    
    ob_start(); ?>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($title); ?></h1>
        <p class="text-gray-500 text-sm"><?php echo htmlspecialchars($desc); ?></p>
    </div>
    <div class="stat-card mb-4">
        <form method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                   class="flex-1 min-w-[150px] px-3 py-2 border border-gray-300 rounded-lg" 
                   placeholder="Search...">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg whitespace-nowrap">
                <i class="fa-solid fa-search"></i> Search
            </button>
        </form>
    </div>
    <div class="stat-card">
        <div class="table-wrapper">
            <table>
                <thead><tr>
                    <?php foreach ($show as $col): ?>
                    <th><?php echo ucfirst(str_replace('_', ' ', $col)); ?></th>
                    <?php endforeach; ?>
                    <th class="text-right">Actions</th>
                </tr></thead>
                <tbody>
                    <?php if (!$rows || $rows->num_rows === 0): ?>
                    <tr><td colspan="<?php echo count($show) + 1; ?>" class="px-4 py-8 text-center text-gray-500">
                        <i class="fa-solid fa-inbox text-3xl block mb-2 text-gray-300"></i>
                        No records found
                    </td></tr>
                    <?php else: ?>
                    <?php while ($row = $rows->fetch_assoc()): ?>
                    <tr>
                        <?php foreach ($show as $col): ?>
                        <td><?php echo htmlspecialchars($row[$col] ?? '-'); ?></td>
                        <?php endforeach; ?>
                        <td class="text-right">
                            <a href="view.php?id=<?php echo $row['id']; ?>" class="text-blue-600 hover:text-blue-800">
                                <i class="fa-regular fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="flex flex-wrap items-center justify-between gap-2 mt-4">
        <p class="text-sm text-gray-500">Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $total); ?> of <?php echo $total; ?></p>
        <div class="flex gap-1 flex-wrap">
            <?php for ($i = 1; $i <= min($totalPages, 10); $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>" 
               class="px-3 py-1 rounded <?php echo $i === $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php
    $content = ob_get_clean();
    renderPage($title, $desc, $content);
}
?>