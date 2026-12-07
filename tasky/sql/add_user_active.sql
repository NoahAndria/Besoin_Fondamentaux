-- Legacy SQLite databases only; users.sql and tasky.db already include this column.

ALTER TABLE users
    ADD COLUMN active BOOLEAN NOT NULL DEFAULT TRUE CHECK (active IN (FALSE, TRUE));
