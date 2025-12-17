<?php
session_start();
require_once 'config.php';
require_once 'activity_log.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Handle User CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        try {
            if ($_POST['action'] === 'create_user') {
                // Create user
                $first_name = $_POST['first_name'] ?? '';
                $last_name = $_POST['last_name'] ?? '';
                $email = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'user';
                $status = $_POST['status'] ?? 'active';

                if ($first_name && $last_name && $email && $password) {
                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$first_name, $last_name, $email, $password_hash, $role, $status]);
                    $success_message = "User created successfully.";

                    // Log the activity
                    logActivity($pdo, 'user_created', 'Pengguna baru dibuat oleh admin', $email);
                } else {
                    $error_message = "Please fill in all required fields for creating a user.";
                }
            } elseif ($_POST['action'] === 'update_user') {
                // Update user
                $user_id = $_POST['user_id'] ?? 0;
                $first_name = $_POST['first_name'] ?? '';
                $last_name = $_POST['last_name'] ?? '';
                $email = $_POST['email'] ?? '';
                $role = $_POST['role'] ?? 'user';
                $status = $_POST['status'] ?? 'active';

                if ($user_id && $first_name && $last_name && $email) {
                    $stmt = $pdo->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, status = ? WHERE id = ?");
                    $stmt->execute([$first_name, $last_name, $email, $role, $status, $user_id]);
                    $success_message = "User updated successfully.";

                    // Log the activity
                    logActivity($pdo, 'user_updated', 'Pengguna diperbarui oleh admin', $email);
                } else {
                    $error_message = "Please fill in all required fields for updating a user.";
                }
            } elseif ($_POST['action'] === 'delete_user') {
                // Delete user
                $user_id = $_POST['user_id'] ?? 0;
                if ($user_id) {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    $success_message = "User deleted successfully.";

                    // Log the activity
                    logActivity($pdo, 'user_deleted', 'Pengguna dihapus oleh admin', '');
                } else {
                    $error_message = "Invalid user ID for deletion.";
                }
            } elseif ($_POST['action'] === 'create_transaction') {
                // Create transaction
                $user_id = $_POST['user_id'] ?? 0;
                $type = $_POST['type'] ?? '';
                $amount = $_POST['amount'] ?? 0;
                $category = $_POST['category'] ?? '';
                $description = $_POST['description'] ?? '';
                $date = $_POST['date'] ?? '';
                $payment_method = $_POST['payment_method'] ?? '';

                if ($user_id && $type && $amount && $category && $date) {
                    $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, category, description, date, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$user_id, $type, $amount, $category, $description, $date, $payment_method]);
                    $success_message = "Transaction created successfully.";

                    // Log the activity
                    logActivity($pdo, 'transaction_created', 'Transaksi baru dibuat oleh admin', '');
                } else {
                    $error_message = "Please fill in all required fields for creating a transaction.";
                }
            } elseif ($_POST['action'] === 'update_transaction') {
                // Update transaction
                $transaction_id = $_POST['transaction_id'] ?? 0;
                $user_id = $_POST['user_id'] ?? 0;
                $type = $_POST['type'] ?? '';
                $amount = $_POST['amount'] ?? 0;
                $category = $_POST['category'] ?? '';
                $description = $_POST['description'] ?? '';
                $date = $_POST['date'] ?? '';
                $payment_method = $_POST['payment_method'] ?? '';

                if ($transaction_id && $user_id && $type && $amount && $category && $date) {
                    $stmt = $pdo->prepare("UPDATE transactions SET user_id = ?, type = ?, amount = ?, category = ?, description = ?, date = ?, payment_method = ? WHERE id = ?");
                    $stmt->execute([$user_id, $type, $amount, $category, $description, $date, $payment_method, $transaction_id]);
                    $success_message = "Transaction updated successfully.";

                    // Log the activity
                    logActivity($pdo, 'transaction_updated', 'Transaksi diperbarui oleh admin', '');
                } else {
                    $error_message = "Please fill in all required fields for updating a transaction.";
                }
            } elseif ($_POST['action'] === 'delete_transaction') {
                // Delete transaction
                $transaction_id = $_POST['transaction_id'] ?? 0;
                if ($transaction_id) {
                    $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ?");
                    $stmt->execute([$transaction_id]);
                    $success_message = "Transaction deleted successfully.";

                    // Log the activity
                    logActivity($pdo, 'transaction_deleted', 'Transaksi dihapus oleh admin', '');
                } else {
                    $error_message = "Invalid transaction ID for deletion.";
                }
            }
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    }
}

// Format currency function
function format_currency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

