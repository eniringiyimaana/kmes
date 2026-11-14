<?php
/**
 * Dashboard Widget Functions
 * Reusable widgets for the dashboard
 */

/**
 * Render a stat card widget
 */
function renderStatCard($icon, $label, $value, $color = 'blue', $subtext = null, $link = null) {
    $colors = [
        'blue' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-600'],
        'green' => ['bg' => 'bg-green-100', 'text' => 'text-green-600'],
        'red' => ['bg' => 'bg-red-100', 'text' => 'text-red-600'],
        'yellow' => ['bg' => 'bg-yellow-100', 'text' => 'text-yellow-600'],
        'purple' => ['bg' => 'bg-purple-100', 'text' => 'text-purple-600'],
        'emerald' => ['bg' => 'bg-emerald-100', 'text' => 'text-emerald-600'],
        'orange' => ['bg' => 'bg-orange-100', 'text' => 'text-orange-600'],
        'indigo' => ['bg' => 'bg-indigo-100', 'text' => 'text-indigo-600'],
        'pink' => ['bg' => 'bg-pink-100', 'text' => 'text-pink-600'],
        'gray' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-600']
    ];
    
    $color_data = $colors[$color] ?? $colors['blue'];
    $card_class = 'stat-card hover:shadow-lg transition';
    $content = '
    <div class="flex items-center justify-between">
        <div>
            <p class="text-gray-500 text-sm">' . htmlspecialchars($label) . '</p>
            <p class="text-2xl font-bold ' . $color_data['text'] . '">' . $value . '</p>
            ' . ($subtext ? '<p class="text-xs text-gray-500">' . htmlspecialchars($subtext) . '</p>' : '') . '
        </div>
        <div class="' . $color_data['bg'] . ' p-3 rounded-full">
            <i class="fa-solid ' . $icon . ' ' . $color_data['text'] . '"></i>
        </div>
    </div>';
    
    if ($link) {
        return '<a href="' . $link . '" class="' . $card_class . '">' . $content . '</a>';
    }
    return '<div class="' . $card_class . '">' . $content . '</div>';
}

/**
 * Render a quick action button
 */
function renderQuickAction($icon, $label, $link, $color = 'blue', $badge = null) {
    $colors = [
        'blue' => 'border-blue-400 hover:border-blue-500',
        'purple' => 'border-purple-400 hover:border-purple-500',
        'green' => 'border-green-400 hover:border-green-500',
        'indigo' => 'border-indigo-400 hover:border-indigo-500',
        'red' => 'border-red-400 hover:border-red-500',
        'yellow' => 'border-yellow-400 hover:border-yellow-500',
        'emerald' => 'border-emerald-400 hover:border-emerald-500'
    ];
    $border_color = $colors[$color] ?? $colors['blue'];
    
    $badge_html = $badge ? '<span class="inline-block bg-red-500 text-white text-xs rounded-full px-2 py-0.5 ml-1">' . $badge . '</span>' : '';
    
    return '
    <a href="' . $link . '" class="bg-white border border-gray-200 rounded-lg p-4 text-center hover:shadow-md transition hover:' . $border_color . '">
        <div class="text-2xl text-' . $color . '-600 mb-1"><i class="fa-solid ' . $icon . '"></i></div>
        <span class="text-sm font-medium">' . htmlspecialchars($label) . '</span>
        ' . $badge_html . '
    </a>';
}

/**
 * Render pending alerts
 */
function renderPendingAlerts($pending_items) {
    if (empty($pending_items)) {
        return '';
    }
    
    $items = [];
    foreach ($pending_items as $item) {
        $items[] = '
        <a href="' . $item['link'] . '" class="text-sm bg-white px-3 py-1 rounded-full border border-yellow-300 hover:bg-yellow-100">
            <span class="font-medium text-yellow-800">' . $item['count'] . '</span> ' . $item['label'] . '
        </a>';
    }
    
    return '
    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <i class="fa-solid fa-clock text-yellow-600 text-xl"></i>
                <span class="font-medium text-yellow-800">Pending Approvals:</span>
            </div>
            <div class="flex flex-wrap gap-2">
                ' . implode('', $items) . '
            </div>
        </div>
    </div>';
}

/**
 * Render recent activity list
 */
