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

// Query total balance (income - expenses)
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) - 
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as total_balance
    FROM transactions 
    WHERE user_id = ?
");
$stmt->execute([$user_id]);
$total_balance = $stmt->fetch(PDO::FETCH_ASSOC)['total_balance'];

// Query monthly income
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as monthly_income
    FROM transactions 
    WHERE user_id = ? AND type = 'income' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $current_month, $current_year]);
$monthly_income = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_income'];

// Query monthly expenses
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as monthly_expenses
    FROM transactions 
    WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $current_month, $current_year]);
$monthly_expenses = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_expenses'];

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

// Query target progress (assuming first active target)
$stmt = $pdo->prepare("
    SELECT name, current_amount, target_amount
    FROM targets 
    WHERE user_id = ? AND status = 'active' 
    ORDER BY created_at DESC LIMIT 1
");
$stmt->execute([$user_id]);
$target = $stmt->fetch(PDO::FETCH_ASSOC);
$target_progress = $target ? round(($target['current_amount'] / $target['target_amount']) * 100) : 0;

// Query recent transactions (last 5)
$stmt = $pdo->prepare("
    SELECT type, amount, category, description, date
    FROM transactions 
    WHERE user_id = ? 
    ORDER BY date DESC LIMIT 5
");
$stmt->execute([$user_id]);
$recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query budget progress (expenses by category this month)
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) as total
    FROM transactions
    WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?
    GROUP BY category
    ORDER BY total DESC LIMIT 3
");
$stmt->execute([$user_id, $current_month, $current_year]);
$budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Query goals (active targets)
$stmt = $pdo->prepare("
    SELECT name, current_amount, target_amount
    FROM targets
    WHERE user_id = ? AND status = 'active'
    ORDER BY created_at DESC LIMIT 2
");
$stmt->execute([$user_id]);
$goals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format currency function
function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Track'io</title>
    <link rel="icon" type="image/x-icon" href="/uploads/logo.png">
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
                <a href="dashboard.php" class="nav-item nav-item-active">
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
                <a href="analytics.php" class="nav-item">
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
                <a href="dashboard.html" class="nav-item nav-item-active">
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
                <a href="analytics.html" class="nav-item">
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

            <div class="mobile-actions">
                <button class="sidebar-action">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    Notifikasi
                    <span class="notification-badge">3</span>
                </button>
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
    </header>

    <div class="dashboard-main">
        <div class="dashboard-content">
             Welcome Section 
            <div class="welcome-section">
                <h1 class="welcome-title">Selamat Datang, <?php echo htmlspecialchars($user_name); ?>!</h1>
                <p class="welcome-description">Berikut adalah ringkasan keuangan Anda hari ini</p>
            </div>

             Stats Cards 
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Total Saldo</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon">
                            <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/>
                            <path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/>
                            <path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>
                        </svg>
                    </div>
                    <div class="stat-value primary"><?php echo format_currency($total_balance); ?></div>
                    <div class="stat-change">+2.5% dari bulan lalu</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Pemasukan Bulan Ini</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon green">
                            <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
                        </svg>
                    </div>
                    <div class="stat-value green"><?php echo format_currency($monthly_income); ?></div>
                    <div class="stat-change">+12% dari bulan lalu</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Pengeluaran Bulan Ini</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon red">
                            <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
                        </svg>
                    </div>
                    <div class="stat-value red"><?php echo format_currency($monthly_expenses); ?></div>
                    <div class="stat-change">-5% dari bulan lalu</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Target Tabungan</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon accent">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M9 12l2 2 4-4"/>
                        </svg>
                    </div>
                    <div class="stat-value accent"><?php echo $target_progress; ?>%</div>
                    <div class="stat-change">Rp 7.5M dari Rp 10M</div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <h3 class="card-title">Aksi Cepat</h3>
                    <p class="card-description">Tambah transaksi baru dengan mudah</p>
                </div>
                <div class="card-content">
                    <div class="quick-actions">
                        <button class="btn btn-success">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="7" y1="17" x2="17" y2="7"/>
                                <polyline points="7,7 17,7 17,17"/>
                            </svg>
                            Tambah Pemasukan
                        </button>
                        <button class="btn btn-danger-outline">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="17" y1="7" x2="7" y2="17"/>
                                <polyline points="17,17 7,17 7,7"/>
                            </svg>
                            Tambah Pengeluaran
                        </button>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Transaksi Terbaru</h3>
                        <p class="card-description">5 transaksi terakhir Anda</p>
                    </div>
                    <button class="btn btn-ghost btn-sm">Lihat Semua</button>
                </div>
                <div class="card-content">
                    <div class="transactions-list">
                        <?php foreach ($recent_transactions as $transaction): ?>
                        <div class="transaction-item">
                            <div class="transaction-info">
                                <div class="transaction-icon <?php echo $transaction['type'] == 'income' ? 'green' : 'red'; ?>">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <?php if ($transaction['type'] == 'income'): ?>
                                        <line x1="7" y1="17" x2="17" y2="7"/>
                                        <polyline points="7,7 17,7 17,17"/>
                                        <?php else: ?>
                                        <line x1="17" y1="7" x2="7" y2="17"/>
                                        <polyline points="17,17 7,17 7,7"/>
                                        <?php endif; ?>
                                    </svg>
                                </div>
                                <div class="transaction-details">
                                    <p class="transaction-name"><?php echo htmlspecialchars($transaction['description'] ?: $transaction['category']); ?></p>
                                    <p class="transaction-time"><?php echo date('d M Y', strtotime($transaction['date'])); ?></p>
                                </div>
                            </div>
                            <div class="transaction-amount">
                                <p class="amount <?php echo $transaction['type'] == 'income' ? 'green' : 'red'; ?>"><?php echo ($transaction['type'] == 'income' ? '+' : '-') . format_currency($transaction['amount']); ?></p>
                                <span class="transaction-badge"><?php echo htmlspecialchars($transaction['category']); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <h3 class="card-title">Anggaran Bulanan</h3>
                    <p class="card-description">Progress anggaran Desember 2024</p>
                </div>
                <div class="card-content">
                    <div class="budget-list">
                        <?php foreach ($budgets as $index => $budget): ?>
                        <?php
                        $limit = 2000000; // assume 2M limit for each
                        $progress = min(100, ($budget['total'] / $limit) * 100);
                        $colors = ['primary', 'accent', 'green'];
                        $color = $colors[$index % count($colors)];
                        ?>
                        <div class="budget-item">
                            <div class="budget-header">
                                <span class="budget-category"><?php echo htmlspecialchars($budget['category']); ?></span>
                                <span class="budget-amount"><?php echo format_currency($budget['total']) . ' / ' . format_currency($limit); ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $color; ?>" data-width="<?php echo round($progress); ?>"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <h3 class="card-title">Target Keuangan</h3>
                    <p class="card-description">Progress menuju tujuan Anda</p>
                </div>
                <div class="card-content">
                    <div class="goals-list">
                        <?php foreach ($goals as $index => $goal): ?>
                        <?php
                        $progress = ($goal['current_amount'] / $goal['target_amount']) * 100;
                        $colors = ['primary', 'accent'];
                        $color = $colors[$index % count($colors)];
                        ?>
                        <div class="goal-item <?php echo $color; ?>">
                            <div class="goal-header">
                                <span class="goal-name"><?php echo htmlspecialchars($goal['name']); ?></span>
                                <span class="goal-percentage"><?php echo round($progress); ?>%</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill <?php echo $color; ?>" data-width="<?php echo round($progress); ?>"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
            </div>
        </div>
    </div>
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const menuIcon = document.querySelector('.menu-icon');
            const closeIcon = document.querySelector('.close-icon');

            if (menu.style.display === 'block') {
                menu.style.display = 'none';
                menuIcon.style.display = 'block';
                closeIcon.style.display = 'none';
            } else {
                menu.style.display = 'block';
                menuIcon.style.display = 'none';
                closeIcon.style.display = 'block';
            }
        }

        // Set progress bar widths
        document.addEventListener('DOMContentLoaded', function() {
            const progressFills = document.querySelectorAll('.progress-fill[data-width]');
            progressFills.forEach(fill => {
                const width = fill.getAttribute('data-width');
                fill.style.width = width + '%';
            });

            // Prepare data for charts
            const last6MonthsData = <?php echo json_encode($last_6_months_data); ?>;
            const expenseByCategory = <?php echo json_encode($expense_by_category); ?>;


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
