<?php
// Full request path (e.g. /kmes/activities/view.php). Module links below test
// this - basename() alone cannot tell /activities/index.php apart from
// /members/index.php, so every module highlight silently failed before.
$current_page = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? ''));
$current_file = basename($_SERVER['PHP_SELF']);

// Get unread notification count safely
$unread_count = 0;
if (isset($user) && isset($user['id'])) {
    $unread_count = getCount('notifications', "user_id = ? AND is_read = 0", [$user['id']]);
}

// Get user initials for avatar
$first_name = $user['first_name'] ?? 'U';
$last_name = $user['last_name'] ?? '';
$initials = getInitials($first_name, $last_name);
$full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$full_name = $full_name ?: $user['username'] ?? 'User';

// Check if user has admin permissions
$has_admin_access = isset($auth) && ($auth->hasPermission('settings.manage') || $auth->hasPermission('audit_logs.view') || $auth->hasPermission('admin.view'));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <style>
        /* ===== SIDEBAR STYLES ===== */
        :root {
            --sidebar-width: 260px;
            --sidebar-collapsed: 0px;
            --primary-dark: #072e5e;
            --primary-medium: #0b3d7b;
            --primary-light: #0e4b96;
            --text-light: #94a3b8;
            --text-white: #ffffff;
            --text-muted: #64748b;
            --bg-main: #f1f5f9;
            --shadow-lg: 0 10px 40px rgba(0, 0, 0, 0.2);
        }

        /* Sidebar Container */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary-dark);
            color: var(--text-white);
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000;
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-lg);
            display: flex;
            flex-direction: column;
        }

        /* Sidebar hidden state (mobile) */
        .sidebar.hidden {
            transform: translateX(-100%);
        }

        /* Sidebar visible state (mobile) */
        .sidebar.visible {
            transform: translateX(0);
        }

        /* Sidebar overlay */
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
            display: none;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .sidebar-overlay.active {
            display: block;
            opacity: 1;
        }

        /* Sidebar Header */
        .sidebar-header {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .sidebar-header .logo {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--text-white);
        }

        .sidebar-header .logo span {
            color: #f59e0b;
        }

        .sidebar-header .subtitle {
            font-size: 0.65rem;
            color: var(--text-light);
            display: block;
            margin-top: 2px;
        }

        .sidebar-close {
            background: none;
            border: none;
            color: var(--text-light);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            display: none;
        }

        .sidebar-close:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-white);
        }

        /* User Profile in Sidebar */
        .sidebar-user {
            padding: 16px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
            cursor: pointer;
            transition: background 0.2s ease;
            text-decoration: none;
        }

        .sidebar-user:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .sidebar-user .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 1rem;
            color: white;
            flex-shrink: 0;
        }

        .sidebar-user .user-info {
            flex: 1;
            min-width: 0;
        }

        .sidebar-user .user-info .name {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-white);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-user .user-info .role {
            font-size: 0.7rem;
            color: var(--text-light);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-user .profile-arrow {
            color: var(--text-light);
            font-size: 0.8rem;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }

        .sidebar-user:hover .profile-arrow {
            transform: translateX(3px);
        }

        /* Navigation */
        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 8px 0 20px 0;
        }

        .sidebar-nav::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-nav::-webkit-scrollbar-thumb {
            background: var(--primary-light);
            border-radius: 4px;
        }

        .sidebar-section {
            padding: 12px 20px 6px 20px;
            color: var(--text-muted);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 600;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            padding: 10px 20px;
            color: var(--text-light);
            text-decoration: none;
            border-radius: 8px;
            margin: 2px 10px;
            transition: all 0.2s ease;
            position: relative;
            gap: 12px;
            font-size: 0.875rem;
        }

        .sidebar-link:hover {
            background: rgba(255, 255, 255, 0.08);
            color: var(--text-white);
        }

        .sidebar-link.active {
            background: rgba(59, 130, 246, 0.2);
            color: #60a5fa;
        }

        .sidebar-link i {
            width: 22px;
            text-align: center;
            font-size: 1.1rem;
            flex-shrink: 0;
            color: inherit;
        }

        .sidebar-link .link-text {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-link .badge {
            background: #ef4444;
            color: white;
            font-size: 0.65rem;
            padding: 1px 8px;
            border-radius: 12px;
            flex-shrink: 0;
            font-weight: 600;
        }

        /* Logout link */
        .sidebar-link.logout {
            margin-top: 4px;
            border-top: 1px solid rgba(255, 255, 255, 0.06);
            padding-top: 14px;
            color: #f87171;
        }

        .sidebar-link.logout:hover {
            background: rgba(239, 68, 68, 0.15);
            color: #fca5a5;
        }

        /* Profile link in nav */
        .sidebar-link.profile-link {
            color: #60a5fa;
        }

        .sidebar-link.profile-link:hover {
            background: rgba(59, 130, 246, 0.15);
            color: #93bbfc;
        }

        .sidebar-link.profile-link i {
            color: #60a5fa;
        }

        /* ===== MOBILE TOGGLE BUTTON ===== */
        .mobile-toggle-btn {
            display: none;
            position: fixed;
            top: 12px;
            left: 12px;
            z-index: 1001;
            background: var(--primary-dark);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 1.2rem;
            cursor: pointer;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
            transition: all 0.2s;
        }

        .mobile-toggle-btn:hover {
            background: var(--primary-medium);
            transform: scale(1.05);
        }

        .mobile-toggle-btn:active {
            transform: scale(0.95);
        }

        /* ===== RESPONSIVE BREAKPOINTS ===== */

        /* Tablets and smaller screens */
        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.visible {
                transform: translateX(0);
            }

            .sidebar-close {
                display: block;
            }

            .mobile-toggle-btn {
                display: block;
            }

            .main-content {
                margin-left: 0 !important;
                padding-top: 70px !important;
            }
        }

        /* Large screens - sidebar always visible */
        @media (min-width: 1025px) {
            .sidebar {
                transform: translateX(0) !important;
            }

            .sidebar-overlay {
                display: none !important;
            }

            .sidebar-close {
                display: none;
            }

            .mobile-toggle-btn {
                display: none;
            }

            .main-content {
                margin-left: var(--sidebar-width) !important;
                padding-top: 20px !important;
            }
        }

        /* Small phones */
        @media (max-width: 480px) {
            .sidebar {
                width: 280px;
            }

            .sidebar-header .logo {
                font-size: 1.1rem;
            }

            .sidebar-link {
                padding: 8px 16px;
                font-size: 0.8rem;
                margin: 1px 8px;
            }

            .sidebar-link i {
                width: 20px;
                font-size: 1rem;
            }

            .sidebar-user .user-info .name {
                font-size: 0.8rem;
            }

            .mobile-toggle-btn {
                padding: 8px 10px;
                font-size: 1rem;
                top: 10px;
                left: 10px;
            }

            .main-content {
                padding: 10px;
                padding-top: 65px !important;
            }
        }
    </style>
