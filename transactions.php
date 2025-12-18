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

// Format currency function
function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Handle form submission for adding new transaction
$message = '';
$message_type = '';

// Handle delete transaction
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([$delete_id, $user_id]);
        $message = 'Transaksi berhasil dihapus!';
        $message_type = 'success';
    } catch (PDOException $e) {
        $message = 'Terjadi kesalahan saat menghapus: ' . $e->getMessage();
        $message_type = 'error';
    }
}

// Handle edit transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_transaction'])) {
    $edit_id = $_POST['edit_id'] ?? '';
    $type = $_POST['type'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $date = $_POST['date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';

    // Validation
    if (empty($type) || empty($amount) || empty($category) || empty($date)) {
        $message = 'Semua field wajib diisi!';
        $message_type = 'error';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $message = 'Jumlah harus berupa angka positif!';
        $message_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE transactions SET type = ?, amount = ?, category = ?, description = ?, date = ?, payment_method = ?
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$type, $amount, $category, $description, $date, $payment_method, $edit_id, $user_id]);
            $message = 'Transaksi berhasil diperbarui!';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Terjadi kesalahan: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_transaction'])) {
    $type = $_POST['type'] ?? '';
    $amount = $_POST['amount'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $date = $_POST['date'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';

    // Validation
    if (empty($type) || empty($amount) || empty($category) || empty($date)) {
        $message = 'Semua field wajib diisi!';
        $message_type = 'error';
    } elseif (!is_numeric($amount) || $amount <= 0) {
        $message = 'Jumlah harus berupa angka positif!';
        $message_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO transactions (user_id, type, amount, category, description, date, payment_method)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $type, $amount, $category, $description, $date, $payment_method]);
            $message = 'Transaksi berhasil ditambahkan!';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Terjadi kesalahan: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Get current month and year for summary
$current_month = date('m');
$current_year = date('Y');

// Query total income this month
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_income
    FROM transactions
    WHERE user_id = ? AND type = 'income' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $current_month, $current_year]);
$total_income = $stmt->fetch(PDO::FETCH_ASSOC)['total_income'];

// Query total expenses this month
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_expenses
    FROM transactions
    WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ?
");
$stmt->execute([$user_id, $current_month, $current_year]);
$total_expenses = $stmt->fetch(PDO::FETCH_ASSOC)['total_expenses'];

$net_flow = $total_income - $total_expenses;

// Pagination and filter variables
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$filter_type = $_GET['type'] ?? '';
$filter_category = $_GET['category'] ?? '';
$filter_start_date = $_GET['start_date'] ?? '';
$filter_end_date = $_GET['end_date'] ?? '';

// Build WHERE clause for filters
$where_conditions = ["user_id = ?"];
$params = [$user_id];

if (!empty($filter_type)) {
    $where_conditions[] = "type = ?";
    $params[] = $filter_type;
}

if (!empty($filter_category)) {
    $where_conditions[] = "category = ?";
    $params[] = $filter_category;
}

if (!empty($filter_start_date)) {
    $where_conditions[] = "DATE(date) >= ?";
    $params[] = $filter_start_date;
}

if (!empty($filter_end_date)) {
    $where_conditions[] = "DATE(date) <= ?";
    $params[] = $filter_end_date;
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transactions WHERE $where_clause");
$stmt->execute($params);
$total_transactions = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_transactions / $per_page);

