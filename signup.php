<?php
session_start();
require_once 'config.php';
require_once 'activity_log.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName = trim($_POST['lastName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $agreeTerms = isset($_POST['agreeTerms']);

    if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($confirmPassword)) {
        $error = 'Harap isi semua field yang diperlukan.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Password dan konfirmasi password tidak cocok.';
    } elseif (!$agreeTerms) {
        $error = 'Harap setujui syarat dan ketentuan.';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email sudah terdaftar.';
            } else {
                // Hash password
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                // Insert new user
                $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'user', 'active')");
                $stmt->execute([$firstName, $lastName, $email, $passwordHash]);

                $userId = $pdo->lastInsertId();

                // Log the new user registration activity
                logActivity($pdo, 'user_registered', 'Pengguna baru terdaftar', $email);

                // Start session
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $firstName . ' ' . $lastName;
                $_SESSION['user_role'] = 'user';
                $_SESSION['user_email'] = $email;

                $success = 'Akun berhasil dibuat! Mengalihkan ke dashboard...';
                header('Location: dashboard.php');
                exit;
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Track'io</title>
    <link rel="icon" type="image/x-icon" href="/uploads/logo.png">
    <link rel="stylesheet" href="css/styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Auth Container -->
    <div class="auth-container">
        <div class="signup-content">
            <div class="signup-grid">
                <!-- Left Side - Benefits -->
                <div class="signup-benefits">
                    <div class="benefits-header">
                        <div class="logo">
                            <div class="logo-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 3v18h18"/>
                                    <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                                </svg>
                            </div>
                            <span class="logo-text">Track'io</span>
                        </div>
                        <h1 class="benefits-title">Mulai Perjalanan Finansial Anda</h1>
                        <p class="benefits-description">
                            Bergabung dengan 100,000+ pengguna yang sudah merasakan kemudahan mengelola keuangan
                        </p>
                    </div>

                    <!-- Benefits List -->
                    <div class="benefits-list">
                        <div class="benefit-item">
                            <div class="benefit-icon benefit-icon-primary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 6L9 17l-5-5"/>
                                </svg>
                            </div>
                            <div class="benefit-content">
                                <h3 class="benefit-title">Pencatatan Otomatis</h3>
                                <p class="benefit-description">Catat transaksi dengan mudah dan kategorisasi otomatis</p>
                            </div>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon benefit-icon-accent">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 6L9 17l-5-5"/>
                                </svg>
                            </div>
                            <div class="benefit-content">
                                <h3 class="benefit-title">Analisis Mendalam</h3>
                                <p class="benefit-description">Dapatkan insight keuangan dengan grafik interaktif</p>
                            </div>
                        </div>

                        <div class="benefit-item">
                            <div class="benefit-icon benefit-icon-primary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 6L9 17l-5-5"/>
                                </svg>
                            </div>
                            <div class="benefit-content">
                                <h3 class="benefit-title">Keamanan Terjamin</h3>
                                <p class="benefit-description">Data dilindungi dengan enkripsi tingkat bank</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Side - Signup Form -->
                <div class="signup-form-container">
                    <!-- Mobile Header -->
                    <div class="mobile-header">
                        <a href="index.php" class="back-link">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M19 12H5"/>
                                <path d="M12 19l-7-7 7-7"/>
                            </svg>
                            <span>Kembali ke Beranda</span>
                        </a>

                        <div class="logo">
                            <div class="logo-icon">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M3 3v18h18"/>
                                    <path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"/>
                                </svg>
                            </div>
                            <span class="logo-text">Track'io</span>
                        </div>
                    </div>

                    <!-- Desktop Back Link -->
                    <a href="index.php" class="desktop-back-link">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 12H5"/>
                            <path d="M12 19l-7-7 7-7"/>
                        </svg>
                        <span>Kembali ke Beranda</span>
                    </a>

                    <!-- Auth Card -->
                    <div class="auth-card">
                        <div class="card-header">
                            <h1 class="card-title">Buat Akun Baru</h1>
                            <p class="card-description">Daftar sekarang dan mulai mengelola keuangan Anda dengan lebih baik</p>
                        </div>
                        
                        <!-- Card Content -->
                        <div class="card-content">
                            <?php if ($error): ?>
                                <div class="notification notification-error"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>
                            <?php if ($success): ?>
                                <div class="notification notification-success"><?php echo htmlspecialchars($success); ?></div>
                            <?php endif; ?>
                            <form id="signupForm" class="auth-form" method="post" action="">
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="firstName" class="form-label">Nama Depan</label>
                                        <input
                                            type="text"
                                            id="firstName"
                                            name="firstName"
                                            class="form-input"
                                            placeholder="John"
                                            value="<?php echo htmlspecialchars($_POST['firstName'] ?? ''); ?>"
                                            required
                                        >
                                    </div>
                                    <div class="form-group">
                                        <label for="lastName" class="form-label">Nama Belakang</label>
                                        <input
                                            type="text"
                                            id="lastName"
                                            name="lastName"
                                            class="form-input"
                                            placeholder="Doe"
                                            value="<?php echo htmlspecialchars($_POST['lastName'] ?? ''); ?>"
                                            required
                                        >
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="email" class="form-label">Email</label>
                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="form-input"
                                        placeholder="nama@email.com"
                                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="password" class="form-label">Password</label>
                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        class="form-input"
                                        placeholder="Minimal 8 karakter"
                                        required
                                        minlength="8"
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="confirmPassword" class="form-label">Konfirmasi Password</label>
                                    <input
                                        type="password"
                                        id="confirmPassword"
                                        name="confirmPassword"
                                        class="form-input"
                                        placeholder="Ulangi password Anda"
                                        required
                                    >
                                </div>

                                <div class="terms-group">
                                    <label class="checkbox-label">
                                        <input type="checkbox" class="checkbox" id="agreeTerms" name="agreeTerms" required>
                                        <span>
                                            Saya setuju dengan
                                            <a href="#" class="auth-link">Syarat & Ketentuan</a>
                                            dan
                                            <a href="#" class="auth-link">Kebijakan Privasi</a>
                                        </span>
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary btn-full">Daftar Sekarang</button>
                            </form>

                            <div class="auth-footer">
                                Sudah punya akun?
                                <a href="login.php" class="auth-link">Masuk di sini</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Signup Script -->
    <script>
        // Optional: Add client-side validation if needed
        document.getElementById('signupForm').addEventListener('submit', function(e) {
            const firstName = document.getElementById('firstName').value;
            const lastName = document.getElementById('lastName').value;
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const agreeTerms = document.getElementById('agreeTerms').checked;

            if (!firstName || !lastName || !email || !password || !confirmPassword) {
                e.preventDefault();
                showNotification('Harap isi semua field yang diperlukan.', 'error');
                return;
            }

            if (password !== confirmPassword) {
                e.preventDefault();
                showNotification('Password dan konfirmasi password tidak cocok.', 'error');
                return;
            }

            if (password.length < 8) {
                e.preventDefault();
                showNotification('Password minimal 8 karakter.', 'error');
                return;
            }

            if (!agreeTerms) {
                e.preventDefault();
                showNotification('Harap setujui syarat dan ketentuan.', 'error');
                return;
            }
        });

        function showNotification(message, type = 'info') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `notification notification-${type}`;
            notification.textContent = message;

            // Add to page
            document.body.appendChild(notification);

            // Remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
    </script>

    <style>
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem;
            border-radius: 0.5rem;
            color: white;
            font-weight: 500;
            z-index: 1000;
            animation: slideIn 0.3s ease-out;
        }

        .notification-error {
            background-color: #dc2626;
        }

        .notification-success {
            background-color: #16a34a;
        }

        .notification-info {
            background-color: #2563eb;
        }

        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</body>
</html>