</head>

<body>

    <!-- Mobile Toggle Button -->
    <button class="mobile-toggle-btn" id="sidebarToggle" aria-label="Toggle Sidebar">
        <i class="fa-solid fa-bars"></i>
    </button>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar hidden" id="sidebar">
        <!-- Header -->
        <div class="sidebar-header">
            <div style="display:flex;align-items:center;gap:10px;">
                <img src="<?php echo PUBLIC_URL; ?>/assets/logo-clean.png" alt="KYEDI logo" style="width:auto;height:46px;max-width:90px;object-fit:contain;background:#fff;border-radius:10px;padding:3px 6px;flex:0 0 auto;">
                <div>
                <div class="logo">KYEDI<span>.</span></div>
                <span class="subtitle">Management & Enterprise System</span>
                </div>
            </div>
            <button class="sidebar-close" id="sidebarClose" aria-label="Close Sidebar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- User Profile - Clickable to go to profile page -->
        <a href="<?php echo BASE_URL; ?>/profile.php" class="sidebar-user">
            <div class="avatar"><?php echo $initials; ?></div>
            <div class="user-info">
                <div class="name"><?php echo htmlspecialchars($full_name); ?></div>
                <div class="role">
                    <?php
                    if (isset($auth)) {
                        $roles = $auth->getUserRoles();
                        $role_names = array_column($roles, 'role_name');
                        $display_roles = array_slice($role_names, 0, 2);
                        echo implode(', ', array_map('ucfirst', $display_roles));
                        if (count($role_names) > 2) {
                            echo ' +' . (count($role_names) - 2);
                        }
                    }
                    ?>
                </div>
            </div>
            <div class="profile-arrow">
                <i class="fa-solid fa-chevron-right"></i>
            </div>
        </a>

        <!-- Navigation -->
        <nav class="sidebar-nav">
            <!-- Dashboard -->
            <a href="<?php echo BASE_URL; ?>/dashboard.php"
                class="sidebar-link <?php echo $current_file === 'dashboard.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-gauge-high"></i>
                <span class="link-text">Dashboard</span>
            </a>

            <!-- Profile Link -->
            <a href="<?php echo BASE_URL; ?>/profile.php"
                class="sidebar-link profile-link <?php echo $current_file === 'profile.php' ? 'active' : ''; ?>">
                <i class="fa-solid fa-user-gear"></i>
                <span class="link-text">My Profile</span>
            </a>

            <!-- ============================================================ -->
            <!-- ORGANIZATION -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Organization</div>
            <?php if (isset($auth) && $auth->hasPermission('members.view')): ?>
                <a href="<?php echo BASE_URL; ?>/members/index.php"
                    class="sidebar-link <?php echo strpos($current_page, 'members') !== false ? 'active' : ''; ?>">
                    <i class="fa-solid fa-users"></i>
                    <span class="link-text">Members</span>
                </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/leadership/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'leadership') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-star"></i>
                <span class="link-text">Leadership</span>
            </a>
            
            <!-- NEW UNIFIED MODULE: Meetings (merged meetings + resolutions) -->
            <a href="<?php echo BASE_URL; ?>/meetings/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'meetings') !== false && strpos($current_page, 'calendar') === false ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-days"></i>
                <span class="link-text">Meetings</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/meetings/calendar.php"
                class="sidebar-link <?php echo strpos($current_page, 'meetings/calendar') !== false ? 'active' : ''; ?>">
                <i class="fa-regular fa-calendar-check"></i>
                <span class="link-text">Meeting Calendar</span>
            </a>
            
            <!-- NEW UNIFIED MODULE: Activities (merged events + field visits) -->
            <?php if (isset($auth) && $auth->hasPermission('activities.view')): ?>
            <a href="<?php echo BASE_URL; ?>/activities/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'activities') !== false && strpos($current_page, 'calendar') === false ? 'active' : ''; ?>">
                <i class="fa-solid fa-person-running"></i>
                <span class="link-text">Activities</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/activities/calendar.php"
                class="sidebar-link <?php echo strpos($current_page, 'activities/calendar') !== false ? 'active' : ''; ?>">
                <i class="fa-regular fa-calendar-check"></i>
                <span class="link-text">Activity Calendar</span>
            </a>
            <?php endif; ?>
            
            <a href="<?php echo BASE_URL; ?>/documents/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'documents') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-lines"></i>
                <span class="link-text">Documents</span>
            </a>

            <!-- ============================================================ -->
            <!-- PEOPLE -->
            <!-- ============================================================ -->
            <div class="sidebar-section">People</div>
            
            <!-- NEW UNIFIED MODULE: Contacts -->
            <a href="<?php echo BASE_URL; ?>/contacts/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'contacts') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-address-book"></i>
                <span class="link-text">Contacts</span>
            </a>
            
            <!-- Capacity Building (merged training, apprenticeships, skills) -->
            <a href="<?php echo BASE_URL; ?>/capacity-building/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'capacity-building') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-graduation-cap"></i>
                <span class="link-text">Capacity Building</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/certificates/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'certificates') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-certificate"></i>
                <span class="link-text">Certificates</span>
            </a>
            

            <!-- ============================================================ -->
            <!-- WORK -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Work</div>
            <a href="<?php echo BASE_URL; ?>/jobs/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'jobs/index') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-briefcase"></i>
                <span class="link-text">Jobs</span>
            </a>
            <?php if (isset($auth) && $auth->hasPermission('settings.manage')): ?>
                <a href="<?php echo BASE_URL; ?>/jobs/service_types.php"
                    class="sidebar-link <?php echo strpos($current_page, 'service_types') !== false ? 'active' : ''; ?>">
                    <i class="fa-solid fa-tags"></i>
                    <span class="link-text">Service Types</span>
                </a>
            <?php endif; ?>
            <a href="<?php echo BASE_URL; ?>/teams/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'teams/index') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-people-group"></i>
                <span class="link-text">Teams</span>
            </a>
            <?php if (isset($auth) && $auth->hasPermission('settings.manage')): ?>
                <a href="<?php echo BASE_URL; ?>/teams/team_types.php"
                    class="sidebar-link <?php echo strpos($current_page, 'team_types') !== false ? 'active' : ''; ?>">
                    <i class="fa-solid fa-tags"></i>
                    <span class="link-text">Team Types</span>
                </a>
            <?php endif; ?>

            <!-- ============================================================ -->
            <!-- ENTERPRISE -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Enterprise</div>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'enterprises/index') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-building"></i>
                <span class="link-text">All Enterprises</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/add.php"
                class="sidebar-link <?php echo $current_file === 'add.php' && strpos($current_page, 'enterprises') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-plus-circle"></i>
                <span class="link-text">Create Enterprise</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/reports.php"
                class="sidebar-link <?php echo strpos($current_page, 'reports') !== false && strpos($current_page, 'enterprises') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-pie"></i>
                <span class="link-text">Enterprise Reports</span>
            </a>

            <!-- Enterprise Activity Types -->
            <div class="sidebar-section" style="padding-left: 20px; font-size: 0.6rem; color: #4b5563;">Activities</div>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php?type=agriculture" class="sidebar-link"
                style="padding-left: 40px;">
                <i class="fa-solid fa-tractor"></i>
                <span class="link-text">Agriculture</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php?type=poultry" class="sidebar-link"
                style="padding-left: 40px;">
                <i class="fa-solid fa-egg"></i>
                <span class="link-text">Poultry</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php?type=handcrafts" class="sidebar-link"
                style="padding-left: 40px;">
                <i class="fa-solid fa-scissors"></i>
                <span class="link-text">Handcrafts</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php?type=digital" class="sidebar-link"
                style="padding-left: 40px;">
                <i class="fa-solid fa-laptop"></i>
                <span class="link-text">Digital Services</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php?type=construction" class="sidebar-link"
                style="padding-left: 40px;">
                <i class="fa-solid fa-hard-hat"></i>
                <span class="link-text">Brick & Construction</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/enterprises/index.php?type=other" class="sidebar-link"
                style="padding-left: 40px;">
                <i class="fa-solid fa-boxes-stacked"></i>
                <span class="link-text">Other Enterprises</span>
            </a>

            <!-- ============================================================ -->
            <!-- PROJECTS -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Projects</div>
            <a href="<?php echo BASE_URL; ?>/projects/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'projects/index') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-folder-open"></i>
                <span class="link-text">Organization Projects</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/projects/budgets.php"
                class="sidebar-link <?php echo strpos($current_page, 'budgets') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-credit-card"></i>
                <span class="link-text">Project Budgets</span>
            </a>

            <!-- ============================================================ -->
            <!-- FINANCE -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Finance</div>
            <a href="<?php echo BASE_URL; ?>/finance/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'finance/index') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-dollar-sign"></i>
                <span class="link-text">Income & Expenses</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/finance/budgets.php"
                class="sidebar-link <?php echo strpos($current_page, 'budgets') !== false && strpos($current_page, 'finance') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-credit-card"></i>
                <span class="link-text">Budgets</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/finance/budget_items.php"
                class="sidebar-link <?php echo strpos($current_page, 'budget_items') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-list"></i>
                <span class="link-text">Budget Items</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/savings/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'savings') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-wallet"></i>
                <span class="link-text">Savings</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/loans/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'loans') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-hand-holding-dollar"></i>
                <span class="link-text">Loans</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/finance/payments.php"
                class="sidebar-link <?php echo strpos($current_page, 'payments') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-paper-plane"></i>
                <span class="link-text">Payments</span>
            </a>

            <!-- ============================================================ -->
            <!-- OPERATIONS -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Operations</div>
            <a href="<?php echo BASE_URL; ?>/procurement/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'procurement') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-cart-shopping"></i>
                <span class="link-text">Procurement</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/suppliers/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'suppliers') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-truck"></i>
                <span class="link-text">Suppliers</span>
            </a>
            
            <!-- NEW UNIFIED MODULE: Assets (merged assets + inventory) -->
            <a href="<?php echo BASE_URL; ?>/assets/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'assets') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-hard-drive"></i>
                <span class="link-text">Assets</span>
            </a>
            <?php if (isset($auth) && $auth->hasPermission('settings.manage')): ?>
                <a href="<?php echo BASE_URL; ?>/assets/categories.php"
                    class="sidebar-link <?php echo strpos($current_page, 'categories') !== false && strpos($current_page, 'assets') !== false ? 'active' : ''; ?>">
                    <i class="fa-solid fa-layer-group"></i>
                    <span class="link-text">Asset Categories</span>
                </a>
            <?php endif; ?>

            <!-- ============================================================ -->
            <!-- COMMUNICATION -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Communication</div>
            <a href="<?php echo BASE_URL; ?>/announcements/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'announcements') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-bullhorn"></i>
                <span class="link-text">Announcements</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/messages/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'messages') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-message"></i>
                <span class="link-text">Messages</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/notifications/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'notifications') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-bell"></i>
                <span class="link-text">Notifications</span>
                <?php if ($unread_count > 0): ?>
                    <span class="badge"><?php echo $unread_count > 99 ? '99+' : $unread_count; ?></span>
                <?php endif; ?>
            </a>

            <!-- ============================================================ -->
            <!-- REPORTS -->
            <!-- ============================================================ -->
            <div class="sidebar-section">Reports</div>
            <a href="<?php echo BASE_URL; ?>/reports/index.php"
                class="sidebar-link <?php echo strpos($current_page, 'reports') !== false ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-pie"></i>
                <span class="link-text">Reports</span>
            </a>

            <!-- ============================================================ -->
            <!-- ADMINISTRATION -->
            <!-- ============================================================ -->
            <?php if ($has_admin_access): ?>
                <div class="sidebar-section">Administration</div>
                <a href="<?php echo BASE_URL; ?>/admin/index.php"
                    class="sidebar-link <?php echo strpos($_SERVER['PHP_SELF'], '/admin/index.php') !== false ? 'active' : ''; ?>">
                    <i class="fa-solid fa-user-shield"></i>
                    <span class="link-text">Admin</span>
                </a>
                <?php if ($auth->hasPermission('settings.manage')): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/types.php"
                        class="sidebar-link <?php echo strpos($current_page, 'admin/types') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-tags"></i>
                        <span class="link-text">Types &amp; Lookups</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/users.php"
                        class="sidebar-link <?php echo strpos($current_page, 'users') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-user-gear"></i>
                        <span class="link-text">Users</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/roles.php"
                        class="sidebar-link <?php echo strpos($current_page, 'roles') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-shield-halved"></i>
                        <span class="link-text">Roles & Permissions</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/website.php"
                        class="sidebar-link <?php echo strpos($current_page, 'admin/website') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-globe"></i>
                        <span class="link-text">Public Website</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/admin/settings.php"
                        class="sidebar-link <?php echo strpos($current_page, 'settings') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-gear"></i>
                        <span class="link-text">Settings</span>
                    </a>
                    <!-- Enterprise Categories -->
                    <a href="<?php echo BASE_URL; ?>/enterprises/categories.php"
                        class="sidebar-link <?php echo strpos($current_page, 'enterprises/categories') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-layer-group"></i>
                        <span class="link-text">Enterprise Categories</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/enterprises/enterprise_types.php"
                        class="sidebar-link <?php echo strpos($current_page, 'enterprise_types') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-building"></i>
                        <span class="link-text">Enterprise Types</span>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/enterprises/types.php"
                        class="sidebar-link <?php echo strpos($current_page, 'enterprises/types') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-tags"></i>
                        <span class="link-text">Project Types</span>
                    </a>
                <?php endif; ?>
                <?php if ($auth->hasPermission('audit_logs.view')): ?>
                    <a href="<?php echo BASE_URL; ?>/admin/audit.php"
                        class="sidebar-link <?php echo strpos($current_page, 'audit') !== false ? 'active' : ''; ?>">
                        <i class="fa-solid fa-clipboard"></i>
                        <span class="link-text">Audit Logs</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- ============================================================ -->
            <!-- LOGOUT -->
            <!-- ============================================================ -->
            <a href="<?php echo BASE_URL; ?>/logout.php" class="sidebar-link logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="link-text">Logout</span>
            </a>
        </nav>
    </aside>

    <!-- JavaScript for Sidebar Toggle -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const toggleBtn = document.getElementById('sidebarToggle');
            const closeBtn = document.getElementById('sidebarClose');

            function openSidebar() {
                if (sidebar) {
                    sidebar.classList.remove('hidden');
                    sidebar.classList.add('visible');
                }
                if (overlay) {
                    overlay.classList.add('active');
                }
                document.body.style.overflow = 'hidden';
            }

            function closeSidebar() {
                if (sidebar) {
                    sidebar.classList.remove('visible');
                    sidebar.classList.add('hidden');
                }
                if (overlay) {
                    overlay.classList.remove('active');
                }
                document.body.style.overflow = '';
            }

            function toggleSidebar() {
                if (sidebar && sidebar.classList.contains('visible')) {
                    closeSidebar();
                } else {
                    openSidebar();
                }
            }

            // Event Listeners
            if (toggleBtn) {
                toggleBtn.addEventListener('click', toggleSidebar);
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', closeSidebar);
            }

            if (overlay) {
                overlay.addEventListener('click', closeSidebar);
            }

            // Close sidebar on Escape key
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && sidebar && sidebar.classList.contains('visible')) {
                    closeSidebar();
                }
            });

            // Handle window resize
            let lastWidth = window.innerWidth;
            window.addEventListener('resize', function () {
                const currentWidth = window.innerWidth;
                if (currentWidth >= 1025 && lastWidth < 1025) {
                    closeSidebar();
                }
                lastWidth = currentWidth;
            });

            // Close sidebar when clicking a link (mobile)
            document.querySelectorAll('.sidebar-link').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (window.innerWidth < 1025 && !this.classList.contains('logout')) {
                        setTimeout(closeSidebar, 200);
                    }
                });
            });

            // Store sidebar state in sessionStorage
            const sidebarState = sessionStorage.getItem('sidebarState');
            if (sidebarState === 'open' && window.innerWidth < 1025) {
                setTimeout(openSidebar, 100);
            }

            const originalToggle = toggleSidebar;
            toggleSidebar = function () {
                originalToggle();
                const isOpen = sidebar && sidebar.classList.contains('visible');
                sessionStorage.setItem('sidebarState', isOpen ? 'open' : 'closed');
            };

            if (toggleBtn) {
                toggleBtn.removeEventListener('click', toggleSidebar);
                toggleBtn.addEventListener('click', toggleSidebar);
            }
        });
    </script>
</body>
</html>