// Query transactions with pagination and filters
$limit = intval($per_page);
$offset_val = intval($offset);
$stmt = $pdo->prepare("
    SELECT id, type, amount, category, description, date, payment_method
    FROM transactions
    WHERE $where_clause
    ORDER BY date DESC, created_at DESC
    LIMIT $limit OFFSET $offset_val
");
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kelola dan pantau semua transaksi pemasukan dan pengeluaran Anda dengan mudah di Track'io. Lihat riwayat lengkap, filter berdasarkan kategori, dan export data keuangan Anda.">
    <title>Transaksi - Track'io</title>
    <link rel="icon" type="image/x-icon" href="/uploads/logo.png">
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        .message {
            padding: 12px 16px;
            margin-bottom: 20px;
            border-radius: 8px;
            font-weight: 500;
        }
        .message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal.show {
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: white;
            padding: 20px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            margin-bottom: 4px;
            font-weight: 500;
        }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
            border: 1px solid #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        .pagination-current {
            margin: 0 10px;
            font-weight: 500;
            color: #666;
        }
    </style>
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
                <a href="transactions.php" class="nav-item nav-item-active">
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
                <a href="dashboard.html" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="transactions.html" class="nav-item nav-item-active">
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
             Header 
            <div class="page-header">
                <div class="page-header-content">
                    <div>
                        <h1 class="page-title">Transaksi</h1>
                        <p class="page-description">Kelola semua transaksi pemasukan dan pengeluaran Anda</p>
                    </div>
                    <button class="btn btn-primary" onclick="openAddTransactionModal()" aria-label="Tambah transaksi baru">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Tambah Transaksi
                    </button>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>

            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Total Pemasukan</span>
                    </div>
                    <div class="summary-value green"><?php echo format_currency($total_income); ?></div>
                    <div class="summary-period">Bulan ini</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Total Pengeluaran</span>
                    </div>
                    <div class="summary-value red"><?php echo format_currency($total_expenses); ?></div>
                    <div class="summary-period">Bulan ini</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Net Flow</span>
                    </div>
                    <div class="summary-value <?php echo $net_flow >= 0 ? 'primary' : 'red'; ?>"><?php echo format_currency($net_flow); ?></div>
                    <div class="summary-period">Selisih bulan ini</div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-content">
            <div class="filters-container">
                <form method="GET" action="" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <input type="text" name="search" placeholder="Cari transaksi..." class="form-input" value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>" aria-label="Cari transaksi">
                    <select name="category" class="form-select" aria-label="Filter berdasarkan kategori transaksi">
                        <option value="">Kategori</option>
                        <option value="all" <?php if (isset($_GET['category']) && $_GET['category'] === 'all') echo 'selected'; ?>>Semua Kategori</option>
                        <option value="Gaji" <?php if (isset($_GET['category']) && $_GET['category'] === 'Gaji') echo 'selected'; ?>>Gaji</option>
                        <option value="Freelance" <?php if (isset($_GET['category']) && $_GET['category'] === 'Freelance') echo 'selected'; ?>>Freelance</option>
                        <option value="Bonus" <?php if (isset($_GET['category']) && $_GET['category'] === 'Bonus') echo 'selected'; ?>>Bonus</option>
                        <option value="Investasi" <?php if (isset($_GET['category']) && $_GET['category'] === 'Investasi') echo 'selected'; ?>>Investasi</option>
                        <option value="Lainnya" <?php if (isset($_GET['category']) && $_GET['category'] === 'Lainnya') echo 'selected'; ?>>Lainnya</option>
                        <option value="Makanan" <?php if (isset($_GET['category']) && $_GET['category'] === 'Makanan') echo 'selected'; ?>>Makanan</option>
                        <option value="Transportasi" <?php if (isset($_GET['category']) && $_GET['category'] === 'Transportasi') echo 'selected'; ?>>Transportasi</option>
                        <option value="Utilitas" <?php if (isset($_GET['category']) && $_GET['category'] === 'Utilitas') echo 'selected'; ?>>Utilitas</option>
                        <option value="Hiburan" <?php if (isset($_GET['category']) && $_GET['category'] === 'Hiburan') echo 'selected'; ?>>Hiburan</option>
                        <option value="Belanja" <?php if (isset($_GET['category']) && $_GET['category'] === 'Belanja') echo 'selected'; ?>>Belanja</option>
                        <option value="Kesehatan" <?php if (isset($_GET['category']) && $_GET['category'] === 'Kesehatan') echo 'selected'; ?>>Kesehatan</option>
                        <option value="Pendidikan" <?php if (isset($_GET['category']) && $_GET['category'] === 'Pendidikan') echo 'selected'; ?>>Pendidikan</option>
                    </select>
                    <select name="type" class="form-select" aria-label="Filter berdasarkan jenis transaksi">
                        <option value="">Jenis</option>
                        <option value="all" <?php if (isset($_GET['type']) && $_GET['type'] === 'all') echo 'selected'; ?>>Semua Jenis</option>
                        <option value="income" <?php if (isset($_GET['type']) && $_GET['type'] === 'income') echo 'selected'; ?>>Pemasukan</option>
                        <option value="expense" <?php if (isset($_GET['type']) && $_GET['type'] === 'expense') echo 'selected'; ?>>Pengeluaran</option>
                    </select>
                    <input type="date" name="start_date" class="form-input" value="<?php echo htmlspecialchars($_GET['start_date'] ?? ''); ?>" aria-label="Tanggal mulai">
                    <input type="date" name="end_date" class="form-input" value="<?php echo htmlspecialchars($_GET['end_date'] ?? ''); ?>" aria-label="Tanggal akhir">
                    <button type="submit" class="btn btn-outline" aria-label="Filter transaksi">Filter</button>
                    <a href="transactions.php" class="btn btn-outline" aria-label="Reset filter">Reset</a>
                </form>
            </div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Riwayat Transaksi</h3>
                        <p class="card-description">Semua transaksi Anda dalam 30 hari terakhir</p>
                    </div>
                </div>
                <div class="card-content">
                    <div class="transactions-list">
                        <?php if (empty($transactions)): ?>
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <p>Belum ada transaksi yang sesuai filter.</p>
                            <p>Klik "Tambah Transaksi" untuk menambah transaksi pertama Anda.</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($transactions as $transaction): ?>
                        <div class="transaction-item-large">
                            <div class="transaction-info">
                                <div class="transaction-icon <?php echo $transaction['type'] == 'income' ? 'green' : 'red'; ?>">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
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
                                    <p class="transaction-time">
                                        <?php
                                        $date = new DateTime($transaction['date']);
                                        $now = new DateTime();
                                        $diff = $now->diff($date);
                                        if ($diff->days == 0) {
                                            echo 'Hari ini';
                                        } elseif ($diff->days == 1) {
                                            echo 'Kemarin';
                                        } else {
                                            echo $diff->days . ' hari lalu';
                                        }
                                        echo ', ' . $date->format('H:i');
                                        if ($transaction['payment_method']) {
                                            echo ' • ' . htmlspecialchars($transaction['payment_method']);
                                        }
                                        ?>
                                    </p>
                                </div>
                            </div>
                            <div class="transaction-amount">
                                <p class="amount <?php echo $transaction['type'] == 'income' ? 'green' : 'red'; ?> large">
                                    <?php echo ($transaction['type'] == 'income' ? '+' : '-') . format_currency($transaction['amount']); ?>
                                </p>
                                <span class="transaction-badge"><?php echo htmlspecialchars($transaction['category']); ?></span>
                            </div>
                            <div class="transaction-actions" style="margin-left: 10px; display: flex; gap: 5px; align-items: center;">
                                <a href="#" class="btn btn-sm btn-outline" onclick="openEditTransactionModal(<?php echo $transaction['id']; ?>)" aria-label="Edit transaksi">Edit</a>
                                <a href="transactions.php?delete=<?php echo $transaction['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus transaksi ini?');" aria-label="Hapus transaksi">Hapus</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($transactions)): ?>
                    <div class="pagination">
                        <p class="pagination-info">Menampilkan <?php echo ($offset + 1) . '-' . min($offset + count($transactions), $total_transactions); ?> dari <?php echo $total_transactions; ?> transaksi</p>
                        <div class="pagination-controls">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo isset($_GET['category']) ? '&category=' . urlencode($_GET['category']) : ''; ?><?php echo isset($_GET['start_date']) ? '&start_date=' . urlencode($_GET['start_date']) : ''; ?><?php echo isset($_GET['end_date']) ? '&end_date=' . urlencode($_GET['end_date']) : ''; ?>" class="btn btn-outline btn-sm" aria-label="Halaman sebelumnya">Previous</a>
                            <?php else: ?>
                                <button class="btn btn-outline btn-sm" disabled aria-label="Halaman sebelumnya">Previous</button>
                            <?php endif; ?>

                            <span class="pagination-current">Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></span>

                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['type']) ? '&type=' . urlencode($_GET['type']) : ''; ?><?php echo isset($_GET['category']) ? '&category=' . urlencode($_GET['category']) : ''; ?><?php echo isset($_GET['start_date']) ? '&start_date=' . urlencode($_GET['start_date']) : ''; ?><?php echo isset($_GET['end_date']) ? '&end_date=' . urlencode($_GET['end_date']) : ''; ?>" class="btn btn-outline btn-sm" aria-label="Halaman berikutnya">Next</a>
                            <?php else: ?>
                                <button class="btn btn-outline btn-sm" disabled aria-label="Halaman berikutnya">Next</button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for adding transaction -->
    <div id="addTransactionModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Tambah Transaksi Baru</h2>
                <button onclick="closeAddTransactionModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="type">Jenis Transaksi *</label>
                    <select name="type" id="type" required>
                        <option value="">Pilih jenis</option>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="amount">Jumlah (Rp) *</label>
                    <input type="number" name="amount" id="amount" placeholder="0" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="category">Kategori *</label>
                    <select name="category" id="category" required>
                        <option value="">Pilih kategori</option>
                        <optgroup label="Pemasukan">
                            <option value="Gaji">Gaji</option>
                            <option value="Freelance">Freelance</option>
                            <option value="Bonus">Bonus</option>
                            <option value="Investasi">Investasi</option>
                            <option value="Lainnya">Lainnya</option>
                        </optgroup>
                        <optgroup label="Pengeluaran">
                            <option value="Makanan">Makanan</option>
                            <option value="Transportasi">Transportasi</option>
                            <option value="Utilitas">Utilitas</option>
                            <option value="Hiburan">Hiburan</option>
                            <option value="Belanja">Belanja</option>
                            <option value="Kesehatan">Kesehatan</option>
                            <option value="Pendidikan">Pendidikan</option>
                            <option value="Lainnya">Lainnya</option>
                        </optgroup>
                    </select>
                </div>
                <div class="form-group">
                    <label for="description">Deskripsi</label>
                    <textarea name="description" id="description" placeholder="Deskripsi transaksi (opsional)"></textarea>
                </div>
                <div class="form-group">
                    <label for="date">Tanggal *</label>
                    <input type="datetime-local" name="date" id="date" value="<?php echo date('Y-m-d\TH:i'); ?>" required>
                </div>
                <div class="form-group">
                    <label for="payment_method">Metode Pembayaran</label>
                    <select name="payment_method" id="payment_method">
                        <option value="">Pilih metode</option>
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Debit Card">Debit Card</option>
                        <option value="Credit Card">Credit Card</option>
                        <option value="E-Wallet">E-Wallet</option>
                        <option value="Auto Debit">Auto Debit</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="add_transaction" class="btn btn-primary" style="flex: 1;">Simpan Transaksi</button>
                    <button type="button" onclick="closeAddTransactionModal()" class="btn btn-outline" style="flex: 1;">Batal</button>
                </div>
            </form>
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

        // Modal functions
        function openAddTransactionModal() {
            const modal = document.getElementById('addTransactionModal');
            modal.classList.add('show');
        }

        function closeAddTransactionModal() {
            const modal = document.getElementById('addTransactionModal');
            modal.classList.remove('show');
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addTransactionModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Update category options based on transaction type
        document.getElementById('type').addEventListener('change', function() {
            const type = this.value;
            const categorySelect = document.getElementById('category');
            const optgroups = categorySelect.querySelectorAll('optgroup');

            if (type === 'income') {
                optgroups[0].style.display = 'block'; // Income categories
                optgroups[1].style.display = 'none';  // Expense categories
            } else if (type === 'expense') {
                optgroups[0].style.display = 'none';  // Income categories
                optgroups[1].style.display = 'block'; // Expense categories
            } else {
                optgroups[0].style.display = 'block';
                optgroups[1].style.display = 'block';
            }
        });

        // Open modal automatically if URL has type parameter
        function getQueryParam(param) {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get(param);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const typeParam = getQueryParam('type');
            if (typeParam === 'income' || typeParam === 'expense') {
                const typeSelect = document.getElementById('type');
                typeSelect.value = typeParam;
                typeSelect.dispatchEvent(new Event('change'));
                openAddTransactionModal();
            }
        });
    </script>

    <script>
        // Open edit modal and populate with transaction data
        function openEditTransactionModal(id) {
            // Find the transaction data from PHP array
            const transactions = <?php echo json_encode($transactions); ?>;
            const transaction = transactions.find(t => t.id == id);
            if (!transaction) return;

            // Set form values
            document.getElementById('edit_id').value = transaction.id;
            document.getElementById('edit_type').value = transaction.type;
            document.getElementById('edit_amount').value = transaction.amount;
            document.getElementById('edit_category').value = transaction.category;
            document.getElementById('edit_description').value = transaction.description;
            // Format date for datetime-local input
            const date = new Date(transaction.date);
            const localDatetime = date.toISOString().slice(0,16);
            document.getElementById('edit_date').value = localDatetime;
            document.getElementById('edit_payment_method').value = transaction.payment_method;

            // Show modal
            const modal = document.getElementById('editTransactionModal');
            modal.classList.add('show');
        }

        function closeEditTransactionModal() {
            const modal = document.getElementById('editTransactionModal');
            modal.classList.remove('show');
        }

        // Logout functionality
        document.querySelectorAll('.logout-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                window.location.href = 'index.php';
            });
        });
    </script>

    <!-- Modal for editing transaction -->
    <div id="editTransactionModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Edit Transaksi</h2>
                <button onclick="closeEditTransactionModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <div class="form-group">
                    <label for="edit_type">Jenis Transaksi *</label>
                    <select name="type" id="edit_type" required>
                        <option value="">Pilih jenis</option>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_amount">Jumlah (Rp) *</label>
                    <input type="number" name="amount" id="edit_amount" placeholder="0" min="0" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_category">Kategori *</label>
                    <select name="category" id="edit_category" required>
                        <option value="">Pilih kategori</option>
                        <optgroup label="Pemasukan">
                            <option value="Gaji">Gaji</option>
                            <option value="Freelance">Freelance</option>
                            <option value="Bonus">Bonus</option>
                            <option value="Investasi">Investasi</option>
                            <option value="Lainnya">Lainnya</option>
                        </optgroup>
                        <optgroup label="Pengeluaran">
                            <option value="Makanan">Makanan</option>
                            <option value="Transportasi">Transportasi</option>
                            <option value="Utilitas">Utilitas</option>
                            <option value="Hiburan">Hiburan</option>
                            <option value="Belanja">Belanja</option>
                            <option value="Kesehatan">Kesehatan</option>
                            <option value="Pendidikan">Pendidikan</option>
                            <option value="Lainnya">Lainnya</option>
                        </optgroup>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_description">Deskripsi</label>
                    <textarea name="description" id="edit_description" placeholder="Deskripsi transaksi (opsional)"></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_date">Tanggal *</label>
                    <input type="datetime-local" name="date" id="edit_date" value="" required>
                </div>
                <div class="form-group">
                    <label for="edit_payment_method">Metode Pembayaran</label>
                    <select name="payment_method" id="edit_payment_method">
                        <option value="">Pilih metode</option>
                        <option value="Cash">Cash</option>
                        <option value="Bank Transfer">Bank Transfer</option>
                        <option value="Debit Card">Debit Card</option>
                        <option value="Credit Card">Credit Card</option>
                        <option value="E-Wallet">E-Wallet</option>
                        <option value="Auto Debit">Auto Debit</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="edit_transaction" class="btn btn-primary" style="flex: 1;">Simpan Perubahan</button>
                    <button type="button" onclick="closeEditTransactionModal()" class="btn btn-outline" style="flex: 1;">Batal</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>

