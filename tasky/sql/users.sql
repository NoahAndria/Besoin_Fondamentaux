PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    label TEXT NOT NULL UNIQUE CHECK (label IN ('USER', 'ADMIN'))
);

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT COLLATE NOCASE NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    active BOOLEAN NOT NULL DEFAULT TRUE,
    role_id INTEGER NOT NULL,
    CONSTRAINT chk_users_active CHECK (active IN (FALSE, TRUE)),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
);

BEGIN TRANSACTION;

INSERT INTO roles (label) VALUES ('USER'), ('ADMIN')
ON CONFLICT (label) DO NOTHING;

-- Development accounts only. Re-running the script preserves existing accounts.
-- admin@example.com / Admin123!
INSERT INTO users (email, password_hash, role_id)
SELECT 'admin@example.com', '$2y$10$2RjVED0qT9BqFHfh25fRiuwC9jsICKHlL.n1eS1sVyHQ2k3CQt7rC', id
FROM roles WHERE label = 'ADMIN'
ON CONFLICT (email) DO NOTHING;

-- user@example.com / User123!
INSERT INTO users (email, password_hash, role_id)
SELECT 'user@example.com', '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq', id
FROM roles WHERE label = 'USER'
ON CONFLICT (email) DO NOTHING;

-- user2@example.com / User123!
INSERT INTO users (email, password_hash, role_id)
SELECT 'user2@example.com', '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq', id
FROM roles WHERE label = 'USER'
ON CONFLICT (email) DO NOTHING;

COMMIT;
