PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS task_details (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    task_id INTEGER NOT NULL,
    description TEXT NOT NULL,
    completion_date TEXT DEFAULT NULL,
    CONSTRAINT fk_task_details_task FOREIGN KEY (task_id) REFERENCES tasks (id)
);

CREATE INDEX IF NOT EXISTS idx_task_details_task ON task_details (task_id, id);

-- shortcut: demo rows are appended on each import, separate schema and seeds before repeated imports.
BEGIN TRANSACTION;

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