function renderRecentActivity($activities) {
    if ($activities->num_rows === 0) {
        return '<p class="text-gray-500 text-center py-8">No recent activity.</p>';
    }
    
    $html = '<div class="space-y-3 max-h-80 overflow-y-auto">';
    while ($activity = $activities->fetch_assoc()) {
        $icon = 'fa-circle';
        $color = 'gray';
        if (strpos($activity['action'], 'created') !== false) {
            $icon = 'fa-plus-circle';
            $color = 'green';
        } elseif (strpos($activity['action'], 'updated') !== false || strpos($activity['action'], 'edited') !== false) {
            $icon = 'fa-pencil';
            $color = 'blue';
        } elseif (strpos($activity['action'], 'deleted') !== false || strpos($activity['action'], 'removed') !== false) {
            $icon = 'fa-trash-can';
            $color = 'red';
        } elseif (strpos($activity['action'], 'approved') !== false) {
            $icon = 'fa-check-circle';
            $color = 'green';
        } elseif (strpos($activity['action'], 'login') !== false) {
            $icon = 'fa-right-to-bracket';
            $color = 'blue';
        } elseif (strpos($activity['action'], 'logout') !== false) {
            $icon = 'fa-right-from-bracket';
            $color = 'gray';
        }
        
        $html .= '
        <div class="flex items-start gap-3 p-2 hover:bg-gray-50 rounded-lg transition">
            <div class="w-8 h-8 rounded-full bg-' . $color . '-100 text-' . $color . '-600 flex items-center justify-center flex-shrink-0">
                <i class="fa-solid ' . $icon . '"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm text-gray-800">
                    ' . htmlspecialchars($activity['user_name'] ?? 'System') . '
                    <span class="text-gray-600">' . htmlspecialchars(str_replace('_', ' ', $activity['action'])) . '</span>
                    <span class="text-gray-500">' . htmlspecialchars($activity['module']) . '</span>
                </p>
                <p class="text-xs text-gray-400">' . timeAgo($activity['created_at']) . '</p>
            </div>
            ' . ($activity['ip_address'] ? '<span class="text-xs text-gray-400 flex-shrink-0">' . htmlspecialchars($activity['ip_address']) . '</span>' : '') . '
        </div>';
    }
    $html .= '</div>';
    
    return $html;
}

/**
 * Render upcoming activities widget (Activities module).
 *
 * @param mysqli_result|object|null $activities  Rows from `activities`
 */
function renderUpcomingActivities($activities) {
    if (!$activities || $activities->num_rows === 0) {
        return '<p class="text-gray-500 text-sm">No upcoming activities.</p>';
    }

    $today = date('Y-m-d');

    $html = '<div class="space-y-2">';
    while ($act = $activities->fetch_assoc()) {
        $start = $act['start_date'] ?? null;
        $days  = 0;
        if ($start) {
            $days = (int)floor((strtotime($start) - strtotime($today)) / 86400);
        }

        // Days-away badge: today/tomorrow stand out, later dates stay neutral.
        if ($days <= 0) {
            $badge = '<span class="text-xs font-medium text-red-600">' . ($days === 0 ? 'Today' : 'Overdue') . '</span>';
        } elseif ($days === 1) {
            $badge = '<span class="text-xs font-medium text-orange-600">Tomorrow</span>';
        } else {
            $badge = '<span class="text-xs text-gray-400">in ' . $days . ' days</span>';
        }

        $html .= '
        <a href="' . BASE_URL . '/activities/view.php?id=' . (int)$act['id'] . '" class="block p-2 hover:bg-gray-50 rounded-lg transition">
            <div class="flex items-start justify-between gap-2">
                <p class="text-sm font-medium text-gray-800 truncate">' . htmlspecialchars($act['title'] ?? '') . '</p>
                ' . $badge . '
            </div>
            <p class="text-xs text-gray-500">
                ' . ucfirst(str_replace('_', ' ', (string)($act['activity_type'] ?? ''))) . '
                &middot; ' . ($start ? date('d M Y', strtotime($start)) : 'TBD') . '
                ' . (!empty($act['location']) ? '&middot; ' . htmlspecialchars($act['location']) : '') . '
            </p>
        </a>';
    }
    $html .= '</div>';

    return $html;
}

/**
 * Render upcoming sessions widget
 */
