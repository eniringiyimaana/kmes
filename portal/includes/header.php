<?php
// Get unread notification count safely
$unread_count = 0;
if (isset($user) && isset($user['id'])) {
    $unread_count = getCount('notifications', "user_id = ? AND is_read = 0", [$user['id']]);
}

// Get user info
$first_name = $user['first_name'] ?? 'U';
$last_name = $user['last_name'] ?? '';
$full_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$full_name = $full_name ?: $user['username'] ?? 'User';
?>
<header class="bg-white border-b border-gray-200 px-4 sm:px-6 py-2 sm:py-3 rounded-xl mb-4 sm:mb-6 shadow-sm">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 sm:gap-4">
            <div>
                <h1 class="text-base sm:text-xl font-bold text-gray-800"><?php echo APP_NAME; ?></h1>
                <p class="text-xs text-gray-500 hidden sm:block"><?php echo date('l, F j, Y'); ?></p>
            </div>
        </div>
        
        <div class="flex items-center gap-2 sm:gap-4">
            <!-- Notifications -->
            <a href="<?php echo BASE_URL; ?>/notifications/index.php" class="relative text-gray-600 hover:text-gray-800 p-1 sm:p-2">
                <i class="fa-regular fa-bell text-lg sm:text-xl"></i>
                <?php if ($unread_count > 0): ?>
                <span class="absolute -top-0.5 -right-0.5 bg-red-500 text-white text-[10px] rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1">
                    <?php echo $unread_count > 9 ? '9+' : $unread_count; ?>
                </span>
                <?php endif; ?>
            </a>
            
            <!-- User Profile -->
            <div class="flex items-center gap-2 sm:gap-3">
                <div class="w-7 h-7 sm:w-9 sm:h-9 rounded-full bg-blue-600 text-white flex items-center justify-center font-medium text-xs sm:text-sm flex-shrink-0">
                    <?php echo getInitials($first_name, $last_name); ?>
                </div>
                <div class="hidden sm:block">
                    <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($full_name); ?></p>
                    <p class="text-xs text-gray-500">
                        <?php
                        if (isset($auth)) {
                            $roles = $auth->getUserRoles();
                            $role_names = array_column($roles, 'role_name');
                            echo implode(', ', array_slice($role_names, 0, 2));
                            if (count($role_names) > 2) echo ' +' . (count($role_names) - 2);
                        }
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</header>