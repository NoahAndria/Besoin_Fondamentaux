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

-- SERVICE BUS

CREATE TABLE IF NOT EXISTS client (
    id INTEGER PRIMARY KEY,
    nom TEXT NOT NULL,
    tel TEXT NOT NULL UNIQUE,
    mdp_hash TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS marque (
    id INTEGER PRIMARY KEY,
    libelle TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS categorie (
    id INTEGER PRIMARY KEY,
    label TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS circuit (
    id INTEGER PRIMARY KEY,
    label TEXT NOT NULL UNIQUE,
    duree_estimee_minutes INTEGER NOT NULL
        CHECK (typeof(duree_estimee_minutes) = 'integer' AND duree_estimee_minutes > 0),
    prix_ar INTEGER NOT NULL
        CHECK (typeof(prix_ar) = 'integer' AND prix_ar >= 0)
);

CREATE TABLE IF NOT EXISTS vehicule (
    id INTEGER PRIMARY KEY,
    immatriculation TEXT NOT NULL COLLATE NOCASE UNIQUE,
    id_marque INTEGER NOT NULL REFERENCES marque(id),
    id_categorie INTEGER NOT NULL REFERENCES categorie(id),
    wifi INTEGER NOT NULL DEFAULT 0 CHECK (wifi IN (0, 1)),
    disponible INTEGER NOT NULL DEFAULT 1 CHECK (disponible IN (0, 1))
);

CREATE TABLE IF NOT EXISTS circuit_vehicule (
    id INTEGER PRIMARY KEY,
    id_vehicule INTEGER NOT NULL REFERENCES vehicule(id),
    id_circuit INTEGER NOT NULL REFERENCES circuit(id),
    UNIQUE (id_vehicule, id_circuit)
);

CREATE TABLE IF NOT EXISTS reservation (
    id INTEGER PRIMARY KEY,
    id_reserveur INTEGER NOT NULL REFERENCES client(id),
    id_vehicule INTEGER NOT NULL,
    id_circuit INTEGER NOT NULL,
    -- Heure locale de Madagascar au format AAAA-MM-JJ HH:MM:SS.
    depart TEXT NOT NULL CHECK (datetime(depart, '+0 seconds') IS depart),
    -- Le véhicule doit être affecté au circuit choisi.
    FOREIGN KEY (id_vehicule, id_circuit)
        REFERENCES circuit_vehicule(id_vehicule, id_circuit)
);

COMMIT;
