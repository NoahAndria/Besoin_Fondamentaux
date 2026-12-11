PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

ALTER TABLE client ADD COLUMN mail TEXT COLLATE NOCASE DEFAULT NULL;
CREATE UNIQUE INDEX idx_client_mail ON client (mail);

UPDATE client SET mail = 'client1@example.com' WHERE id = 1 AND nom = 'Client Démo A' AND tel = '0300000001';
UPDATE client SET mail = 'client2@example.com' WHERE id = 2 AND nom = 'Client Démo B' AND tel = '0300000002';
UPDATE client SET mail = 'client3@example.com' WHERE id = 3 AND nom = 'Client Démo C' AND tel = '0300000003';

CREATE TABLE password_reset_token (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES client(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL
);

CREATE INDEX idx_password_reset_token_user ON password_reset_token (user_id);

COMMIT;
