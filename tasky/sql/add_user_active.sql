USE example;

ALTER TABLE users
    ADD COLUMN active BOOLEAN NOT NULL DEFAULT TRUE,
    ADD CONSTRAINT chk_users_active CHECK (active IN (FALSE, TRUE));
