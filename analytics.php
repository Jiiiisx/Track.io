<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Get current month and year
$current_month = date('m');
$current_year = date('Y');
$last_month = date('m', strtotime('-1 month'));
$last_month_year = date('Y', strtotime('-1 month'));

// Function to format currency
function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Query average monthly income (last 6 months)
$stmt = $pdo->prepare("
    SELECT AVG(monthly_income) as avg_income
    FROM (
        SELECT SUM(amount) as monthly_income
        FROM transactions
        WHERE user_id = ? AND type = 'income' AND date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY YEAR(date), MONTH(date)
    ) as monthly_totals
");
$stmt->execute([$user_id]);
$avg_income = $stmt->fetch(PDO::FETCH_ASSOC)['avg_income'] ?: 0;

// Query average monthly expenses
$stmt = $pdo->prepare("
    SELECT AVG(monthly_expense) as avg_expense
    FROM (
        SELECT SUM(amount) as monthly_expense
        FROM transactions
        WHERE user_id = ? AND type = 'expense' AND date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY YEAR(date), MONTH(date)
    ) as monthly_totals
");
$stmt->execute([$user_id]);
$avg_expense = $stmt->fetch(PDO::FETCH_ASSOC)['avg_expense'] ?: 0;

// Query income and expenses for last 6 months for chart
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(date, '%Y-%m') as month,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions
    WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC
");
$stmt->execute([$user_id]);
$last_6_months_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query expense by category for current month for pie chart
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) as total
    FROM transactions
    WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?
    GROUP BY category
");
$stmt->execute([$user_id, $current_month, $current_year]);
$expense_by_category = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Savings rate
$savings_rate = $avg_income > 0 ? (($avg_income - $avg_expense) / $avg_income) * 100 : 0;

// Monthly transaction count
$stmt = $pdo->prepare("
    SELECT COUNT(*) as transaction_count
    FROM transactions
    WHERE user_id = ? AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $current_month, $current_year]);
$transaction_count = $stmt->fetch(PDO::FETCH_ASSOC)['transaction_count'];

// Category expenses this month
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) as total, COUNT(*) as transaction_count
    FROM transactions
    WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?
    GROUP BY category
    ORDER BY total DESC
");
$stmt->execute([$user_id, $current_month, $current_year]);
$category_expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total expenses this month
$total_expenses_this_month = array_sum(array_column($category_expenses, 'total'));

// Last month expenses
$stmt = $pdo->prepare("
    SELECT SUM(amount) as last_month_expenses
    FROM transactions
    WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $last_month, $last_month_year]);
$last_month_expenses = $stmt->fetch(PDO::FETCH_ASSOC)['last_month_expenses'] ?: 0;

// Income this month
$stmt = $pdo->prepare("
    SELECT SUM(amount) as income_this_month
    FROM transactions
    WHERE user_id = ? AND type = 'income' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $current_month, $current_year]);
$income_this_month = $stmt->fetch(PDO::FETCH_ASSOC)['income_this_month'] ?: 0;

// Last month income
$stmt = $pdo->prepare("
    SELECT SUM(amount) as last_month_income
    FROM transactions
    WHERE user_id = ? AND type = 'income' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $last_month, $last_month_year]);
$last_month_income = $stmt->fetch(PDO::FETCH_ASSOC)['last_month_income'] ?: 0;

// Calculate changes
$income_change = $last_month_income > 0 ? (($income_this_month - $last_month_income) / $last_month_income) * 100 : 0;
$expense_change = $last_month_expenses > 0 ? (($total_expenses_this_month - $last_month_expenses) / $last_month_expenses) * 100 : 0;

// Top categories (top 3)
$top_categories = array_slice($category_expenses, 0, 3);

// Financial health score (simple calculation)
$health_score = 0;
if ($savings_rate >= 20) $health_score += 40;
elseif ($savings_rate >= 10) $health_score += 20;
if ($expense_change < 0) $health_score += 20; // Expenses decreased
if ($income_change > 0) $health_score += 20; // Income increased
if ($transaction_count > 50) $health_score += 20; // Active user
$health_score = min(100, $health_score);

// Health status
if ($health_score >= 80) $health_status = 'Sangat Baik';
elseif ($health_score >= 60) $health_status = 'Baik';
elseif ($health_score >= 40) $health_status = 'Sedang';
else $health_status = 'Perlu Perbaikan';

