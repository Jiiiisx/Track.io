<?php
require_once 'config.php';

try {
    // Check if admin already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
    $stmt->execute();
    $existingAdmin = $stmt->fetch();

    if ($existingAdmin) {
        echo "Admin user already exists.<br>";
        echo "Admin ID: " . $existingAdmin['id'] . "<br>";
        exit;
    }

    // Create admin user
    $firstName = 'Admin';
    $lastName = 'Trackio';
    $email = 'admin@trackio.com';
    $password = 'admin123'; // Change this to a secure password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'admin', 'active')");
    $stmt->execute([$firstName, $lastName, $email, $passwordHash]);

    $adminId = $pdo->lastInsertId();

    echo "Admin user created successfully!<br>";
    echo "Admin ID: $adminId<br>";
    echo "Email: $email<br>";
    echo "Password: $password<br>";
    echo "<strong>Important:</strong> Please change the password after first login.<br>";
    echo "<br><a href='login.php'>Go to Login</a>";

} catch (PDOException $e) {
    echo "Error creating admin user: " . $e->getMessage();
}
?>
