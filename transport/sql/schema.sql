-- Schéma complet pour une nouvelle base SQLite.
-- Les colonnes deleted_at stockent la date de suppression en UTC et valent NULL pour les lignes actives.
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

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY,
    action_code TEXT NOT NULL,
    acteur_id INTEGER,
    cible_type TEXT,
    cible_id INTEGER,
    date_action TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

CREATE TABLE IF NOT EXISTS tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    deleted_at TEXT DEFAULT NULL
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

-- SERVICE BUS

CREATE TABLE client (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL,
    tel TEXT NOT NULL UNIQUE,
    mdp_hash TEXT NOT NULL,
    mail TEXT COLLATE NOCASE DEFAULT NULL
);

CREATE UNIQUE INDEX idx_client_mail ON client (mail);

CREATE TABLE password_reset_token (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES client(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL
);

CREATE INDEX idx_password_reset_token_user ON password_reset_token (user_id);

CREATE TABLE marque (
    id INTEGER PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE categorie (
    id INTEGER PRIMARY KEY,
    label TEXT NOT NULL UNIQUE
);

CREATE TABLE circuit (
    id INTEGER PRIMARY KEY,
    label TEXT NOT NULL,
    duree_estimee_minutes INTEGER NOT NULL
        CHECK (typeof(duree_estimee_minutes) = 'integer' AND duree_estimee_minutes > 0),
    prix_ar INTEGER NOT NULL
        CHECK (typeof(prix_ar) = 'integer' AND prix_ar >= 0),
    deleted_at TEXT DEFAULT NULL,
    UNIQUE (label)
);

CREATE TABLE vehicule (
    id INTEGER PRIMARY KEY,
    immatriculation TEXT NOT NULL COLLATE NOCASE UNIQUE,
    id_marque INTEGER NOT NULL REFERENCES marque(id),
    id_categorie INTEGER NOT NULL REFERENCES categorie(id),
    wifi INTEGER NOT NULL DEFAULT 0 CHECK (wifi IN (0, 1)),
    disponible INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1)),
    nombre_places INTEGER CHECK (nombre_places IS NULL OR (typeof(nombre_places) = 'integer' AND nombre_places > 0)),
    deleted_at TEXT DEFAULT NULL
);

CREATE TABLE circuit_vehicule (
    id INTEGER PRIMARY KEY,
    id_vehicule INTEGER NOT NULL REFERENCES vehicule(id),
    id_circuit INTEGER NOT NULL REFERENCES circuit(id),
    -- Date et heure du départ à Madagascar.
    depart TEXT NOT NULL CHECK (datetime(depart, '+0 seconds') IS depart),
    UNIQUE (id_vehicule, id_circuit, depart)
);

CREATE TABLE reservation (
    id INTEGER PRIMARY KEY,
    id_reserveur INTEGER NOT NULL REFERENCES client(id),
    id_depart INTEGER NOT NULL REFERENCES circuit_vehicule(id),
    nombre_places INTEGER NOT NULL DEFAULT 1 CHECK (typeof(nombre_places) = 'integer' AND nombre_places > 0),
    confirmation_token TEXT UNIQUE,
    -- Date et heure de la réservation en heure locale de Madagascar.
    dateReservation TEXT NOT NULL
        CHECK (datetime(dateReservation, '+0 seconds') IS dateReservation),
    statut TEXT NOT NULL DEFAULT 'envoye' CHECK (statut IN ('envoye', 'annule'))
);

CREATE TABLE IF NOT EXISTS AuditLog (
    id INTEGER PRIMARY KEY,
    action_code TEXT NOT NULL,
    acteur_id INTEGER,
    cible_type TEXT,
    cible_id INTEGER,
    date_action TEXT NOT NULL DEFAULT (strftime('%Y-%m-%dT%H:%M:%fZ', 'now'))
);

CREATE INDEX idx_depart_date ON circuit_vehicule (depart);
CREATE INDEX idx_reservation_depart ON reservation (id_depart);
CREATE INDEX idx_reservation_client ON reservation (id_reserveur);

COMMIT;
