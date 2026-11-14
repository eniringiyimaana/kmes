<?php
/**
 * Shared month-calendar renderer.
 *
 * Used by meetings/calendar.php and activities/calendar.php so both modules
 * look and behave identically: same grid, same navigation rules, same legend.
 *
 * The page prepares $items_by_date (date => list of events) and this file
 * renders it. Event colours come from the module's type lookup via
 * lookupColorStyle(), which understands both '#3B82F6' and 'blue'.
 */

/**
 * Normalise a year/month pair (handles month 0 and 13).
 *
 * @return array{0:int,1:int} [year, month]
 */
function calendarNormalize($year, $month) {
    $year  = (int)$year;
    $month = (int)$month;
    while ($month < 1)  { $month += 12; $year--; }
    while ($month > 12) { $month -= 12; $year++; }
    return [$year, $month];
}

/**
 * Prev / current / next / today navigation for a calendar.
 *
 * @param string $base_url    e.g. BASE_URL . '/activities/calendar.php'
 * @param int    $year
 * @param int    $month
 * @param array  $extra_query Extra params to preserve, e.g. ['type' => 'event']
 * @return string HTML
 */
function calendarNav($base_url, $year, $month, array $extra_query = []) {
    [$year, $month] = calendarNormalize($year, $month);

    [$py, $pm] = calendarNormalize($year, $month - 1);
    [$ny, $nm] = calendarNormalize($year, $month + 1);

    $link = function ($y, $m) use ($base_url, $extra_query) {
        return htmlspecialchars($base_url . '?' . http_build_query(array_merge($extra_query, ['year' => $y, 'month' => $m])));
    };

    $month_names = ['January', 'February', 'March', 'April', 'May', 'June',
                    'July', 'August', 'September', 'October', 'November', 'December'];

    return '<div class="flex flex-wrap items-center gap-2">'
        . '<a href="' . $link($py, $pm) . '" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg" title="Previous month"><i class="fa-solid fa-chevron-left"></i> Prev</a>'
        . '<span class="bg-gray-100 text-gray-800 px-4 py-2 rounded-lg font-medium">' . $month_names[$month - 1] . ' ' . $year . '</span>'
        . '<a href="' . $link($ny, $nm) . '" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-2 rounded-lg" title="Next month">Next <i class="fa-solid fa-chevron-right"></i></a>'
        . '<a href="' . $link((int)date('Y'), (int)date('n')) . '" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg">Today</a>'
        . '</div>';
}

/**
 * Month keys present in an items_by_date array, e.g. '2026-09'.
 */
function calendarMonthPrefix($year, $month) {
    return sprintf('%04d-%02d-', (int)$year, (int)$month);
}

/**
 * Render a month grid.
 *
 * @param array $opts
 *   year, month        which month to show
 *   items_by_date      ['YYYY-MM-DD' => [event, ...]]
 *   empty_text         shown when the month has no events
 *   add_url/add_label  optional "add new" button
 *   legend             optional ['Label' => '#hex'|'blue', ...]
 *   max_per_day        chips per cell before "+N more" (default 3)
 *
 *   Each event: id, title, url, color (optional), meta (optional, e.g. time),
 *               is_cancelled (optional, renders struck through)
 * @return string HTML
 */