// Get admin statistics
try {
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $total_users = $stmt->fetch(PDO::FETCH_ASSOC)['total_users'];

    // Active users
    $stmt = $pdo->query("SELECT COUNT(*) as active_users FROM users WHERE status = 'active'");
    $active_users = $stmt->fetch(PDO::FETCH_ASSOC)['active_users'];

    // Total transactions
    $stmt = $pdo->query("SELECT COUNT(*) as total_transactions FROM transactions");
    $total_transactions = $stmt->fetch(PDO::FETCH_ASSOC)['total_transactions'];

    // Total revenue (sum of all transaction amounts)
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total_revenue FROM transactions WHERE type = 'income'");
    $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total_revenue'];

    // Monthly statistics
    $current_month = date('m');
    $current_year = date('Y');

    // Monthly transactions
    $stmt = $pdo->prepare("SELECT COUNT(*) as monthly_transactions FROM transactions WHERE MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->execute([$current_month, $current_year]);
    $monthly_transactions = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_transactions'];

    // Monthly revenue
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as monthly_revenue FROM transactions WHERE type = 'income' AND MONTH(date) = ? AND YEAR(date) = ?");
    $stmt->execute([$current_month, $current_year]);
    $monthly_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['monthly_revenue'];

    // Recent users (last 5)
    $stmt = $pdo->query("SELECT id, first_name, last_name, email, status, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Recent transactions (last 5)
    $stmt = $pdo->query("
        SELECT t.id, t.type, t.amount, t.category, t.date, u.first_name, u.last_name
        FROM transactions t
        JOIN users u ON t.user_id = u.id
        ORDER BY t.date DESC LIMIT 5
    ");
    $recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // System status (simulated)
    $server_uptime = '99.9%';
    $db_performance = '85%';
    $api_response_time = '120ms';
    $storage_usage = '68%';

} catch (PDOException $e) {
    // Handle database errors
    $error_message = "Database error: " . $e->getMessage();
}

// Handle GET request for fetching user data (for AJAX)
if (isset($_GET['get_user'])) {
    $user_id = (int)$_GET['get_user'];
    try {
        $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, role, status FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'User not found']);
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle GET request for fetching transaction data (for AJAX)
if (isset($_GET['get_transaction'])) {
    $transaction_id = (int)$_GET['get_transaction'];
    try {
        $stmt = $pdo->prepare("SELECT id, user_id, type, amount, category, description, date, payment_method FROM transactions WHERE id = ?");
        $stmt->execute([$transaction_id]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($transaction) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'transaction' => $transaction]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Transaction not found']);
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle POST request for creating a target
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_target') {
    $user_id = $_POST['user_id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $target_amount = $_POST['target_amount'] ?? 0;
    $current_amount = $_POST['current_amount'] ?? 0;
    $target_date = $_POST['target_date'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $monthly_contribution = $_POST['monthly_contribution'] ?? 0;
    $status = $_POST['status'] ?? '';

    if ($user_id && $name && $target_amount && $target_date && $priority) {
        try {
            $stmt = $pdo->prepare("INSERT INTO targets (user_id, name, target_amount, current_amount, target_date, priority, monthly_contribution, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $target_amount, $current_amount, $target_date, $priority, $monthly_contribution, $status]);
            $success_message = "Target created successfully.";
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Please fill in all required fields for creating a target.";
    }
}

// Handle POST request for updating a target
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_target') {
    $target_id = $_POST['target_id'] ?? 0;
    $user_id = $_POST['user_id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $target_amount = $_POST['target_amount'] ?? 0;
    $current_amount = $_POST['current_amount'] ?? 0;
    $target_date = $_POST['target_date'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $monthly_contribution = $_POST['monthly_contribution'] ?? 0;
    $status = $_POST['status'] ?? '';

    if ($target_id && $user_id && $name && $target_amount && $target_date && $priority) {
        try {
            $stmt = $pdo->prepare("UPDATE targets SET user_id = ?, name = ?, target_amount = ?, current_amount = ?, target_date = ?, priority = ?, monthly_contribution = ?, status = ? WHERE id = ?");
            $stmt->execute([$user_id, $name, $target_amount, $current_amount, $target_date, $priority, $monthly_contribution, $status, $target_id]);
            $success_message = "Target updated successfully.";
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Please fill in all required fields for updating a target.";
    }
}

// Handle POST request for deleting a target
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_target') {
    $target_id = $_POST['target_id'] ?? 0;
    if ($target_id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM targets WHERE id = ?");
            $stmt->execute([$target_id]);
            $success_message = "Target deleted successfully.";
        } catch (PDOException $e) {
            $error_message = "Database error: " . $e->getMessage();
        }
    } else {
        $error_message = "Invalid target ID for deletion.";
    }
}

// Handle GET request for fetching target data (for AJAX)
if (isset($_GET['get_target'])) {
    $target_id = (int)$_GET['get_target'];
    try {
        $stmt = $pdo->prepare("SELECT id, user_id, name, target_amount, current_amount, target_date, priority, monthly_contribution, status FROM targets WHERE id = ?");
        $stmt->execute([$target_id]);
        $target = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($target) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'target' => $target]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Target not found']);
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// Handle GET request for fetching transaction data (for AJAX)
if (isset($_GET['get_transaction'])) {
    $transaction_id = (int)$_GET['get_transaction'];
    try {
        $stmt = $pdo->prepare("SELECT id, user_id, type, amount, category, description, date, payment_method FROM transactions WHERE id = ?");
        $stmt->execute([$transaction_id]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($transaction) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'transaction' => $transaction]);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Transaction not found']);
        }
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/uploads/logo.png">
    <title>Admin Dashboard - Track'io</title>
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Desktop Sidebar -->
    <aside class="dashboard-sidebar">
        <div class="sidebar-content">
            <!-- Logo -->
            <div class="sidebar-header">
                <div class="logo">
                    <div class="logo-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 3v18h18"/>
                            <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                        </svg>
                    </div>
                    <span class="logo-text">Track'io Admin</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <a href="admin.php" class="nav-item nav-item-active">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="pengguna.php" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Pengguna
                </a>
            </nav>

            <div class="sidebar-footer">
                <button class="sidebar-action">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    Notifikasi
                    <span class="notification-badge">5</span>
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
                <span class="logo-text">Track'io Admin</span>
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
                <a href="admin.html" class="nav-item nav-item-active">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="#" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                    Pengguna
                </a>
            </nav>

            <div class="mobile-actions">
                <button class="sidebar-action">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                    </svg>
                    Notifikasi
                    <span class="notification-badge">5</span>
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
        <div class="admin-layout">
            <div class="admin-content">
                <div class="welcome-section">
                    <h1 class="welcome-title">Dashboard Admin</h1>
                    <p class="welcome-description">Kelola platform Track'io dan pantau aktivitas pengguna</p>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Total Pengguna</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>
                        <div class="stat-value primary"><?php echo number_format($total_users); ?></div>
                        <div class="stat-change">Total pengguna terdaftar</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Pengguna Aktif</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon green">
                                <polyline points="22,7 13.5,15.5 8.5,10.5 2,17"/>
                                <polyline points="16,7 22,7 22,13"/>
                            </svg>
                        </div>
                        <div class="stat-value green"><?php echo number_format($active_users); ?></div>
                        <div class="stat-change"><?php echo $total_users > 0 ? round(($active_users / $total_users) * 100, 1) : 0; ?>% dari total pengguna</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Total Transaksi</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon accent">
                                <line x1="12" y1="1" x2="12" y2="23"/>
                                <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                            </svg>
                        </div>
                        <div class="stat-value accent"><?php echo number_format($total_transactions); ?></div>
                        <div class="stat-change"><?php echo number_format($monthly_transactions); ?> bulan ini</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Total Revenue</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="stat-icon green">
                                <polyline points="22,12 18,12 15,21 9,3 6,12 2,12"/>
                            </svg>
                        </div>
                        <div class="stat-value green"><?php echo format_currency($total_revenue); ?></div>
                        <div class="stat-change"><?php echo format_currency($monthly_revenue); ?> bulan ini</div>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($success_message)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
                <?php endif; ?>
                <?php if (isset($error_message)): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
                <?php endif; ?>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Manajemen Pengguna</h3>
                            <p class="card-description">Kelola akun pengguna dan aktivitas mereka</p>
                        </div>
                        <div class="admin-actions">
                            <button class="btn btn-primary btn-sm" onclick="showCreateUserModal()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                                Tambah Pengguna
                            </button>
                            <button class="btn btn-outline btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="22,3 2,3 10,12.46 10,19 14,21 14,12.46 22,3"/>
                                </svg>
                                Filter
                            </button>
                            <button class="btn btn-outline btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7,10 12,15 17,10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                Export
                            </button>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="search-container">
                            <div class="search-input">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="search-icon">
                                    <circle cx="11" cy="11" r="8"/>
                                    <path d="M21 21l-4.35-4.35"/>
                                </svg>
                                <input type="text" placeholder="Cari pengguna..." class="form-input" id="userSearch">
                            </div>
                        </div>

                        <div class="user-table-container">
                            <table class="user-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Dibuat</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get all users for management
                                    try {
                                        $stmt = $pdo->query("SELECT id, first_name, last_name, email, role, status, created_at FROM users ORDER BY created_at DESC");
                                        $all_users = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        if (!empty($all_users)):
                                            foreach ($all_users as $user):
                                    ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="role-badge <?php echo $user['role']; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $user['status'] === 'active' ? 'active' : 'suspended'; ?>">
                                                <?php echo $user['status'] === 'active' ? 'Aktif' : 'Suspended'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                        <td class="action-buttons">
                                            <button class="btn btn-ghost btn-sm" onclick="viewUserDetails(<?php echo $user['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </button>
                                            <button class="btn btn-ghost btn-sm" onclick="editUser(<?php echo $user['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                            </button>
                                            <button class="btn btn-ghost btn-sm btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>')">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M3 6h18"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php
                                            endforeach;
                                        else:
                                    ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                                            Belum ada pengguna terdaftar.
                                        </td>
                                    </tr>
                                    <?php
                                        endif;
                                    } catch (PDOException $e) {
                                        echo '<tr><td colspan="7" style="text-align: center; color: #d32f2f;">Error loading users: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Manajemen Transaksi</h3>
                            <p class="card-description">Kelola transaksi pengguna dan aktivitas keuangan</p>
                        </div>
                        <div class="admin-actions">
                            <button class="btn btn-primary btn-sm" onclick="showCreateTransactionModal()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                                Tambah Transaksi
                            </button>
                            <button class="btn btn-outline btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="22,3 2,3 10,12.46 10,19 14,21 14,12.46 22,3"/>
                                </svg>
                                Filter
                            </button>
                            <button class="btn btn-outline btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7,10 12,15 17,10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                Export
                            </button>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="search-container">
                            <div class="search-input">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="search-icon">
                                    <circle cx="11" cy="11" r="8"/>
                                    <path d="M21 21l-4.35-4.35"/>
                                </svg>
                                <input type="text" placeholder="Cari transaksi..." class="form-input" id="transactionSearch">
                            </div>
                        </div>

                        <div class="transaction-table-container">
                            <table class="transaction-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pengguna</th>
                                        <th>Tipe</th>
                                        <th>Jumlah</th>
                                        <th>Kategori</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get all transactions for management
                                    try {
                                        $stmt = $pdo->query("
                                            SELECT t.id, t.type, t.amount, t.category, t.date, u.first_name, u.last_name
                                            FROM transactions t
                                            JOIN users u ON t.user_id = u.id
                                            ORDER BY t.date DESC
                                        ");
                                        $all_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        if (!empty($all_transactions)):
                                            foreach ($all_transactions as $transaction):
                                    ?>
                                    <tr>
                                        <td><?php echo $transaction['id']; ?></td>
                                        <td><?php echo htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']); ?></td>
                                        <td>
                                            <span class="type-badge <?php echo $transaction['type']; ?>">
                                                <?php echo ucfirst($transaction['type']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo format_currency($transaction['amount']); ?></td>
                                        <td><?php echo htmlspecialchars($transaction['category']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($transaction['date'])); ?></td>
                                        <td class="action-buttons">
                                            <button class="btn btn-ghost btn-sm" onclick="viewTransactionDetails(<?php echo $transaction['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </button>
                                            <button class="btn btn-ghost btn-sm" onclick="editTransaction(<?php echo $transaction['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                            </button>
                                            <button class="btn btn-ghost btn-sm btn-danger" onclick="deleteTransaction(<?php echo $transaction['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M3 6h18"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php
                                            endforeach;
                                        else:
                                    ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 40px; color: #666;">
                                            Belum ada transaksi terdaftar.
                                        </td>
                                    </tr>
                                    <?php
                                        endif;
                                    } catch (PDOException $e) {
                                        echo '<tr><td colspan="7" style="text-align: center; color: #d32f2f;">Error loading transactions: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Manajemen Target</h3>
                            <p class="card-description">Kelola target keuangan pengguna</p>
                        </div>
                        <div class="admin-actions">
                            <button class="btn btn-primary btn-sm" onclick="showCreateTargetModal()">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M12 5v14M5 12h14"/>
                                </svg>
                                Tambah Target
                            </button>
                            <button class="btn btn-outline btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <polygon points="22,3 2,3 10,12.46 10,19 14,21 14,12.46 22,3"/>
                                </svg>
                                Filter
                            </button>
                            <button class="btn btn-outline btn-sm">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                    <polyline points="7,10 12,15 17,10"/>
                                    <line x1="12" y1="15" x2="12" y2="3"/>
                                </svg>
                                Export
                            </button>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="search-container">
                            <div class="search-input">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="search-icon">
                                    <circle cx="11" cy="11" r="8"/>
                                    <path d="M21 21l-4.35-4.35"/>
                                </svg>
                                <input type="text" placeholder="Cari target..." class="form-input" id="targetSearch">
                            </div>
                        </div>

                        <div class="target-table-container">
                            <table class="target-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pengguna</th>
                                        <th>Nama Target</th>
                                        <th>Target Amount</th>
                                        <th>Current Amount</th>
                                        <th>Progress</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Get all targets for management
                                    try {
                                        $stmt = $pdo->query("
                                            SELECT t.id, t.name, t.target_amount, t.current_amount, t.target_date, t.priority, t.status, u.first_name, u.last_name
                                            FROM targets t
                                            JOIN users u ON t.user_id = u.id
                                            ORDER BY t.target_date DESC
                                        ");
                                        $all_targets = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                        if (!empty($all_targets)):
                                            foreach ($all_targets as $target):
                                                $progress = $target['target_amount'] > 0 ? ($target['current_amount'] / $target['target_amount']) * 100 : 0;
                                    ?>
                                    <tr>
                                        <td><?php echo $target['id']; ?></td>
                                        <td><?php echo htmlspecialchars($target['first_name'] . ' ' . $target['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($target['name']); ?></td>
                                        <td><?php echo format_currency($target['target_amount']); ?></td>
                                        <td><?php echo format_currency($target['current_amount']); ?></td>
                                        <td>
                                            <div class="progress-bar">
                                                <div class="progress-fill" style="width: <?php echo min($progress, 100); ?>%"></div>
                                                <span class="progress-text"><?php echo round($progress, 1); ?>%</span>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $target['status']; ?>">
                                                <?php echo ucfirst($target['status']); ?>
                                            </span>
                                        </td>
                                        <td class="action-buttons">
                                            <button class="btn btn-ghost btn-sm" onclick="viewTargetDetails(<?php echo $target['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                    <circle cx="12" cy="12" r="3"/>
                                                </svg>
                                            </button>
                                            <button class="btn btn-ghost btn-sm" onclick="editTarget(<?php echo $target['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                                </svg>
                                            </button>
                                            <button class="btn btn-ghost btn-sm btn-danger" onclick="deleteTarget(<?php echo $target['id']; ?>)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M3 6h18"/>
                                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php
                                            endforeach;
                                        else:
                                    ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 40px; color: #666;">
                                            Belum ada target terdaftar.
                                        </td>
                                    </tr>
                                    <?php
                                        endif;
                                    } catch (PDOException $e) {
                                        echo '<tr><td colspan="8" style="text-align: center; color: #d32f2f;">Error loading targets: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Analitik Sistem</h3>
                            <p class="card-description">Performa dan penggunaan platform</p>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="analytics-grid">
                            <div class="analytics-item">
                                <p class="analytics-label">Server Uptime</p>
                                <div class="analytics-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill green" data-width="99.9"></div>
                                    </div>
                                    <span class="analytics-value green">99.9%</span>
                                </div>
                            </div>

                            <div class="analytics-item">
                                <p class="analytics-label">Database Performance</p>
                                <div class="analytics-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill primary" data-width="85"></div>
                                    </div>
                                    <span class="analytics-value primary">85%</span>
                                </div>
                            </div>

                            <div class="analytics-item">
                                <p class="analytics-label">API Response Time</p>
                                <div class="analytics-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill accent" data-width="92"></div>
                                    </div>
                                    <span class="analytics-value accent">120ms</span>
                                </div>
                            </div>

                            <div class="analytics-item">
                                <p class="analytics-label">Storage Usage</p>
                                <div class="analytics-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill orange" data-width="68"></div>
                                    </div>
                                    <span class="analytics-value orange">68%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="admin-sidebar">
                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Aksi Cepat</h3>
                            <p class="card-description">Tindakan admin yang sering digunakan</p>
                        </div>
                    </div>
                    <div class="card-content">
<div class="quick-actions-vertical">
    <button class="btn btn-primary btn-full" onclick="showCreateUserModal()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Tambah Pengguna Baru
    </button>
    <button class="btn btn-outline btn-full" onclick="exportData()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
            <polyline points="7,10 12,15 17,10"/>
            <line x1="12" y1="15" x2="12" y2="3"/>
        </svg>
        Export Data
    </button>
    <button class="btn btn-outline btn-full" onclick="showSystemSettingsModal()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1 1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>
        </svg>
        Pengaturan Sistem
    </button>
</div>

<script>
    function exportData() {
        // Export users data as CSV
        fetch('pengguna.php') // Assuming pengguna.php returns user data in JSON
            .then(response => response.json())
            .then(data => {
                if (!Array.isArray(data)) {
                    alert('Data pengguna tidak tersedia untuk diekspor.');
                    return;
                }
                let csvContent = "data:text/csv;charset=utf-8,";
                csvContent += "ID,Nama Depan,Nama Belakang,Email,Role,Status\n";
                data.forEach(user => {
                    const row = [
                        user.id,
                        user.first_name,
                        user.last_name,
                        user.email,
                        user.role,
                        user.status
                    ].map(field => `"${field}"`).join(",");
                    csvContent += row + "\n";
                });
                const encodedUri = encodeURI(csvContent);
                const link = document.createElement("a");
                link.setAttribute("href", encodedUri);
                link.setAttribute("download", "users_export.csv");
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            })
            .catch(error => {
                alert('Gagal mengekspor data: ' + error.message);
            });
    }

    function showSystemSettingsModal() {
        // Show a simple alert or create a modal for system settings
        alert('Fitur Pengaturan Sistem belum tersedia.');
    }
</script>
                    </div>
                </div>

                <?php
                // Fetch recent activities from activity_logs table
                try {
                    $stmt = $pdo->query("SELECT activity_type, description, user_email, created_at FROM activity_logs ORDER BY created_at DESC LIMIT 10");
                    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    $activities = [];
                }

                // Function to map activity_type to color class
                function activityDotColor($type) {
                    switch (strtolower($type)) {
                        case 'user_registered':
                            return 'green';
                        case 'backup_completed':
                            return 'primary';
                        case 'system_update':
                            return 'accent';
                        case 'account_suspended':
                            return 'red';
                        default:
                            return 'gray';
                    }
                }

                // Function to get time ago string
                function timeAgo($datetime) {
                    $time = strtotime($datetime);
                    $diff = time() - $time;

                    if ($diff < 60) {
                        return $diff . ' detik lalu';
                    } elseif ($diff < 3600) {
                        return floor($diff / 60) . ' menit lalu';
                    } elseif ($diff < 86400) {
                        return floor($diff / 3600) . ' jam lalu';
                    } else {
                        return floor($diff / 86400) . ' hari lalu';
                    }
                }
                ?>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Aktivitas Terbaru</h3>
                            <p class="card-description">Log aktivitas sistem</p>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="activity-list">
                            <?php if (!empty($activities)): ?>
                                <?php foreach ($activities as $activity): ?>
                                    <div class="activity-item">
                                        <div class="activity-dot <?php echo activityDotColor($activity['activity_type']); ?>"></div>
                                        <div class="activity-content">
                                            <p class="activity-title"><?php echo htmlspecialchars($activity['description']); ?></p>
                                            <p class="activity-time">
                                                <?php
                                                echo htmlspecialchars($activity['user_email'] ?? '');
                                                if (!empty($activity['user_email'])) {
                                                    echo ' - ';
                                                }
                                                echo timeAgo($activity['created_at']);
                                                ?>
                                            </p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p>Tidak ada aktivitas terbaru.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <div>
                            <h3 class="card-title">Status Sistem</h3>
                            <p class="card-description">Kondisi infrastruktur saat ini</p>
                        </div>
                    </div>
                    <div class="card-content">
                        <div class="status-list">
                            <div class="status-item">
                                <span class="status-name">Web Server</span>
                                <span class="status-badge online">Online</span>
                            </div>
                            <div class="status-item">
                                <span class="status-name">Database</span>
                                <span class="status-badge online">Online</span>
                            </div>
                            <div class="status-item">
                                <span class="status-name">API Gateway</span>
                                <span class="status-badge online">Online</span>
                            </div>
                            <div class="status-item">
                                <span class="status-name">Payment Service</span>
                                <span class="status-badge maintenance">Maintenance</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transaction Modals -->
    <!-- Create Transaction Modal -->
    <div id="createTransactionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Transaksi Baru</h3>
                <button class="modal-close" onclick="closeModal('createTransactionModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_transaction">
                <div class="form-group">
                    <label for="transaction_user_id">Pengguna</label>
                    <select id="transaction_user_id" name="user_id" class="form-input" required>
                        <option value="">Pilih Pengguna</option>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT id, first_name, last_name FROM users ORDER BY first_name");
                            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($users as $user) {
                                echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</option>';
                            }
                        } catch (PDOException $e) {
                            echo '<option value="">Error loading users</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="transaction_type">Tipe</label>
                    <select id="transaction_type" name="type" class="form-input" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="transaction_amount">Jumlah</label>
                    <input type="number" id="transaction_amount" name="amount" class="form-input" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="transaction_category">Kategori</label>
                    <input type="text" id="transaction_category" name="category" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="transaction_description">Deskripsi</label>
                    <textarea id="transaction_description" name="description" class="form-input" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="transaction_date">Tanggal</label>
                    <input type="datetime-local" id="transaction_date" name="date" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="transaction_payment_method">Metode Pembayaran</label>
                    <input type="text" id="transaction_payment_method" name="payment_method" class="form-input">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('createTransactionModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Transaksi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Transaction Modal -->
    <div id="editTransactionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Transaksi</h3>
                <button class="modal-close" onclick="closeModal('editTransactionModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_transaction">
                <input type="hidden" id="edit_transaction_id" name="transaction_id">
                <div class="form-group">
                    <label for="edit_transaction_user_id">Pengguna</label>
                    <select id="edit_transaction_user_id" name="user_id" class="form-input" required>
                        <option value="">Pilih Pengguna</option>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT id, first_name, last_name FROM users ORDER BY first_name");
                            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($users as $user) {
                                echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</option>';
                            }
                        } catch (PDOException $e) {
                            echo '<option value="">Error loading users</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_transaction_type">Tipe</label>
                    <select id="edit_transaction_type" name="type" class="form-input" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_transaction_amount">Jumlah</label>
                    <input type="number" id="edit_transaction_amount" name="amount" class="form-input" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_transaction_category">Kategori</label>
                    <input type="text" id="edit_transaction_category" name="category" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_transaction_description">Deskripsi</label>
                    <textarea id="edit_transaction_description" name="description" class="form-input" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_transaction_date">Tanggal</label>
                    <input type="datetime-local" id="edit_transaction_date" name="date" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_transaction_payment_method">Metode Pembayaran</label>
                    <input type="text" id="edit_transaction_payment_method" name="payment_method" class="form-input">
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editTransactionModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Transaksi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Transaction Modal -->
    <div id="deleteTransactionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Hapus Transaksi</h3>
                <button class="modal-close" onclick="closeModal('deleteTransactionModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus transaksi ini?</p>
                <p class="warning-text">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete_transaction">
                <input type="hidden" id="delete_transaction_id" name="transaction_id">
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteTransactionModal')">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Transaksi</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Target Modals -->
    <!-- Create Target Modal -->
    <div id="createTargetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Tambah Target Baru</h3>
                <button class="modal-close" onclick="closeModal('createTargetModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_target">
                <div class="form-group">
                    <label for="target_user_id">Pengguna</label>
                    <select id="target_user_id" name="user_id" class="form-input" required>
                        <option value="">Pilih Pengguna</option>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT id, first_name, last_name FROM users ORDER BY first_name");
                            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($users as $user) {
                                echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</option>';
                            }
                        } catch (PDOException $e) {
                            echo '<option value="">Error loading users</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="target_name">Nama Target</label>
                    <input type="text" id="target_name" name="name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="target_amount">Target Amount</label>
                    <input type="number" id="target_amount" name="target_amount" class="form-input" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="current_amount">Current Amount</label>
                    <input type="number" id="current_amount" name="current_amount" class="form-input" step="0.01" value="0">
                </div>
                <div class="form-group">
                    <label for="target_date">Target Date</label>
                    <input type="date" id="target_date" name="target_date" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="target_priority">Priority</label>
                    <select id="target_priority" name="priority" class="form-input" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="monthly_contribution">Monthly Contribution</label>
                    <input type="number" id="monthly_contribution" name="monthly_contribution" class="form-input" step="0.01">
                </div>
                <div class="form-group">
                    <label for="target_status">Status</label>
                    <select id="target_status" name="status" class="form-input" required>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="paused">Paused</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('createTargetModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Target</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Target Modal -->
    <div id="editTargetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Target</h3>
                <button class="modal-close" onclick="closeModal('editTargetModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_target">
                <input type="hidden" id="edit_target_id" name="target_id">
                <div class="form-group">
                    <label for="edit_target_user_id">Pengguna</label>
                    <select id="edit_target_user_id" name="user_id" class="form-input" required>
                        <option value="">Pilih Pengguna</option>
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT id, first_name, last_name FROM users ORDER BY first_name");
                            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($users as $user) {
                                echo '<option value="' . $user['id'] . '">' . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . '</option>';
                            }
                        } catch (PDOException $e) {
                            echo '<option value="">Error loading users</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_target_name">Nama Target</label>
                    <input type="text" id="edit_target_name" name="name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_target_amount">Target Amount</label>
                    <input type="number" id="edit_target_amount" name="target_amount" class="form-input" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_current_amount">Current Amount</label>
                    <input type="number" id="edit_current_amount" name="current_amount" class="form-input" step="0.01" required>
                </div>
                <div class="form-group">
                    <label for="edit_target_date">Target Date</label>
                    <input type="date" id="edit_target_date" name="target_date" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_target_priority">Priority</label>
                    <select id="edit_target_priority" name="priority" class="form-input" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_monthly_contribution">Monthly Contribution</label>
                    <input type="number" id="edit_monthly_contribution" name="monthly_contribution" class="form-input" step="0.01">
                </div>
                <div class="form-group">
                    <label for="edit_target_status">Status</label>
                    <select id="edit_target_status" name="status" class="form-input" required>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                        <option value="paused">Paused</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editTargetModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Target</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Target Modal -->
    <div id="deleteTargetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Hapus Target</h3>
                <button class="modal-close" onclick="closeModal('deleteTargetModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus target ini?</p>
                <p class="warning-text">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete_target">
                <input type="hidden" id="delete_target_id" name="target_id">
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteTargetModal')">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Target</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modals for CRUD operations -->
<!-- Create User Modal -->
<div id="createUserModal" class="modal" style="font-family: 'Inter', sans-serif; overflow-y: auto;">
    <div class="modal-content" style="max-width: 480px; padding: 24px; border-radius: 12px; box-shadow: 0 8px 24px rgba(0,0,0,0.15); max-height: 90vh; overflow-y: auto;">
        <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="font-weight: 600; font-size: 1.5rem; color: #222;">Tambah Pengguna Baru</h3>
            <button class="modal-close" onclick="closeModal('createUserModal')" style="background: none; border: none; font-size: 1.5rem; cursor: pointer; color: #666;">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="create_user">
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="first_name" style="display: block; margin-bottom: 6px; font-weight: 500; color: #444;">Nama Depan</label>
                <input type="text" id="first_name" name="first_name" class="form-input" required style="width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s ease;">
            </div>
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="last_name" style="display: block; margin-bottom: 6px; font-weight: 500; color: #444;">Nama Belakang</label>
                <input type="text" id="last_name" name="last_name" class="form-input" required style="width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s ease;">
            </div>
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="email" style="display: block; margin-bottom: 6px; font-weight: 500; color: #444;">Email</label>
                <input type="email" id="email" name="email" class="form-input" required style="width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s ease;">
            </div>
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="password" style="display: block; margin-bottom: 6px; font-weight: 500; color: #444;">Password</label>
                <input type="password" id="password" name="password" class="form-input" required style="width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s ease;">
            </div>
            <div class="form-group" style="margin-bottom: 16px;">
                <label for="role" style="display: block; margin-bottom: 6px; font-weight: 500; color: #444;">Role</label>
                <select id="role" name="role" class="form-input" required style="width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; background-color: #fff; transition: border-color 0.3s ease;">
                    <option value="user">User</option>
                    <option value="premium">Premium</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom: 24px;">
                <label for="status" style="display: block; margin-bottom: 6px; font-weight: 500; color: #444;">Status</label>
                <select id="status" name="status" class="form-input" required style="width: 100%; padding: 10px 14px; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; background-color: #fff; transition: border-color 0.3s ease;">
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="modal-actions" style="display: flex; justify-content: flex-end; gap: 12px;">
                <button type="button" class="btn btn-outline" onclick="closeModal('createUserModal')" style="padding: 8px 16px; border-radius: 8px; border: 1px solid #ccc; background-color: #fff; color: #444; font-weight: 500; cursor: pointer; transition: background-color 0.3s ease;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding: 8px 20px; border-radius: 8px; background-color: #2563eb; color: #fff; font-weight: 600; cursor: pointer; transition: background-color 0.3s ease;">Tambah Pengguna</button>
            </div>
        </form>
    </div>
</div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Pengguna</h3>
                <button class="modal-close" onclick="closeModal('editUserModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" id="edit_user_id" name="user_id">
                <div class="form-group">
                    <label for="edit_first_name">Nama Depan</label>
                    <input type="text" id="edit_first_name" name="first_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_last_name">Nama Belakang</label>
                    <input type="text" id="edit_last_name" name="last_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="email" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="edit_role">Role</label>
                    <select id="edit_role" name="role" class="form-input" required>
                        <option value="user">User</option>
                        <option value="premium">Premium</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status" class="form-input" required>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('editUserModal')">Batal</button>
                    <button type="submit" class="btn btn-primary">Update Pengguna</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div id="deleteUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Hapus Pengguna</h3>
                <button class="modal-close" onclick="closeModal('deleteUserModal')">&times;</button>
            </div>
            <div class="modal-body">
                <p>Apakah Anda yakin ingin menghapus pengguna <strong id="delete_user_name"></strong>?</p>
                <p class="warning-text">Tindakan ini tidak dapat dibatalkan.</p>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" id="delete_user_id" name="user_id">
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" onclick="closeModal('deleteUserModal')">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Pengguna</button>
                </div>
            </form>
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
        });

        // Logout functionality
        document.querySelectorAll('.logout-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                window.location.href = 'index.php';
            });
        });

        // Modal functions
        function showCreateUserModal() {
            document.getElementById('createUserModal').style.display = 'block';
        }

        function showCreateTransactionModal() {
            document.getElementById('createTransactionModal').style.display = 'block';
        }

        function showCreateTargetModal() {
            document.getElementById('createTargetModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function editUser(userId) {
            // Fetch user data and populate edit modal
            fetch(`admin.php?get_user=${userId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_user_id').value = data.user.id;
                        document.getElementById('edit_first_name').value = data.user.first_name;
                        document.getElementById('edit_last_name').value = data.user.last_name;
                        document.getElementById('edit_email').value = data.user.email;
                        document.getElementById('edit_role').value = data.user.role;
                        document.getElementById('edit_status').value = data.user.status;
                        document.getElementById('editUserModal').style.display = 'block';
                    } else {
                        alert('Error loading user data: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        }

        function editTransaction(transactionId) {
            // Fetch transaction data and populate edit modal
            fetch(`admin.php?get_transaction=${transactionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_transaction_id').value = data.transaction.id;
                        document.getElementById('edit_transaction_user_id').value = data.transaction.user_id;
                        document.getElementById('edit_transaction_type').value = data.transaction.type;
                        document.getElementById('edit_transaction_amount').value = data.transaction.amount;
                        document.getElementById('edit_transaction_category').value = data.transaction.category;
                        document.getElementById('edit_transaction_description').value = data.transaction.description;
                        // Convert datetime string to input datetime-local format
                        const dt = new Date(data.transaction.date);
                        const localDatetime = dt.toISOString().slice(0,16);
                        document.getElementById('edit_transaction_date').value = localDatetime;
                        document.getElementById('edit_transaction_payment_method').value = data.transaction.payment_method;
                        document.getElementById('editTransactionModal').style.display = 'block';
                    } else {
                        alert('Error loading transaction data: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        }

        function deleteUser(userId, userName) {
            document.getElementById('delete_user_id').value = userId;
            document.getElementById('delete_user_name').textContent = userName;
            document.getElementById('deleteUserModal').style.display = 'block';
        }

        function deleteTransaction(transactionId) {
            document.getElementById('delete_transaction_id').value = transactionId;
            document.getElementById('deleteTransactionModal').style.display = 'block';
        }

        function viewUserDetails(userId) {
            // For now, just show an alert. You can implement a detailed view modal later
            alert('View user details for user ID: ' + userId);
        }

        function viewTransactionDetails(transactionId) {
            // For now, just show an alert. You can implement a detailed view modal later
            alert('View transaction details for transaction ID: ' + transactionId);
        }

        function editTarget(targetId) {
            // Fetch target data and populate edit modal
            fetch(`admin.php?get_target=${targetId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_target_id').value = data.target.id;
                        document.getElementById('edit_target_user_id').value = data.target.user_id;
                        document.getElementById('edit_target_name').value = data.target.name;
                        document.getElementById('edit_target_amount').value = data.target.target_amount;
                        document.getElementById('edit_current_amount').value = data.target.current_amount;
                        document.getElementById('edit_target_date').value = data.target.target_date;
                        document.getElementById('edit_target_priority').value = data.target.priority;
                        document.getElementById('edit_monthly_contribution').value = data.target.monthly_contribution;
                        document.getElementById('edit_target_status').value = data.target.status;
                        document.getElementById('editTargetModal').style.display = 'block';
                    } else {
                        alert('Error loading target data: ' + data.message);
                    }
                })
                .catch(error => {
                    alert('Error: ' + error.message);
                });
        }

        function deleteTarget(targetId) {
            document.getElementById('delete_target_id').value = targetId;
            document.getElementById('deleteTargetModal').style.display = 'block';
        }

        function viewTargetDetails(targetId) {
            // For now, just show an alert. You can implement a detailed view modal later
            alert('View target details for target ID: ' + targetId);
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>
