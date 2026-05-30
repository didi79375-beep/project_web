-- ============================================================
-- Insurance Quote & Policy Management Platform
-- Database Schema — MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS insurance_platform
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE insurance_platform;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120)  NOT NULL,
    email         VARCHAR(180)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    phone         VARCHAR(20)   DEFAULT NULL,
    address       TEXT          DEFAULT NULL,
    role          ENUM('admin','client') NOT NULL DEFAULT 'client',
    is_active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role  (role)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: insurance_offers
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS insurance_offers (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120)  NOT NULL,
    description     TEXT          DEFAULT NULL,
    base_price      DECIMAL(10,2) NOT NULL,
    coverage_type   ENUM('basic','comprehensive','all_risk') NOT NULL,
    max_vehicle_age INT           NOT NULL DEFAULT 20,
    is_active       TINYINT(1)    NOT NULL DEFAULT 1,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_coverage (coverage_type),
    INDEX idx_active   (is_active)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: quotes
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS quotes (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           INT UNSIGNED NOT NULL,
    offer_id          INT UNSIGNED NOT NULL,
    -- Vehicle info
    vehicle_make      VARCHAR(80)   NOT NULL,
    vehicle_model     VARCHAR(80)   NOT NULL,
    vehicle_year      YEAR          NOT NULL,
    vehicle_value     DECIMAL(12,2) NOT NULL,
    vehicle_vin       VARCHAR(50)   DEFAULT NULL,
    -- Driver info
    driver_age        TINYINT UNSIGNED NOT NULL,
    driver_license    VARCHAR(50)   NOT NULL,
    driver_experience TINYINT UNSIGNED NOT NULL DEFAULT 1,
    -- Coverage
    coverage_type     ENUM('basic','comprehensive','all_risk') NOT NULL,
    -- Calculated result
    calculated_premium DECIMAL(10,2) NOT NULL,
    status            ENUM('pending','accepted','rejected','subscribed') NOT NULL DEFAULT 'pending',
    notes             TEXT          DEFAULT NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)  REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (offer_id) REFERENCES insurance_offers(id) ON DELETE RESTRICT,
    INDEX idx_user   (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: policies
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS policies (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    quote_id INT UNSIGNED NOT NULL UNIQUE,
    contract_ref VARCHAR(20) UNIQUE NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('pending_payment', 'active', 'expired', 'cancelled') NOT NULL DEFAULT 'pending_payment',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (quote_id) REFERENCES quotes(id) ON DELETE CASCADE,
    INDEX idx_user   (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: documents
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS documents (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    policy_id        INT UNSIGNED DEFAULT NULL,
    doc_type         ENUM('id_card','driver_license','vehicle_registration','vehicle_photo','other') NOT NULL,
    original_name    VARCHAR(255) NOT NULL,
    stored_name      VARCHAR(255) NOT NULL UNIQUE,
    file_path        VARCHAR(500) NOT NULL,
    file_size        INT UNSIGNED NOT NULL,
    mime_type        VARCHAR(100) NOT NULL,
    validation_status ENUM('pending','validated','rejected') NOT NULL DEFAULT 'pending',
    admin_note       TEXT         DEFAULT NULL,
    uploaded_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    validated_at     DATETIME     DEFAULT NULL,
    FOREIGN KEY (user_id)         REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (policy_id)       REFERENCES policies(id) ON DELETE SET NULL,
    INDEX idx_user       (user_id),
    INDEX idx_validation (validation_status)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Table: payments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    policy_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('credit_card', 'debit_card', 'bank_transfer', 'paypal') NOT NULL,
    transaction_ref VARCHAR(32) UNIQUE NOT NULL,
    status ENUM('completed', 'failed', 'pending', 'refunded') DEFAULT 'completed',
    card_last4 CHAR(4) DEFAULT NULL,
    paid_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (policy_id) REFERENCES policies(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Default admin user  (password: Admin@1234)
INSERT INTO users (full_name, email, password_hash, phone, role) VALUES
('Platform Admin', 'admin@insurance.com',
 '$2y$12$6KqHxSp5zHYs5jFaGlEJaeRO8A2oFlK3EJvX3QRQIbW1cFZ0yQ6Re',
 '+213500000000', 'admin');

-- Demo client user  (password: Client@1234)
INSERT INTO users (full_name, email, password_hash, phone, role) VALUES
('Ahmed Benali', 'client@insurance.com',
 '$2y$12$3W8e8Bv7l2kPfz1eJ8UjnOlFuMrwKxTHVXZ1V8CxBqFdDV2fvD0Ou',
 '+213661234567', 'client');

-- Insurance offers
INSERT INTO insurance_offers (name, description, base_price, coverage_type, max_vehicle_age) VALUES
('Basic Shield',
 'Essential third-party liability coverage. Covers damage caused to third parties.',
 12000.00, 'basic', 25),

('Comprehensive Plus',
 'Full coverage including collision, theft, fire, and natural disasters.',
 24000.00, 'comprehensive', 15),

('All-Risk Elite',
 'Maximum protection: all Comprehensive Plus benefits plus personal accident, glass breakage, and roadside assistance.',
 38000.00, 'all_risk', 10);