function renderMonthCalendar(array $opts) {
    $year  = (int)($opts['year']  ?? date('Y'));
    $month = (int)($opts['month'] ?? date('n'));
    [$year, $month] = calendarNormalize($year, $month);

    $items_by_date = $opts['items_by_date'] ?? [];
    $max_per_day   = max(1, (int)($opts['max_per_day'] ?? 3));

    $first_of_month = sprintf('%04d-%02d-01', $year, $month);
    $days_in_month  = (int)date('t', strtotime($first_of_month));
    $start_weekday  = (int)date('w', strtotime($first_of_month)); // 0 = Sunday
    $today          = date('Y-m-d');

    // Leading/trailing days so the grid is always complete.
    $days_prev_month = (int)date('t', strtotime($first_of_month . ' -1 month'));

    $prefix = calendarMonthPrefix($year, $month);
    $total_month_items = 0;
    foreach ($items_by_date as $date => $list) {
        if (strpos((string)$date, $prefix) === 0) { $total_month_items += count($list); }
    }

    $html  = '<div class="bg-white rounded-lg border border-gray-200 overflow-hidden">';
    $html .= '<div class="grid grid-cols-7 gap-px bg-gray-200">';

    foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $i => $day_name) {
        $tint = ($i === 0 || $i === 6) ? 'bg-gray-100 text-gray-400' : 'bg-gray-50 text-gray-500';
        $html .= '<div class="' . $tint . ' p-2 text-center text-xs font-medium uppercase">' . $day_name . '</div>';
    }

    // ---- leading days from the previous month
    for ($i = $start_weekday - 1; $i >= 0; $i--) {
        $day_num = $days_prev_month - $i;
        $html .= '<div class="bg-gray-50 p-2 min-h-[96px] opacity-50">'
               . '<div class="font-semibold text-sm text-gray-400">' . $day_num . '</div></div>';
    }

    // ---- the month itself
    for ($day = 1; $day <= $days_in_month; $day++) {
        $date       = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $is_today   = ($date === $today);
        $weekday    = (int)date('w', strtotime($date));
        $is_weekend = ($weekday === 0 || $weekday === 6);
        $day_items  = $items_by_date[$date] ?? [];

        $cell_class = 'bg-white p-2 min-h-[96px]';
        if ($is_today)       { $cell_class = 'bg-blue-50 p-2 min-h-[96px] ring-2 ring-inset ring-blue-300'; }
        elseif ($is_weekend) { $cell_class = 'bg-gray-50 p-2 min-h-[96px]'; }

        $html .= '<div class="' . $cell_class . '">';
        $html .= '<div class="flex items-center justify-between">'
               . '<span class="font-semibold text-sm ' . ($is_today ? 'text-blue-700' : 'text-gray-600') . '">' . $day . '</span>'
               . ($is_today ? '<span class="text-[10px] font-medium text-blue-600 uppercase">Today</span>' : '')
               . '</div>';
        $html .= '<div class="space-y-1 mt-1">';

        foreach (array_slice($day_items, 0, $max_per_day) as $item) {
            $style     = lookupColorStyle($item['color'] ?? '');
            $cancelled = !empty($item['is_cancelled']);
            $full      = trim((!empty($item['meta']) ? $item['meta'] . ' ' : '') . ($item['title'] ?? ''));

            $chip = '';
            if (!empty($item['meta'])) {
                $chip .= '<span class="opacity-70">' . htmlspecialchars($item['meta']) . '</span> ';
            }
            $chip .= htmlspecialchars(truncateText((string)($item['title'] ?? ''), 22));

            $html .= '<a href="' . htmlspecialchars($item['url'] ?? '#') . '"'
                   . ' title="' . htmlspecialchars($full) . '"'
                   . ' class="block text-xs px-1.5 py-0.5 rounded border truncate hover:shadow-sm transition'
                   . ($cancelled ? ' line-through opacity-70' : '') . '"'
                   . ' style="background:' . htmlspecialchars($style['bg']) . ';color:' . htmlspecialchars($style['fg'])
                   . ';border-color:' . htmlspecialchars($style['border']) . '">' . $chip . '</a>';
        }

        $extra = count($day_items) - min(count($day_items), $max_per_day);
        if ($extra > 0) {
            $html .= '<span class="block text-[11px] text-gray-400 pl-1">+' . $extra . ' more</span>';
        }

        $html .= '</div></div>';
    }

    // ---- trailing days from the next month
    $trailing = (7 - (($start_weekday + $days_in_month) % 7)) % 7;
    for ($day = 1; $day <= $trailing; $day++) {
        $html .= '<div class="bg-gray-50 p-2 min-h-[96px] opacity-50">'
               . '<div class="font-semibold text-sm text-gray-400">' . $day . '</div></div>';
    }

    $html .= '</div></div>';
    $html .= calendarFooter($opts, $total_month_items);

    return $html;
}

/**
 * Empty notice + type legend + optional "add new" button.
 */
function calendarFooter(array $opts, $total_month_items) {
    $out = '';

    if ($total_month_items === 0) {
        $out .= '<p class="text-gray-500 text-sm mt-3"><i class="fa-regular fa-calendar"></i> '
              . htmlspecialchars($opts['empty_text'] ?? 'Nothing scheduled this month.') . '</p>';
    }

    $legend = $opts['legend'] ?? [];
    if ($legend) {
        $out .= '<div class="mt-4 flex flex-wrap items-center gap-3"><span class="text-sm text-gray-600">Types:</span>';
        foreach ($legend as $label => $color) {
            $style = lookupColorStyle($color);
            $out .= '<span class="text-sm flex items-center gap-1">'
                  . '<span class="inline-block w-3 h-3 rounded border" style="background:' . htmlspecialchars($style['bg'])
                  . ';border-color:' . htmlspecialchars($style['border']) . '"></span> '
                  . htmlspecialchars($label) . '</span>';
        }
        $out .= '</div>';
    }

    if (!empty($opts['add_url'])) {
        $out .= '<div class="mt-4"><a href="' . htmlspecialchars($opts['add_url'])
              . '" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">'
              . '<i class="fa-solid fa-plus-circle"></i> ' . htmlspecialchars($opts['add_label'] ?? 'Add New')
              . '</a></div>';
    }

    return $out;
}

/**
 * Turn dated rows into the $items_by_date structure the renderer expects.
 *
 * @param array  $rows          rows with an id, title and date column
 * @param string $date_column   which column holds the date
 * @param array  $weekdays      optional per-column array to also place the event
 *                              on every day of a multi-day span, e.g.
 *                              ['end_date' => 'end_date']
 * @param callable|null $mapper fn($row) => extra keys (url, meta, color, is_cancelled)
 * @return array
 */
function calendarGroupByDate(array $rows, $date_column, array $weekdays = [], $mapper = null) {
    $out = [];
    foreach ($rows as $row) {
        $raw = $row[$date_column] ?? null;
        if (empty($raw)) { continue; }
        $start = strtotime((string)$raw);
        if ($start === false) { continue; }

        $item = $mapper ? (array)$mapper($row) : [];
        $item['id']    = $row['id'] ?? null;
        $item['title'] = $row['title'] ?? '';

        // Multi-day spans (activities have start_date + end_date) appear on
        // every day they cover, capped so a runaway end date cannot loop.
        $end = $start;
        foreach ($weekdays as $end_column) {
            if (!empty($row[$end_column])) {
                $candidate = strtotime((string)$row[$end_column]);
                if ($candidate !== false && $candidate > $end) { $end = $candidate; }
            }
        }
        $span = (int)floor(($end - $start) / 86400);
        if ($span > 60) { $span = 0; } // ignore absurd spans

        for ($i = 0; $i <= $span; $i++) {
            $key = date('Y-m-d', $start + ($i * 86400));
            $out[$key][] = $item;
        }
    }
    return $out;
}