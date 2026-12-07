USE example;

CREATE TABLE IF NOT EXISTS tasks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS task_details (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    task_id BIGINT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    CONSTRAINT fk_task_details_task FOREIGN KEY (task_id) REFERENCES tasks (id)
) ENGINE=InnoDB;

-- shortcut: demo rows are appended on each import, separate schema and seeds before repeated imports.
START TRANSACTION;

INSERT INTO tasks (title) VALUES ('Set up workspace');
SET @workspace_task_id = LAST_INSERT_ID();
INSERT INTO task_details (task_id, description) VALUES
    (@workspace_task_id, 'Buy a notebook and office supplies.'),
    (@workspace_task_id, 'Configure the code editor.'),
    (@workspace_task_id, 'Install the project dependencies.');

INSERT INTO tasks (title) VALUES ('Prepare project launch');
SET @launch_task_id = LAST_INSERT_ID();
INSERT INTO task_details (task_id, description) VALUES
    (@launch_task_id, 'Review the project requirements.'),
    (@launch_task_id, 'Configure the development database.'),
    (@launch_task_id, 'Write a quick start guide.');

INSERT INTO tasks (title) VALUES ('Plan weekly work');
SET @weekly_task_id = LAST_INSERT_ID();
INSERT INTO task_details (task_id, description) VALUES
    (@weekly_task_id, 'List the priorities for this week.'),
    (@weekly_task_id, 'Schedule a team check-in.'),
    (@weekly_task_id, 'Prepare the meeting notes.');

COMMIT;
