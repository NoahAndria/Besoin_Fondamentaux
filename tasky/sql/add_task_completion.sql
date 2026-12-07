-- Existing databases only; fresh schemas already include this column and index.
BEGIN TRANSACTION;
ALTER TABLE task_details ADD COLUMN completion_date TEXT DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_task_details_task ON task_details (task_id, id);
COMMIT;
