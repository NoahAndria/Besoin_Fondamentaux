CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY,
    action_code TEXT NOT NULL,
    acteur_id INTEGER,
    cible_type TEXT,
    cible_id INTEGER,
    date_action TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);