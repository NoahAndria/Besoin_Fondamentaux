-- Run against an initialized database; each import adds one task with 35 subtasks.
PRAGMA foreign_keys = ON;
BEGIN TRANSACTION;

INSERT INTO tasks (title) VALUES ('Pagination test (35 subtasks)');

WITH RECURSIVE numbers(n) AS (
    SELECT 1
    UNION ALL
    SELECT n + 1 FROM numbers WHERE n < 35
)
INSERT INTO task_details (task_id, description)
SELECT (SELECT MAX(id) FROM tasks), 'Subtask ' || n FROM numbers ORDER BY n;

COMMIT;
