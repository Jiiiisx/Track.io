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

// Handle form submission for adding new target
$message = '';
$message_type = '';

// Handle delete target
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM targets WHERE id = ? AND user_id = ?");
        $stmt->execute([$delete_id, $user_id]);
        $message = 'Target berhasil dihapus!';
        $message_type = 'success';
    } catch (PDOException $e) {
        $message = 'Terjadi kesalahan saat menghapus target: ' . $e->getMessage();
        $message_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_money'])) {
    $target_id = $_POST['add_money_target_id'] ?? '';
    $add_amount = $_POST['add_money_amount'] ?? '';

    if (empty($target_id) || empty($add_amount) || !is_numeric($add_amount) || $add_amount <= 0) {
        $message = 'Jumlah uang yang ditambahkan harus berupa angka positif!';
        $message_type = 'error';
    } else {
        try {
            // Get current amount
            $stmt = $pdo->prepare("SELECT current_amount FROM targets WHERE id = ? AND user_id = ?");
            $stmt->execute([$target_id, $user_id]);
            $target = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($target) {
                $new_amount = $target['current_amount'] + $add_amount;
                // Update current amount
                $stmt = $pdo->prepare("UPDATE targets SET current_amount = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$new_amount, $target_id, $user_id]);
                $message = 'Uang berhasil ditambahkan ke target!';
                $message_type = 'success';
            } else {
                $message = 'Target tidak ditemukan!';
                $message_type = 'error';
            }
        } catch (PDOException $e) {
            $message = 'Terjadi kesalahan: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_target'])) {
    $name = $_POST['name'] ?? '';
    $target_amount = $_POST['target_amount'] ?? '';
    $current_amount = $_POST['current_amount'] ?? '';
    $target_date = $_POST['target_date'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $monthly_contribution = $_POST['monthly_contribution'] ?? '';

    // Validation
    if (empty($name) || empty($target_amount) || empty($target_date)) {
        $message = 'Nama target, jumlah target, dan tanggal target wajib diisi!';
        $message_type = 'error';
    } elseif (!is_numeric($target_amount) || $target_amount <= 0) {
        $message = 'Jumlah target harus berupa angka positif!';
        $message_type = 'error';
    } elseif (!is_numeric($current_amount) || $current_amount < 0) {
        $message = 'Jumlah saat ini harus berupa angka positif atau nol!';
        $message_type = 'error';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO targets (user_id, name, target_amount, current_amount, target_date, priority, monthly_contribution)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user_id, $name, $target_amount, $current_amount, $target_date, $priority, $monthly_contribution]);
            $message = 'Target berhasil ditambahkan!';
            $message_type = 'success';
        } catch (PDOException $e) {
            $message = 'Terjadi kesalahan: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// Fetch active targets
$stmt = $pdo->prepare("
    SELECT id, name, target_amount, current_amount, target_date, priority, monthly_contribution, created_at
    FROM targets
    WHERE user_id = ? AND status = 'active'
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$active_targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch completed targets
$stmt = $pdo->prepare("
    SELECT id, name, target_amount, current_amount, target_date, priority, created_at, updated_at
    FROM targets
    WHERE user_id = ? AND status = 'completed'
    ORDER BY updated_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$completed_targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate summary statistics
$total_targets = count($active_targets) + count($completed_targets);
$active_count = count($active_targets);
$completed_count = count($completed_targets);
$total_target_value = 0;
$average_progress = 0;

if (!empty($active_targets)) {
    foreach ($active_targets as $target) {
        $total_target_value += $target['target_amount'];
        if ($target['target_amount'] > 0) {
            $progress = ($target['current_amount'] / $target['target_amount']) * 100;
            $average_progress += $progress;
        }
    }
    $average_progress = $average_progress / count($active_targets);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kelola target keuangan Anda dengan Track'io - Tetapkan tujuan, pantau progress, dan capai impian finansial Anda.">
    <title>Target - Track'io</title>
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
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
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
                <a href="targets.php" class="nav-item nav-item-active">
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
                <a href="analytics.html" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21.21 15.89A10 10 0 1 1 8 2.83"/>
                        <path d="M22 12A10 10 0 0 0 12 2v10z"/>
                    </svg>
                    Analitik
                </a>
                <a href="targets.html" class="nav-item nav-item-active">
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
                        <h1 class="page-title">Target Keuangan</h1>
                        <p class="page-description">Tetapkan dan pantau progress tujuan keuangan Anda</p>
                    </div>
                    <button class="btn btn-primary" onclick="openAddTargetModal()" aria-label="Tambah target keuangan baru">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                        Tambah Target Baru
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
                        <span class="summary-label">Total Target</span>
                    </div>
                    <div class="summary-value"><?php echo $total_targets; ?></div>
                    <div class="summary-period"><?php echo $active_count; ?> aktif, <?php echo $completed_count; ?> tercapai</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Total Nilai Target</span>
                    </div>
                    <div class="summary-value primary"><?php echo format_currency($total_target_value); ?></div>
                    <div class="summary-period">Target yang sedang berjalan</div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Progress Rata-rata</span>
                    </div>
                    <div class="summary-value accent"><?php echo round($average_progress, 1); ?>%</div>
                    <div class="summary-period">Dari semua target aktif</div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Target Aktif</h3>
                        <p class="card-description">Target yang sedang dalam progress</p>
                    </div>
                </div>
                <div class="card-content">
                    <div class="targets-list">
                        <?php if (empty($active_targets)): ?>
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <p>Belum ada target aktif.</p>
                            <p>Klik "Tambah Target Baru" untuk membuat target pertama Anda.</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($active_targets as $target): ?>
                        <?php
                        $progress = $target['target_amount'] > 0 ? ($target['current_amount'] / $target['target_amount']) * 100 : 0;
                        $remaining = $target['target_amount'] - $target['current_amount'];
                        $target_date = new DateTime($target['target_date']);
                        $now = new DateTime();
                        $interval = $now->diff($target_date);
                        $months_remaining = ($interval->y * 12) + $interval->m;

                        // Determine priority class
                        $priority_class = '';
                        $priority_text = '';
                        switch ($target['priority']) {
                            case 'high':
                                $priority_class = 'high';
                                $priority_text = 'Prioritas Tinggi';
                                break;
                            case 'medium':
                                $priority_class = 'medium';
                                $priority_text = 'Prioritas Sedang';
                                break;
                            case 'low':
                                $priority_class = 'low';
                                $priority_text = 'Prioritas Rendah';
                                break;
                            case 'long-term':
                                $priority_class = 'long-term';
                                $priority_text = 'Jangka Panjang';
                                break;
                            default:
                                $priority_class = 'medium';
                                $priority_text = 'Prioritas Sedang';
                        }

                        // Determine icon based on target name or type
                        $icon_svg = '';
                        if (stripos($target['name'], 'darurat') !== false || stripos($target['name'], 'emergency') !== false) {
                            $icon_svg = '<circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/>';
                        } elseif (stripos($target['name'], 'liburan') !== false || stripos($target['name'], 'holiday') !== false) {
                            $icon_svg = '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>';
                        } elseif (stripos($target['name'], 'investasi') !== false || stripos($target['name'], 'saham') !== false) {
                            $icon_svg = '<polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>';
                        } else {
                            $icon_svg = '<circle cx="12" cy="12" r="10"/><path d="M9 12l2 2 4-4"/>';
                        }
                        ?>
                        <div class="target-item" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; padding: 1rem; border: 1px solid var(--border); border-radius: 0.5rem; margin-bottom: 1rem; background-color: var(--card);">
                            <div style="display: flex; flex-direction: column; gap: 1rem;">
                                <div style="display: flex; align-items: center; gap: 1rem;">
                                    <div class="target-icon primary" style="flex-shrink: 0;">
                                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <?php echo $icon_svg; ?>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="target-name" style="margin: 0; font-size: 1.25rem; font-weight: 700;"><?php echo htmlspecialchars($target['name']); ?></h3>
                                        <p class="target-amount" style="margin: 0; color: var(--muted-foreground); font-weight: 500;">Target: <?php echo format_currency($target['target_amount']); ?></p>
                                    </div>
                                </div>
                                <div class="target-actions" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                                    <span class="priority-badge <?php echo $priority_class; ?>" style="font-size: 0.75rem; padding: 0.25rem 0.5rem; border-radius: 0.25rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;"><?php echo $priority_text; ?></span>
                                    <button class="btn btn-ghost btn-sm" onclick="openEditTargetModal(<?php echo $target['id']; ?>)" aria-label="Edit target <?php echo htmlspecialchars($target['name']); ?>" style="padding: 0.25rem 0.5rem;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </button>
                                    <button class="btn btn-ghost btn-sm" onclick="openAddMoneyModal(<?php echo $target['id']; ?>)" aria-label="Tambah uang untuk target <?php echo htmlspecialchars($target['name']); ?>" style="padding: 0.25rem 0.5rem;">
                                        +
                                    </button>
                                    <a href="targets.php?delete=<?php echo $target['id']; ?>" class="btn btn-ghost btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus target ini?');" aria-label="Hapus target <?php echo htmlspecialchars($target['name']); ?>" style="padding: 0.25rem 0.5rem;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <polyline points="3,6 5,6 21,6"/>
                                            <path d="M19,6v14a2,2 0 0,1-2,2H7a2,2 0 0,1-2-2V6m3,0V4a2,2 0 0,1,2-2h4a2,2 0 0,1,2,2v2"/>
                                            <line x1="10" y1="11" x2="10" y2="17"/>
                                            <line x1="14" y1="11" x2="14" y2="17"/>
                                        </svg>
                                    </a>
                                </div>
                            </div>
                            <div style="display: flex; flex-direction: column; justify-content: space-between;">
                                <div class="target-progress" style="margin-bottom: 1rem;">
                                    <div class="progress-info" style="display: flex; justify-content: space-between; font-weight: 600; color: var(--muted-foreground); margin-bottom: 0.25rem;">
                                        <span class="progress-label">Progress</span>
                                        <span class="progress-amount"><?php echo format_currency($target['current_amount']); ?> / <?php echo format_currency($target['target_amount']); ?></span>
                                    </div>
                                    <div class="progress-bar" style="height: 1rem; border-radius: 9999px; background-color: var(--muted); overflow: hidden;">
                                        <div class="progress-fill primary" data-width="<?php echo round($progress); ?>" style="height: 100%; border-radius: 9999px; transition: width 0.3s ease;"></div>
                                    </div>
                                    <div class="progress-details" style="display: flex; justify-content: space-between; font-size: 0.75rem; font-weight: 600; color: var(--primary); margin-top: 0.25rem;">
                                        <span class="progress-percentage primary"><?php echo round($progress, 1); ?>% tercapai</span>
                                        <span class="progress-remaining">Sisa: <?php echo format_currency(max(0, $remaining)); ?></span>
                                    </div>
                                </div>
                                <div class="target-stats" style="display: flex; justify-content: space-between; gap: 1rem; font-size: 0.875rem; color: var(--muted-foreground);">
                                    <div class="target-stat" style="flex: 1;">
                                        <p class="stat-label" style="font-weight: 600; text-transform: uppercase; margin-bottom: 0.25rem;">Target Tanggal</p>
                                        <p class="stat-value" style="font-weight: 700; color: var(--card-foreground); margin: 0;"><?php echo $target_date->format('d M Y'); ?></p>
                                    </div>
                                    <div class="target-stat" style="flex: 1;">
                                        <p class="stat-label" style="font-weight: 600; text-transform: uppercase; margin-bottom: 0.25rem;">Kontribusi Bulanan</p>
                                        <p class="stat-value" style="font-weight: 700; color: var(--card-foreground); margin: 0;"><?php echo $target['monthly_contribution'] ? format_currency($target['monthly_contribution']) : '-'; ?></p>
                                    </div>
                                    <div class="target-stat" style="flex: 1;">
                                        <p class="stat-label" style="font-weight: 600; text-transform: uppercase; margin-bottom: 0.25rem;">Estimasi Selesai</p>
                                        <p class="stat-value green" style="font-weight: 700; margin: 0;">
                                            <?php
                                            if ($target['monthly_contribution'] > 0 && $remaining > 0) {
                                                $months_needed = ceil($remaining / $target['monthly_contribution']);
                                                $estimated_date = clone $now;
                                                $estimated_date->add(new DateInterval('P' . $months_needed . 'M'));
                                                echo $estimated_date->format('M Y');
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Target Tercapai</h3>
                        <p class="card-description">Target yang sudah berhasil diselesaikan</p>
                    </div>
                </div>
                <div class="card-content">
                    <div class="completed-targets">
                        <?php if (empty($completed_targets)): ?>
                        <div style="text-align: center; padding: 40px; color: #666;">
                            <p>Belum ada target yang tercapai.</p>
                            <p>Selesaikan target aktif Anda untuk melihatnya di sini.</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($completed_targets as $target): ?>
                        <div class="completed-target">
                            <div class="completed-info">
                                <div class="completed-icon">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                        <polyline points="22,4 12,14.01 9,11.01"/>
                                    </svg>
                                </div>
                                <div class="completed-details">
                                    <p class="completed-name"><?php echo htmlspecialchars($target['name']); ?></p>
                                    <p class="completed-date">Tercapai pada <?php echo date('d M Y', strtotime($target['updated_at'])); ?></p>
                                </div>
                            </div>
                            <div class="completed-amount">
                                <p class="completed-value"><?php echo format_currency($target['target_amount']); ?></p>
                                <span class="completed-badge">Selesai</span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                            </div>
                        </div>

                        <!-- Modal for adding money -->
                        <div id="addMoneyModal" class="modal">
                            <div class="modal-content">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                                    <h2 style="margin: 0;">Tambah Uang ke Target</h2>
                                    <button onclick="closeAddMoneyModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
                                </div>
                                <form method="POST" action="">
                                    <input type="hidden" name="add_money_target_id" id="add_money_target_id" value="">
                                    <div class="form-group">
                                        <label for="add_money_amount">Jumlah Uang (Rp) *</label>
                                        <input type="number" name="add_money_amount" id="add_money_amount" placeholder="0" min="1" step="0.01" required>
                                    </div>
                                    <div style="display: flex; gap: 10px; margin-top: 20px;">
                                        <button type="submit" name="add_money" class="btn btn-primary" style="flex: 1;">Tambah</button>
                                        <button type="button" onclick="closeAddMoneyModal()" class="btn btn-outline" style="flex: 1;">Batal</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

    <!-- Modal for adding target -->
    <div id="addTargetModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Tambah Target Baru</h2>
                <button onclick="closeAddTargetModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="name">Nama Target *</label>
                    <input type="text" name="name" id="name" placeholder="Contoh: Dana Darurat" required>
                </div>
                <div class="form-group">
                    <label for="target_amount">Jumlah Target (Rp) *</label>
                    <input type="number" name="target_amount" id="target_amount" placeholder="0" min="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="current_amount">Jumlah Saat Ini (Rp)</label>
                    <input type="number" name="current_amount" id="current_amount" placeholder="0" min="0" step="0.01" value="0">
                </div>
                <div class="form-group">
                    <label for="target_date">Target Tanggal *</label>
                    <input type="date" name="target_date" id="target_date" required>
                </div>
                <div class="form-group">
                    <label for="priority">Prioritas</label>
                    <select name="priority" id="priority">
                        <option value="medium">Prioritas Sedang</option>
                        <option value="high">Prioritas Tinggi</option>
                        <option value="low">Prioritas Rendah</option>
                        <option value="long-term">Jangka Panjang</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="monthly_contribution">Kontribusi Bulanan (Rp)</label>
                    <input type="number" name="monthly_contribution" id="monthly_contribution" placeholder="0" min="0" step="0.01">
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="add_target" class="btn btn-primary" style="flex: 1;">Simpan Target</button>
                    <button type="button" onclick="closeAddTargetModal()" class="btn btn-outline" style="flex: 1;">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal for editing target -->
    <div id="editTargetModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0;">Edit Target</h2>
                <button onclick="closeEditTargetModal()" style="background: none; border: none; font-size: 24px; cursor: pointer;">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="edit_id" id="edit_id" value="">
                <div class="form-group">
                    <label for="edit_name">Nama Target *</label>
                    <input type="text" name="name" id="edit_name" placeholder="Contoh: Dana Darurat" required>
                </div>
                <div class="form-group">
                    <label for="edit_target_amount">Jumlah Target (Rp) *</label>
                    <input type="number" name="target_amount" id="edit_target_amount" placeholder="0" min="1" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_current_amount">Jumlah Saat Ini (Rp)</label>
                    <input type="number" name="current_amount" id="edit_current_amount" placeholder="0" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label for="edit_target_date">Target Tanggal *</label>
                    <input type="date" name="target_date" id="edit_target_date" required>
                </div>
                <div class="form-group">
                    <label for="edit_priority">Prioritas</label>
                    <select name="priority" id="edit_priority">
                        <option value="medium">Prioritas Sedang</option>
                        <option value="high">Prioritas Tinggi</option>
                        <option value="low">Prioritas Rendah</option>
                        <option value="long-term">Jangka Panjang</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_monthly_contribution">Kontribusi Bulanan (Rp)</label>
                    <input type="number" name="monthly_contribution" id="edit_monthly_contribution" placeholder="0" min="0" step="0.01">
                </div>
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="edit_target" class="btn btn-primary" style="flex: 1;">Simpan Perubahan</button>
                    <button type="button" onclick="closeEditTargetModal()" class="btn btn-outline" style="flex: 1;">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Set progress bar widths
        document.addEventListener('DOMContentLoaded', function() {
            const progressFills = document.querySelectorAll('.progress-fill[data-width]');
            progressFills.forEach(fill => {
                const width = fill.getAttribute('data-width');
                fill.style.width = width + '%';
            });
        });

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

        // Modal functions for targets
        function openAddTargetModal() {
            const modal = document.getElementById('addTargetModal');
            modal.classList.add('show');
        }

        function closeAddTargetModal() {
            const modal = document.getElementById('addTargetModal');
            modal.classList.remove('show');
        }

        function openEditTargetModal(id) {
            // Find the target data from PHP array
            const targets = <?php echo json_encode($active_targets); ?>;
            const target = targets.find(t => t.id == id);
            if (!target) return;

            // Set form values
            document.getElementById('edit_id').value = target.id;
            document.getElementById('edit_name').value = target.name;
            document.getElementById('edit_target_amount').value = target.target_amount;
            document.getElementById('edit_current_amount').value = target.current_amount;
            document.getElementById('edit_target_date').value = target.target_date;
            document.getElementById('edit_priority').value = target.priority;
            document.getElementById('edit_monthly_contribution').value = target.monthly_contribution || '';

            // Show modal
            const modal = document.getElementById('editTargetModal');
            modal.classList.add('show');
        }

        function closeEditTargetModal() {
            const modal = document.getElementById('editTargetModal');
            modal.classList.remove('show');
        }

        // Close modals when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addTargetModal');
            const editModal = document.getElementById('editTargetModal');
            if (event.target == addModal) {
                addModal.classList.remove('show');
            }
            if (event.target == editModal) {
                editModal.classList.remove('show');
            }
        }
    </script>

    <script>
        // Modal functions for adding money
        function openAddMoneyModal(targetId) {
            document.getElementById('add_money_target_id').value = targetId;
            document.getElementById('addMoneyModal').classList.add('show');
        }

        function closeAddMoneyModal() {
            document.getElementById('addMoneyModal').classList.remove('show');
        }

        // Logout functionality
        document.querySelectorAll('.logout-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                window.location.href = 'index.php';
            });
        });
    </script>
</body>
</html>