function renderUpcomingSessions($sessions) {
    if ($sessions->num_rows === 0) {
        return '<p class="text-gray-500 text-sm">No upcoming sessions.</p>';
    }
    
    $html = '<div class="space-y-2">';
    while ($session = $sessions->fetch_assoc()) {
        $html .= '
        <div class="border-b border-gray-100 pb-2 last:border-0">
            <p class="font-medium text-gray-800 text-sm">' . htmlspecialchars($session['course_name']) . '</p>
            <p class="text-xs text-gray-500">' . formatDate($session['start_date']) . ' - ' . formatDate($session['end_date']) . '</p>
            <span class="text-xs ' . ($session['status'] === 'ongoing' ? 'text-yellow-600' : 'text-blue-600') . '">
                ' . ucfirst($session['status']) . '
            </span>
        </div>';
    }
    $html .= '</div>';
    
    return $html;
}

/**
 * Render recent announcements
 */
function renderRecentAnnouncements($announcements) {
    if ($announcements->num_rows === 0) {
        return '<p class="text-gray-500 text-sm">No recent announcements.</p>';
    }
    
    $html = '<div class="space-y-2">';
    while ($ann = $announcements->fetch_assoc()) {
        $priority_color = $ann['priority'] === 'urgent' ? 'text-red-600' : ($ann['priority'] === 'high' ? 'text-orange-600' : 'text-gray-500');
        $html .= '
        <div class="border-b border-gray-100 pb-2 last:border-0">
            <div class="flex items-center gap-2">
                <span class="text-xs ' . $priority_color . '">
                    <i class="fa-solid fa-flag"></i>
                </span>
                <p class="font-medium text-gray-800 text-sm">' . htmlspecialchars($ann['title']) . '</p>
            </div>
            <p class="text-xs text-gray-500">' . htmlspecialchars(truncateText($ann['content'], 80)) . '</p>
        </div>';
    }
    $html .= '</div>';
    
    return $html;
}

/**
 * Render top enterprises table
 */
function renderTopEnterprises($enterprises) {
    if ($enterprises->num_rows === 0) {
        return '<p class="text-gray-500 text-sm">No enterprise data available.</p>';
    }
    
    $html = '<div class="overflow-x-auto"><table class="w-full"><thead class="bg-gray-50"><tr>
        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500">Enterprise</th>
        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500">Revenue</th>
        <th class="px-3 py-2 text-right text-xs font-medium text-gray-500">Profit</th>
    </tr></thead><tbody class="divide-y divide-gray-200">';
    
    while ($ent = $enterprises->fetch_assoc()) {
        $profit_class = $ent['net_profit'] >= 0 ? 'text-green-600' : 'text-red-600';
        $html .= '
        <tr>
            <td class="px-3 py-2 text-sm">
                <a href="' . BASE_URL . '/enterprises/view.php?id=' . $ent['id'] . '" class="text-blue-600 hover:underline">
                    ' . htmlspecialchars($ent['enterprise_name']) . '
                </a>
            </td>
            <td class="px-3 py-2 text-sm text-right text-green-600">UGX ' . number_format($ent['total_revenue'] / 1000, 0) . 'K</td>
            <td class="px-3 py-2 text-sm text-right ' . $profit_class . '">
                UGX ' . number_format($ent['net_profit'] / 1000, 0) . 'K
            </td>
        </tr>';
    }
    $html .= '</tbody></table></div>';
    
    return $html;
}

/**
 * Render recent members list
 */
function renderRecentMembers($members) {
    if ($members->num_rows === 0) {
        return '<p class="text-gray-500 text-sm">No recent members.</p>';
    }
    
    $html = '<div class="space-y-2">';
    while ($member = $members->fetch_assoc()) {
        $avatar = $member['photo'] 
            ? '<img src="' . BASE_URL . '/' . htmlspecialchars($member['photo']) . '" class="w-8 h-8 rounded-full object-cover">'
            : '<div class="w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">' 
                . getInitials($member['first_name'], $member['last_name']) . '</div>';
        
        $html .= '
        <div class="flex items-center justify-between p-2 hover:bg-gray-50 rounded-lg transition">
            <div class="flex items-center gap-3">
                ' . $avatar . '
                <div>
                    <p class="font-medium text-gray-800 text-sm">' . htmlspecialchars($member['first_name'] . ' ' . $member['last_name']) . '</p>
                    <p class="text-xs text-gray-500">#' . htmlspecialchars($member['member_number']) . '</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                ' . getStatusBadge($member['status']) . '
                <a href="' . BASE_URL . '/members/view.php?id=' . $member['id'] . '" class="text-blue-600 hover:text-blue-800 text-sm">
                    <i class="fa-regular fa-eye"></i>
                </a>
            </div>
        </div>';
    }
    $html .= '</div>';
    
    return $html;
}