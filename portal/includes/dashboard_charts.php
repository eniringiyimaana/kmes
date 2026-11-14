<?php
/**
 * Dashboard Chart Functions
 * Generates data for charts
 */

/**
 * Get monthly financial data for charts
 */
function getMonthlyFinanceData($db, $year = null) {
    $year = $year ?: date('Y');
    $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    $sql = "SELECT MONTH(transaction_date) as month,
                   SUM(CASE WHEN transaction_type = 'income' AND status = 'completed' THEN amount ELSE 0 END) as income,
                   SUM(CASE WHEN transaction_type = 'expense' AND status = 'completed' THEN amount ELSE 0 END) as expense
            FROM financial_transactions
            WHERE YEAR(transaction_date) = ?
            GROUP BY MONTH(transaction_date)
            ORDER BY MONTH(transaction_date) ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $income = array_fill(0, 12, 0);
    $expenses = array_fill(0, 12, 0);
    
    while ($row = $result->fetch_assoc()) {
        $month_idx = $row['month'] - 1;
        $income[$month_idx] = (float)$row['income'];
        $expenses[$month_idx] = (float)$row['expense'];
    }
    
    return [
        'labels' => $month_names,
        'income' => $income,
        'expenses' => $expenses
    ];
}

/**
 * Get member growth data for charts
 */
function getMemberGrowthData($db, $year = null) {
    $year = $year ?: date('Y');
    $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    $sql = "SELECT MONTH(date_joined) as month, COUNT(*) as count
            FROM members
            WHERE YEAR(date_joined) = ?
            GROUP BY MONTH(date_joined)
            ORDER BY MONTH(date_joined) ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = array_fill(0, 12, 0);
    
    while ($row = $result->fetch_assoc()) {
        $month_idx = $row['month'] - 1;
        $data[$month_idx] = (int)$row['count'];
    }
    
    return [
        'labels' => $month_names,
        'data' => $data
    ];
}

/**
 * Get savings growth data for charts
 */
function getSavingsGrowthData($db, $year = null) {
    $year = $year ?: date('Y');
    $month_names = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    $sql = "SELECT MONTH(transaction_date) as month,
                   SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as deposits,
                   SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals
            FROM savings_transactions
            WHERE YEAR(transaction_date) = ?
            GROUP BY MONTH(transaction_date)
            ORDER BY MONTH(transaction_date) ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->bind_param("i", $year);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $deposits = array_fill(0, 12, 0);
    $withdrawals = array_fill(0, 12, 0);
    
    while ($row = $result->fetch_assoc()) {
        $month_idx = $row['month'] - 1;
        $deposits[$month_idx] = (float)$row['deposits'];
        $withdrawals[$month_idx] = (float)$row['withdrawals'];
    }
    
    return [
        'labels' => $month_names,
        'deposits' => $deposits,
        'withdrawals' => $withdrawals
    ];
}

/**
 * Get enterprise type distribution for pie chart
 */
function getEnterpriseTypeDistribution($db) {
    $sql = "SELECT enterprise_type, COUNT(*) as count
            FROM enterprises
            WHERE status != 'closed'
            GROUP BY enterprise_type
            ORDER BY count DESC";
    
    $result = $db->query($sql);
    
    $colors = [
        'agriculture' => '#10b981',
        'poultry' => '#f59e0b',
        'handcrafts' => '#8b5cf6',
        'digital' => '#3b82f6',
        'construction' => '#f97316',
        'other' => '#6b7280'
    ];
    
    $labels = [];
    $data = [];
    $backgroundColors = [];
    
    while ($row = $result->fetch_assoc()) {
        $type = $row['enterprise_type'] ?: 'other';
        $labels[] = ucfirst(str_replace('_', ' ', $type));
        $data[] = (int)$row['count'];
        $backgroundColors[] = $colors[$type] ?? '#6b7280';
    }
    
    return [
        'labels' => $labels,
        'data' => $data,
        'backgroundColors' => $backgroundColors
    ];
}

/**
 * Get training completion data for charts
 */
function getTrainingCompletionData($db) {
    // Unified capacity building programs, plus any legacy course records.
    $sql = "SELECT course_name, SUM(registered) as registered, SUM(completed) as completed FROM (
                SELECT tp.title as course_name,
                       (SELECT COUNT(*) FROM program_participants pp WHERE pp.program_id = tp.id) as registered,
                       (SELECT COUNT(*) FROM program_participants pp WHERE pp.program_id = tp.id AND pp.status = 'completed') as completed
                FROM training_programs tp
                UNION ALL
                SELECT tc.course_name,
                       COUNT(tr.id) as registered,
                       SUM(CASE WHEN tr.attendance_status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM training_courses tc
                LEFT JOIN training_sessions ts ON tc.id = ts.course_id
                LEFT JOIN training_registrations tr ON ts.id = tr.session_id
                WHERE tc.is_active = 1
                GROUP BY tc.id
            ) combined
            GROUP BY course_name
            ORDER BY completed DESC
            LIMIT 10";
    
    $result = $db->query($sql);
    
    $labels = [];
    $registered = [];
    $completed = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = htmlspecialchars($row['course_name']);
        $registered[] = (int)$row['registered'];
        $completed[] = (int)$row['completed'];
    }
    
    return [
        'labels' => $labels,
        'registered' => $registered,
        'completed' => $completed
    ];
}

