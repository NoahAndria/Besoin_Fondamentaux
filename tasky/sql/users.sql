CREATE DATABASE IF NOT EXISTS example
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE example;

CREATE TABLE IF NOT EXISTS roles (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label ENUM('USER', 'ADMIN') NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    role_id TINYINT UNSIGNED NOT NULL,
    CONSTRAINT chk_users_active CHECK (active IN (FALSE, TRUE)),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE=InnoDB;

START TRANSACTION;

INSERT INTO roles (label) VALUES ('USER'), ('ADMIN')
ON DUPLICATE KEY UPDATE label = roles.label;

-- Development accounts only. Re-running the script preserves existing accounts.
-- admin@example.com / Admin123!
INSERT INTO users (email, password_hash, role_id)
SELECT 'admin@example.com', '$2y$10$2RjVED0qT9BqFHfh25fRiuwC9jsICKHlL.n1eS1sVyHQ2k3CQt7rC', id
FROM roles WHERE label = 'ADMIN'
ON DUPLICATE KEY UPDATE email = users.email;

-- user@example.com / User123!
INSERT INTO users (email, password_hash, role_id)
SELECT 'user@example.com', '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq', id
FROM roles WHERE label = 'USER'
ON DUPLICATE KEY UPDATE email = users.email;

-- user2@example.com / User123!
INSERT INTO users (email, password_hash, role_id)
SELECT 'user2@example.com', '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq', id
FROM roles WHERE label = 'USER'
ON DUPLICATE KEY UPDATE email = users.email;

COMMIT;