// Recommendations
$recommendations = [];
if ($savings_rate < 10) $recommendations[] = 'Tingkatkan tabungan Anda dengan mengurangi pengeluaran tidak perlu.';
if ($expense_change > 10) $recommendations[] = 'Pengeluaran bulan ini meningkat, coba buat anggaran yang lebih ketat.';
if ($income_change < 0) $recommendations[] = 'Pemasukan menurun, pertimbangkan sumber pendapatan tambahan.';
if (empty($recommendations)) $recommendations[] = 'Keuangan Anda dalam kondisi baik, lanjutkan pola yang baik ini.';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Analitik keuangan Track'io - Dapatkan insight mendalam tentang pola keuangan Anda dengan grafik interaktif dan rekomendasi personal.">
    <title>Analitik - Track'io</title>
    <link rel="icon" type="image/x-icon" href="/uploads/logo.png">
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
</head>
<body>
    <aside class="dashboard-sidebar">
        <div class="sidebar-content">
            <div class="sidebar-header">
                <div class="logo">
                    <div class="logo-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3v18h18"/>
                            <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                        </svg>
                    </div>
                    <span class="logo-text">Track'io</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="transactions.php" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                    Transaksi
                </a>
                <a href="analytics.php" class="nav-item nav-item-active">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21.21 15.89A10 10 0 1 1 8 2.83"/>
                        <path d="M22 12A10 10 0 0 0 12 2v10z"/>
                    </svg>
                    Analitik
                </a>
                <a href="targets.php" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                    Target
                </a>
            </nav>

            <div class="sidebar-footer">
                <button class="sidebar-action logout-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16,17 21,12 16,7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Keluar
                </button>
            </div>
        </div>
    </aside>

    <header class="mobile-header">
        <div class="mobile-header-content">
            <div class="logo">
                <div class="logo-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 3v18h18"/>
                        <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                    </svg>
                </div>
                <span class="logo-text">Track'io</span>
            </div>

            <button class="mobile-menu-btn" onclick="toggleMobileMenu()" aria-label="Toggle mobile menu">
                <svg class="menu-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="3" y1="6" x2="21" y2="6"/>
                    <line x1="3" y1="12" x2="21" y2="12"/>
                    <line x1="3" y1="18" x2="21" y2="18"/>
                </svg>
                <svg class="close-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;" aria-hidden="true">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        <div class="mobile-menu" id="mobileMenu">
            <nav class="mobile-nav">
                <a href="dashboard.html" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="transactions.html" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="1" y="4" width="22" height="16" rx="2" ry="2"/>
                        <line x1="1" y1="10" x2="23" y2="10"/>
                    </svg>
                    Transaksi
                </a>
                <a href="analytics.html" class="nav-item nav-item-active">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21.21 15.89A10 10 0 1 1 8 2.83"/>
                        <path d="M22 12A10 10 0 0 0 12 2v10z"/>
                    </svg>
                    Analitik
                </a>
                <a href="targets.html" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                    Target
                </a>
            </nav>
        </div>
    </header>

    <div class="dashboard-main">
        <div class="dashboard-content">
             Header 
            <div class="page-header">
                <div class="page-header-content">
                    <div>
                        <h1 class="page-title">Analitik Keuangan</h1>
                        <p class="page-description">Insight mendalam tentang pola keuangan Anda</p>
                    </div>
                    <div class="page-actions">
                        <select class="form-select" aria-label="Pilih periode analitik">
                            <option value="">Periode</option>
                            <option value="7d">7 Hari Terakhir</option>
                            <option value="30d">30 Hari Terakhir</option>
                            <option value="3m">3 Bulan Terakhir</option>
                            <option value="1y">1 Tahun Terakhir</option>
                        </select>
                        <button class="btn btn-outline" aria-label="Export data analitik">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                <polyline points="7,10 12,15 17,10"/>
                                <line x1="12" y1="15" x2="12" y2="3"/>
                            </svg>
                            Export
                        </button>
                    </div>
                </div>
            </div>

            <div class="stats-grid">
                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Total Pemasukan</span>
                    </div>
                    <div class="summary-value green"><?php echo format_currency($income_this_month); ?></div>
                    <div class="summary-period">Bulan ini</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Total Pengeluaran</span>
                    </div>
                    <div class="summary-value red"><?php echo format_currency($total_expenses_this_month); ?></div>
                    <div class="summary-period">Bulan ini</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Tingkat Tabungan</span>
                    </div>
                    <div class="summary-value primary"><?php echo round($savings_rate, 1); ?>%</div>
                    <div class="summary-period">Berdasarkan rata-rata 6 bulan</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Transaksi Bulanan</span>
                    </div>
                    <div class="summary-value accent"><?php echo $transaction_count; ?></div>
                    <div class="summary-period">Transaksi bulan ini</div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Pemasukan vs Pengeluaran</h3>
                            <p class="card-description">Tren 6 bulan terakhir</p>
                        </div>
                    </div>
                <div class="card-content chart-container">
                <canvas id="incomeExpenseChart"></canvas>
                    <!-- Removed chart legend as per user request -->
                    <!-- <div class="chart-legend">
                        <div class="legend-item">
                            <div class="legend-color green"></div>
                            <span class="legend-label">Pemasukan</span>
                        </div>
                    </div> -->
                </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Pengeluaran per Kategori</h3>
                            <p class="card-description">Distribusi pengeluaran bulan ini</p>
                        </div>
                    </div>
                <div class="card-content chart-container">
                    <canvas id="expenseCategoryChart"></canvas>
                        <!-- Removed category breakdown legend as per user request -->
                        <!-- <div class="category-breakdown">
                            <div class="category-item">
                                <div class="category-info">
                                    <div class="legend-color blue"></div>
                                    <span class="category-name">Pengeluaran</span>
                                </div>
                                <span class="category-percentage">100%</span>
                            </div>
                        </div> -->
                    </div>
                </div>
            </div>

            <div class="analytics-detail-grid">
                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Perbandingan Bulanan</h3>
                            <p class="card-description">Desember vs November 2024</p>
                        </div>
                    </div>
                    <div class="card-content">
                <div class="comparison-list">
                    <div class="comparison-item">
                        <span class="comparison-label">Pemasukan</span>
                        <div class="comparison-value">
                            <p class="comparison-amount green"><?php echo ($income_this_month - $last_month_income >= 0 ? '+' : '-') . format_currency(abs($income_this_month - $last_month_income)); ?></p>
                            <span class="comparison-badge green"><?php echo ($income_change >= 0 ? '+' : '') . round($income_change, 1) . '%'; ?></span>
                        </div>
                    </div>
                    <div class="comparison-item">
                        <span class="comparison-label">Pengeluaran</span>
                        <div class="comparison-value">
                            <p class="comparison-amount red"><?php echo ($total_expenses_this_month - $last_month_expenses >= 0 ? '-' : '+') . format_currency(abs($total_expenses_this_month - $last_month_expenses)); ?></p>
                            <span class="comparison-badge red"><?php echo ($expense_change >= 0 ? '+' : '') . round($expense_change, 1) . '%'; ?></span>
                        </div>
                    </div>
                    <div class="comparison-item">
                        <span class="comparison-label">Net Savings</span>
                        <div class="comparison-value">
                            <p class="comparison-amount primary"><?php echo (($income_this_month - $total_expenses_this_month) - ($last_month_income - $last_month_expenses) >= 0 ? '+' : '-') . format_currency(abs(($income_this_month - $total_expenses_this_month) - ($last_month_income - $last_month_expenses))); ?></p>
                            <span class="comparison-badge primary"><?php echo ($health_score >= 0 ? '+' : '') . round($health_score, 1) . '%'; ?></span>
                        </div>
                    </div>
                </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Kategori Teratas</h3>
                            <p class="card-description">Pengeluaran terbesar bulan ini</p>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="top-categories">
                            <?php foreach ($top_categories as $category) {
                                $percentage = $total_expenses_this_month > 0 ? ($category['total'] / $total_expenses_this_month) * 100 : 0;
                            ?>
                            <div class="top-category-item">
                                <div class="category-details">
                                    <p class="category-title"><?php echo htmlspecialchars($category['category']); ?></p>
                                    <p class="category-transactions"><?php echo $category['transaction_count']; ?> transaksi</p>
                                </div>
                                <div class="category-stats">
                                    <p class="category-amount"><?php echo format_currency($category['total']); ?></p>
                                    <p class="category-percent"><?php echo round($percentage, 1); ?>%</p>
                                </div>
                            </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Skor Kesehatan Keuangan</h3>
                            <p class="card-description">Berdasarkan pola keuangan Anda</p>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="health-score">
                            <div class="score-display">
                            <div class="score-number"><?php echo round($health_score, 0); ?></div>
                            <span class="score-badge <?php echo $health_score >= 80 ? 'excellent' : ($health_score >= 60 ? 'good' : ($health_score >= 40 ? 'average' : 'poor')); ?>"><?php echo $health_status; ?></span>
                            </div>
                            <div class="health-metrics">
                                <div class="health-metric">
                                    <span class="metric-name">Tingkat Tabungan</span>
                                    <span class="metric-status excellent">Excellent</span>
                                </div>
                                <div class="health-metric">
                                    <span class="metric-name">Konsistensi Anggaran</span>
                                    <span class="metric-status good">Good</span>
                                </div>
                                <div class="health-metric">
                                    <span class="metric-name">Diversifikasi Pemasukan</span>
                                    <span class="metric-status average">Average</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle functionality
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            const menuIcon = document.querySelector('.menu-icon');
            const closeIcon = document.querySelector('.close-icon');

            if (mobileMenu.style.display === 'block') {
                mobileMenu.style.display = 'none';
                menuIcon.style.display = 'block';
                closeIcon.style.display = 'none';
            } else {
                mobileMenu.style.display = 'block';
                menuIcon.style.display = 'none';
                closeIcon.style.display = 'block';
            }
        }

        // Close mobile menu when clicking outside
        document.addEventListener('click', function(event) {
            const mobileMenu = document.getElementById('mobileMenu');
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');

            if (!mobileMenu.contains(event.target) && !mobileMenuBtn.contains(event.target)) {
                mobileMenu.style.display = 'none';
                document.querySelector('.menu-icon').style.display = 'block';
                document.querySelector('.close-icon').style.display = 'none';
            }
        });

        // Chart rendering
        document.addEventListener('DOMContentLoaded', function() {
            // Prepare data for charts
            const last6MonthsData = <?php echo json_encode($last_6_months_data); ?>;
            const expenseByCategory = <?php echo json_encode($expense_by_category); ?>;

            // Extract labels and data for income vs expense line chart
            const labels = last6MonthsData.map(item => item.month);
            const incomeData = last6MonthsData.map(item => parseFloat(item.income));
            const expenseData = last6MonthsData.map(item => parseFloat(item.expense));

            // Income vs Expense Line Chart
            const ctx1 = document.getElementById('incomeExpenseChart').getContext('2d');
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Pemasukan',
                            data: incomeData,
                            borderColor: 'rgba(54, 162, 235, 1)',
                            backgroundColor: 'rgba(54, 162, 235, 0.4)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 3
                        },
                        {
                            label: 'Pengeluaran',
                            data: expenseData,
                            borderColor: 'rgba(255, 99, 132, 1)',
                            backgroundColor: 'rgba(255, 99, 132, 0.4)',
                            fill: true,
                            tension: 0.4,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBackgroundColor: 'rgba(255, 99, 132, 1)',
                            borderWidth: 3
                        }
                    ]
                },
                options: {
                    responsive: true,
                    animation: {
                        duration: 1000,
                        easing: 'easeInOutQuad'
                    },
                    plugins: {
                        legend: {
                            display: false,
                            labels: {
                                font: { size: 14 },
                                filter: function(item, chart) {
                                    // Show only the first legend item
                                    return item.datasetIndex === 0;
                                }
                            }
                        },
                        tooltip: {
                            enabled: true,
                            mode: 'nearest',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': Rp ' + context.parsed.y.toLocaleString('id-ID');
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return 'Rp ' + value.toLocaleString('id-ID');
                                },
                                font: { size: 12 }
                            },
                            grid: {
                                color: 'rgba(200, 200, 200, 0.2)',
                                borderDash: [5, 5]
                            }
                        },
                        x: {
                            ticks: {
                                font: { size: 12 }
                            },
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // Prepare data for expense category pie chart
            const categoryLabels = expenseByCategory.map(item => item.category);
            const categoryData = expenseByCategory.map(item => parseFloat(item.total));

                // Expense Category Doughnut Chart with data labels and animations
                const ctx2 = document.getElementById('expenseCategoryChart').getContext('2d');
                new Chart(ctx2, {
                    type: 'doughnut',
                    data: {
                        labels: categoryLabels,
                        datasets: [{
                            data: categoryData,
                            backgroundColor: [
                                '#4dc9f6',
                                '#f67019',
                                '#f53794',
                                '#537bc4',
                                '#acc236',
                                '#166a8f',
                                '#00a950',
                                '#58595b',
                                '#8549ba'
                            ],
                            borderColor: '#fff',
                            borderWidth: 2
                        }]
                    },
                options: {
                    responsive: true,
                    animation: {
                        animateRotate: true,
                        animateScale: true
                    },
                    plugins: {
                        legend: {
                            display: false,
                            labels: {
                                boxWidth: 20,
                                padding: 15,
                                filter: function(item, chart) {
                                    // Show only the first legend item
                                    return item.index === 0;
                                }
                            }
                        },
                        tooltip: {
                            enabled: true,
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    let value = context.parsed || 0;
                                    let total = context.chart._metasets[context.datasetIndex].total;
                                    let percentage = total ? (value / total * 100).toFixed(1) : 0;
                                    return label + ': Rp ' + value.toLocaleString('id-ID') + ' (' + percentage + '%)';
                                }
                            }
                        },
                        datalabels: {
                            color: '#fff',
                            formatter: function(value, context) {
                                let total = context.chart._metasets[context.datasetIndex].total;
                                let percentage = total ? (value / total * 100).toFixed(1) : 0;
                                return percentage + '%';
                            },
                            font: {
                                weight: 'bold',
                                size: 14
                            }
                        }
                    }
                },
                plugins: [ChartDataLabels]
            });
        });

         // Logout functionality
        document.querySelectorAll('.logout-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                window.location.href = 'index.php';
            });
        });
    </script>
</body>
</html>
