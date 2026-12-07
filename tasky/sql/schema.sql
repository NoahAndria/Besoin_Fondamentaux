PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- =========================
-- TABLES
-- =========================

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

CREATE TABLE IF NOT EXISTS tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS task_details (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    task_id INTEGER NOT NULL,
    description TEXT NOT NULL,
    completion_date TEXT DEFAULT NULL,
    CONSTRAINT fk_task_details_task FOREIGN KEY (task_id)
        REFERENCES tasks (id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_task_details_task ON task_details (task_id, id);

-- =========================
-- ROLES
-- =========================

INSERT INTO roles (label)
VALUES ('USER'), ('ADMIN')
ON CONFLICT (label) DO NOTHING;

-- =========================
-- DEVELOPMENT ACCOUNTS
-- =========================

-- admin@example.com / Admin123!

INSERT INTO users (email, password_hash, role_id)
SELECT
    'admin@example.com',
    '$2y$10$2RjVED0qT9BqFHfh25fRiuwC9jsICKHlL.n1eS1sVyHQ2k3CQt7rC',
    id
FROM roles WHERE label = 'ADMIN'
ON CONFLICT (email) DO NOTHING;

-- user@example.com / User123!

INSERT INTO users (email, password_hash, role_id)
SELECT
    'user@example.com',
    '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq',
    id
FROM roles WHERE label = 'USER'
ON CONFLICT (email) DO NOTHING;

-- user2@example.com / User123!

INSERT INTO users (email, password_hash, role_id)
SELECT
    'user2@example.com',
    '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq',
    id
FROM roles WHERE label = 'USER'
ON CONFLICT (email) DO NOTHING;

-- =========================
-- SAMPLE TASKS
-- =========================

INSERT INTO tasks (title) VALUES ('Set up workspace');

INSERT INTO task_details (task_id, description) VALUES
    ((SELECT MAX(id) FROM tasks), 'Buy a notebook and office supplies.'),
    ((SELECT MAX(id) FROM tasks), 'Configure the code editor.'),
    ((SELECT MAX(id) FROM tasks), 'Install the project dependencies.');

INSERT INTO tasks (title) VALUES ('Prepare project launch');

INSERT INTO task_details (task_id, description) VALUES
    ((SELECT MAX(id) FROM tasks), 'Review the project requirements.'),
    ((SELECT MAX(id) FROM tasks), 'Configure the development database.'),
    ((SELECT MAX(id) FROM tasks), 'Write a quick start guide.');

INSERT INTO tasks (title) VALUES ('Plan weekly work');

INSERT INTO task_details (task_id, description) VALUES
    ((SELECT MAX(id) FROM tasks), 'List the priorities for this week.'),
    ((SELECT MAX(id) FROM tasks), 'Schedule a team check-in.'),
    ((SELECT MAX(id) FROM tasks), 'Prepare the meeting notes.');

COMMIT;
