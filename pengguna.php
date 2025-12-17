<?php
session_start();
include 'config.php';

// --- AUTHENTICATION ---
// Check if user is logged in and is an admin. If not, redirect to login page.
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// --- DATA FETCHING AND PAGINATION ---
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// --- SEARCH AND FILTER ---
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$role = isset($_GET['role']) ? $_GET['role'] : '';

// Build the WHERE clause for the SQL query based on search and filter parameters
$where = [];
$params = [];
if ($search) {
    $where[] = "(first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}
if ($status) {
    $where[] = "status = :status";
    $params[':status'] = $status;
}
if ($role) {
    $where[] = "role = :role";
    $params[':role'] = $role;
}

$where_clause = '';
if (count($where) > 0) {
    $where_clause = 'WHERE ' . implode(' AND ', $where);
}

// Fetch users from the database
$sql = "SELECT * FROM users $where_clause LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get the total number of users for pagination
$sql_total = "SELECT COUNT(*) as total FROM users $where_clause";
$stmt_total = $pdo->prepare($sql_total);
foreach ($params as $key => $value) {
    $stmt_total->bindValue($key, $value);
}
$stmt_total->execute();
$total_users = $stmt_total->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_users / $limit);

// --- SUMMARY DATA ---
// Fetch summary data for the cards
$sql_total_users = "SELECT COUNT(*) as total FROM users";
$total_users_count = $pdo->query($sql_total_users)->fetch(PDO::FETCH_ASSOC)['total'];

$sql_active_users = "SELECT COUNT(*) as total FROM users WHERE status = 'active'";
$active_users_count = $pdo->query($sql_active_users)->fetch(PDO::FETCH_ASSOC)['total'];

$sql_new_users = "SELECT COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
$new_users_count = $pdo->query($sql_new_users)->fetch(PDO::FETCH_ASSOC)['total'];

// --- CRUD OPERATIONS ---
// Handle Create, Update, and Delete operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Create a new user
    if (isset($_POST['create_user'])) {
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];

        $sql = "INSERT INTO users (first_name, last_name, email, password_hash, role) VALUES (:first_name, :last_name, :email, :password, :role)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':first_name' => $first_name, ':last_name' => $last_name, ':email' => $email, ':password' => $password, ':role' => $role]);
        log_activity($_SESSION['user_id'], "Created new user: $first_name $last_name");
        header('Location: pengguna.php');
        exit();
    }

    // Update an existing user
    if (isset($_POST['update_user'])) {
        $id = $_POST['id'];
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $status = $_POST['status'];

        $sql = "UPDATE users SET first_name = :first_name, last_name = :last_name, email = :email, role = :role, status = :status WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':first_name' => $first_name, ':last_name' => $last_name, ':email' => $email, ':role' => $role, ':status' => $status, ':id' => $id]);
        log_activity($_SESSION['user_id'], "Updated user: $first_name $last_name");
        header('Location: pengguna.php');
        exit();
    }

    // Delete a user
    if (isset($_POST['delete_user'])) {
        $id = $_POST['id'];
        $sql = "DELETE FROM users WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        log_activity($_SESSION['user_id'], "Deleted user with id: $id");
        header('Location: pengguna.php');
        exit();
    }
}