/**
 * Get loan portfolio data for charts
 */
function getLoanPortfolioData($db) {
    $sql = "SELECT lp.product_name,
                   COUNT(l.id) as count,
                   SUM(l.amount_disbursed) as total_disbursed,
                   SUM(l.outstanding_balance) as outstanding
            FROM loans l
            JOIN loan_applications la ON l.application_id = la.id
            JOIN loan_products lp ON la.loan_product_id = lp.id
            WHERE l.status IN ('active', 'completed')
            GROUP BY lp.id
            ORDER BY total_disbursed DESC
            LIMIT 10";
    
    $result = $db->query($sql);
    
    $labels = [];
    $disbursed = [];
    $outstanding = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = htmlspecialchars($row['product_name']);
        $disbursed[] = (float)$row['total_disbursed'];
        $outstanding[] = (float)$row['outstanding'];
    }
    
    return [
        'labels' => $labels,
        'disbursed' => $disbursed,
        'outstanding' => $outstanding
    ];
}

/**
 * Get job status distribution for pie chart
 */
function getJobStatusDistribution($db) {
    $sql = "SELECT status, COUNT(*) as count
            FROM jobs
            GROUP BY status
            ORDER BY count DESC";
    
    $result = $db->query($sql);
    
    $colors = [
        'requested' => '#9ca3af',
        'quoted' => '#60a5fa',
        'approved' => '#818cf8',
        'assigned' => '#a78bfa',
        'in_progress' => '#fbbf24',
        'completed' => '#34d399',
        'cancelled' => '#f87171'
    ];
    
    $labels = [];
    $data = [];
    $backgroundColors = [];
    
    while ($row = $result->fetch_assoc()) {
        $labels[] = ucfirst(str_replace('_', ' ', $row['status']));
        $data[] = (int)$row['count'];
        $backgroundColors[] = $colors[$row['status']] ?? '#6b7280';
    }
    
    return [
        'labels' => $labels,
        'data' => $data,
        'backgroundColors' => $backgroundColors
    ];
}

/**
 * Generate chart.js script for a bar chart
 */
function generateBarChart($id, $data, $options = []) {
    $default_options = [
        'responsive' => true,
        'plugins' => [
            'legend' => ['position' => 'bottom']
        ],
        'scales' => [
            'y' => ['beginAtZero' => true]
        ]
    ];
    
    $options_json = json_encode(array_merge_recursive($default_options, $options));
    
    return '
    <canvas id="' . $id . '" height="200"></canvas>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        var ctx = document.getElementById("' . $id . '");
        if (ctx) {
            new Chart(ctx, {
                type: "bar",
                data: ' . json_encode($data) . ',
                options: ' . $options_json . '
            });
        }
    });
    </script>';
}

/**
 * Generate chart.js script for a pie chart
 */
function generatePieChart($id, $data, $options = []) {
    $default_options = [
        'responsive' => true,
        'plugins' => [
            'legend' => ['position' => 'bottom']
        ]
    ];
    
    $options_json = json_encode(array_merge_recursive($default_options, $options));
    
    return '
    <canvas id="' . $id . '" height="200"></canvas>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        var ctx = document.getElementById("' . $id . '");
        if (ctx) {
            new Chart(ctx, {
                type: "pie",
                data: ' . json_encode($data) . ',
                options: ' . $options_json . '
            });
        }
    });
    </script>';
}

/**
 * Generate chart.js script for a line chart
 */
function generateLineChart($id, $data, $options = []) {
    $default_options = [
        'responsive' => true,
        'plugins' => [
            'legend' => ['position' => 'bottom']
        ],
        'scales' => [
            'y' => ['beginAtZero' => true]
        ],
        'elements' => [
            'line' => ['tension' => 0.4]
        ]
    ];
    
    $options_json = json_encode(array_merge_recursive($default_options, $options));
    
    return '
    <canvas id="' . $id . '" height="200"></canvas>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        var ctx = document.getElementById("' . $id . '");
        if (ctx) {
            new Chart(ctx, {
                type: "line",
                data: ' . json_encode($data) . ',
                options: ' . $options_json . '
            });
        }
    });
    </script>';
}