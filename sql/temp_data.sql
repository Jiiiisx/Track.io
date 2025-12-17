USE track;

-- Insert dummy users
INSERT INTO `users` (`first_name`, `last_name`, `email`, `password_hash`, `role`, `status`) VALUES
('Admin', 'User', 'admin@track.io', '$2y$10$DgeI4n6.FL.N/mtve.flh.uA4j/VTOPvYq1b.A2s9zB/6A.r.uG2a', 'admin', 'active'),
('Premium', 'User', 'premium@track.io', '$2y$10$DgeI4n6.FL.N/mtve.flh.uA4j/VTOPvYq1b.A2s9zB/6A.r.uG2a', 'premium', 'active'),
('Normal', 'User', 'user@track.io', '$2y$10$DgeI4n6.FL.N/mtve.flh.uA4j/VTOPvYq1b.A2s9zB/6A.r.uG2a', 'user', 'active');

-- Transactions table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description VARCHAR(255),
    date DATETIME NOT NULL,
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_type (type),
    INDEX idx_category (category),
    INDEX idx_date (date)
);

-- Insert dummy transactions
INSERT INTO `transactions` (`user_id`, `type`, `amount`, `category`, `description`, `date`, `payment_method`) VALUES
(1, 'income', 5000.00, 'Salary', 'Monthly salary', '2025-08-01 10:00:00', 'Bank Transfer'),
(1, 'expense', 1500.00, 'Rent', 'Apartment rent', '2025-08-02 12:00:00', 'Direct Debit'),
(2, 'income', 7500.00, 'Freelance', 'Project payment', '2025-08-05 15:00:00', 'PayPal'),
(2, 'expense', 200.00, 'Groceries', 'Weekly groceries', '2025-08-06 18:00:00', 'Credit Card'),
(3, 'expense', 50.00, 'Transport', 'Public transport', '2025-08-10 08:30:00', 'Cash');

-- Targets table
CREATE TABLE targets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    target_amount DECIMAL(15,2) NOT NULL,
    current_amount DECIMAL(15,2) DEFAULT 0,
    target_date DATE NOT NULL,
    priority ENUM('high', 'medium', 'low', 'long-term') DEFAULT 'medium',
    monthly_contribution DECIMAL(15,2),
    status ENUM('active', 'completed') DEFAULT 'active',    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status),
    INDEX idx_target_date (target_date)
);

-- Insert dummy targets
INSERT INTO `targets` (`user_id`, `name`, `target_amount`, `current_amount`, `target_date`, `priority`, `monthly_contribution`) VALUES
(1, 'New Laptop', 1500.00, 500.00, '2026-01-15', 'high', 100.00),
(2, 'Vacation', 3000.00, 1000.00, '2026-06-30', 'medium', 200.00);

-- Optional: Categories table for dynamic categories (if needed for future expansion)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type (type)
);

-- Optional: User sessions table for session management
CREATE TABLE user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_session_token (session_token),
    INDEX idx_expires_at (expires_at)
);