// --- HELPER FUNCTIONS ---
// Function to log user activity
function log_activity($user_id, $action) {
    global $pdo;
    $sql = "INSERT INTO activity_logs (user_id, action) VALUES (:user_id, :action)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':user_id' => $user_id, ':action' => $action]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Track'io Admin</title>
    <link rel="icon" type="image/x-icon" href="/uploads/logo.png">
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
                <a href="admin.php" class="nav-item">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9,22 9,12 15,12 15,22"/>
                    </svg>
                    Dashboard
                </a>
                <a href="pengguna.php" class="nav-item nav-item-active">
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
                <a href="logout.php" class="sidebar-action logout-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16,17 21,12 16,7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    Keluar
                </a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="dashboard-main">
        <div class="dashboard-content">
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-header-content">
                    <div>
                        <h1 class="page-title">Manajemen Pengguna</h1>
                        <p class="page-description">Kelola semua akun pengguna, pantau aktivitas, dan atur izin akses</p>
                    </div>
                    <div class="page-actions">
                        <button class="btn btn-primary btn-sm" onclick="openModal('createUserModal')">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                            Tambah Pengguna
                        </button>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="summary-grid">
                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Total Pengguna</span>
                    </div>
                    <div class="summary-value primary"><?php echo $total_users_count; ?></div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Pengguna Aktif</span>
                    </div>
                    <div class="summary-value green"><?php echo $active_users_count; ?></div>
                </div>

                <div class="summary-card">
                    <div class="summary-header">
                        <span class="summary-label">Pengguna Baru (Bulan Ini)</span>
                    </div>
                    <div class="summary-value accent"><?php echo $new_users_count; ?></div>
                </div>
            </div>

            <!-- Filters and Search -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <h3 class="card-title">Daftar Pengguna</h3>
                        <p class="card-description">Cari dan kelola semua pengguna sistem</p>
                    </div>
                </div>
                <div class="card-content">
                    <form method="get" action="pengguna.php">
                        <div class="filters-container">
                            <div class="search-container">
                                <div class="search-input">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="search-icon">
                                        <circle cx="11" cy="11" r="8"/>
                                        <path d="M21 21l-4.35-4.35"/>
                                    </svg>
                                    <input type="text" name="search" placeholder="Cari berdasarkan nama atau email..." class="form-input" value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                            </div>

                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="active" <?php if ($status === 'active') echo 'selected'; ?>>Aktif</option>
                                <option value="suspended" <?php if ($status === 'suspended') echo 'selected'; ?>>Suspended</option>
                                <option value="inactive" <?php if ($status === 'inactive') echo 'selected'; ?>>Tidak Aktif</option>
                            </select>

                            <select name="role" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua Role</option>
                                <option value="admin" <?php if ($role === 'admin') echo 'selected'; ?>>Admin</option>
                                <option value="user" <?php if ($role === 'user') echo 'selected'; ?>>User</option>
                                <option value="premium" <?php if ($role === 'premium') echo 'selected'; ?>>Premium</option>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        </div>
                    </form>

                    <!-- User List -->
                    <div class="user-list">
                        <?php foreach ($users as $user): ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <div class="user-avatar primary"><?php echo strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)); ?></div>
                                    <div class="user-details">
                                        <p class="user-name"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                                        <p class="user-email"><?php echo htmlspecialchars($user['email']); ?></p>
                                        <p class="user-role"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></p>
                                    </div>
                                </div>
                                <div class="user-actions">
                                    <span class="status-badge <?php echo htmlspecialchars($user['status']); ?>"><?php echo ucfirst(htmlspecialchars($user['status'])); ?></span>
                                    <button class="btn btn-ghost btn-sm" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                        </svg>
                                    </button>
                                    <button class="btn btn-ghost btn-sm" onclick="openDeleteModal(<?php echo $user['id']; ?>)">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="12" cy="12" r="10"/>
                                            <line x1="15" y1="9" x2="9" y2="15"/>
                                            <line x1="9" y1="9" x2="15" y2="15"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <div class="pagination">
                        <div class="pagination-info">
                            Menampilkan <?php echo count($users); ?> dari <?php echo $total_users; ?> pengguna
                        </div>
                        <div class="pagination-controls">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo htmlspecialchars($search); ?>&status=<?php echo htmlspecialchars($status); ?>&role=<?php echo htmlspecialchars($role); ?>" class="btn btn-outline btn-sm">Sebelumnya</a>
                            <?php endif; ?>
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo htmlspecialchars($search); ?>&status=<?php echo htmlspecialchars($status); ?>&role=<?php echo htmlspecialchars($role); ?>" class="btn btn-outline btn-sm">Selanjutnya</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div id="createUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('createUserModal')">&times;</span>
            <h2>Tambah Pengguna Baru</h2>
            <form method="post" action="pengguna.php">
                <input type="hidden" name="create_user">
                <div class="form-group">
                    <label for="first_name">Nama Depan</label>
                    <input type="text" name="first_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="last_name">Nama Belakang</label>
                    <input type="text" name="last_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="role">Role</label>
                    <select name="role" class="form-select">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            <h2>Edit Pengguna</h2>
            <form method="post" action="pengguna.php">
                <input type="hidden" name="update_user">
                <input type="hidden" name="id" id="editUserId">
                <div class="form-group">
                    <label for="editFirstName">Nama Depan</label>
                    <input type="text" name="first_name" id="editFirstName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="editLastName">Nama Belakang</label>
                    <input type="text" name="last_name" id="editLastName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="editEmail">Email</label>
                    <input type="email" name="email" id="editEmail" class="form-input" required>
                </div>
                <div class="form-group">
                    <label for="editRole">Role</label>
                    <select name="role" id="editRole" class="form-select">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                        <option value="premium">Premium</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editStatus">Status</label>
                    <select name="status" id="editStatus" class="form-select">
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div id="deleteUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('deleteUserModal')">&times;</span>
            <h2>Hapus Pengguna</h2>
            <p>Apakah Anda yakin ingin menghapus pengguna ini?</p>
            <form method="post" action="pengguna.php">
                <input type="hidden" name="delete_user">
                <input type="hidden" name="id" id="deleteUserId">
                <button type="submit" class="btn btn-danger">Hapus</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('deleteUserModal')">Batal</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function openEditModal(user) {
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editFirstName').value = user.first_name;
            document.getElementById('editLastName').value = user.last_name;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editRole').value = user.role;
            document.getElementById('editStatus').value = user.status;
            openModal('editUserModal');
        }

        function openDeleteModal(id) {
            document.getElementById('deleteUserId').value = id;
            openModal('deleteUserModal');
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                closeModal(event.target.id);
            }
        }
    </script>
</body>
</html>
