PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- =========================
-- ROLES
-- =========================

INSERT INTO roles (label)
VALUES ('USER'), ('ADMIN')
ON CONFLICT (label) DO NOTHING;

-- =========================
-- DEVELOPMENT ACCOUNTS
-- =========================

-- admin@example.com / Admin123!

INSERT INTO users (email, password_hash, role_id)
SELECT
    'admin@example.com',
    '$2y$10$2RjVED0qT9BqFHfh25fRiuwC9jsICKHlL.n1eS1sVyHQ2k3CQt7rC',
    id
FROM roles WHERE label = 'ADMIN'
ON CONFLICT (email) DO NOTHING;

-- user@example.com / User123!

INSERT INTO users (email, password_hash, role_id)
SELECT
    'user@example.com',
    '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq',
    id
FROM roles WHERE label = 'USER'
ON CONFLICT (email) DO NOTHING;

-- user2@example.com / User123!

INSERT INTO users (email, password_hash, role_id)
SELECT
    'user2@example.com',
    '$2y$10$6CBNPCwebKNJYbI/sL6nyOBr91OdwOcRnPzS8oiHqVfM0gZ3hd/Uq',
    id
FROM roles WHERE label = 'USER'
ON CONFLICT (email) DO NOTHING;

-- =========================
-- SAMPLE TASKS
-- =========================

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

-- PAGINATION SAMPLE

INSERT INTO tasks (title) VALUES ('Pagination test (35 subtasks)');

WITH RECURSIVE numbers(n) AS (
    SELECT 1
    UNION ALL
    SELECT n + 1 FROM numbers WHERE n < 35
)
INSERT INTO task_details (task_id, description)
SELECT (SELECT MAX(id) FROM tasks), 'Subtask ' || n FROM numbers ORDER BY n;

-- SERVICE BUS DEMO DATA

-- Mot de passe de démonstration commun : test
INSERT INTO client (id, nom, tel, mdp_hash, mail) VALUES
    (1, 'Client Démo A', '0300000001', '$2y$12$hX6sSo5TScTrYMoz11Ye3uVmldtCdp35nbinJiGFXw7ChJAURIYeq', 'client1@example.com'),
    (2, 'Client Démo B', '0300000002', '$2y$12$ky95Ss9MleyIjJk/3fxIVupy9NXv14Bj88fWQyiYymsaFwIicEdAm', 'client2@example.com'),
    (3, 'Client Démo C', '0300000003', '$2y$12$V0MZCul5E/UvYTyJQnrQNO2h8DbhHa861KhHLr57AiSUQAHl1Y.mS', 'client3@example.com');

INSERT INTO marque (id, libelle) VALUES
    (1, 'Mercedes-Benz'),
    (2, 'Toyota'),
    (3, 'Hyundai');

INSERT INTO categorie (id, label) VALUES
    (1, 'Simple'),
    (2, 'Premium');

INSERT INTO circuit (id, label, duree_estimee_minutes, prix_ar) VALUES
    (1, 'Tana → Majunga', 600, 55000),
    (2, 'Majunga → Tana', 600, 55000),
    (3, 'Tana → Toamasina', 480, 45000),
    (4, 'Tana → Antsirabe', 240, 20000);

INSERT INTO vehicule (id, immatriculation, id_marque, id_categorie, wifi, disponible, nombre_places) VALUES
    (1, 'BUS-DEMO-01', 1, 2, 1, 1, 14),
    (2, 'BUS-DEMO-02', 2, 1, 0, 1, 16),
    (3, 'BUS-DEMO-03', 3, 1, 0, 1, 12),
    (4, 'BUS-DEMO-04', 1, 2, 1, 0, 14);

INSERT INTO circuit_vehicule (id, id_vehicule, id_circuit, depart) VALUES
    (1, 1, 1, datetime('now', '+3 hours', 'start of day', '+7 days', '+8 hours')),
    (2, 1, 2, datetime('now', '+3 hours', 'start of day', '+8 days', '+8 hours')),
    (3, 2, 3, datetime('now', '+3 hours', 'start of day', '+2 days', '+8 hours')),
    (4, 3, 4, datetime('now', '+3 hours', 'start of day', '+4 days', '+8 hours')),
    (5, 4, 1, datetime('now', '+3 hours', 'start of day', '+3 days', '+8 hours'));

INSERT INTO reservation (id, id_reserveur, id_depart, dateReservation) VALUES
    (1, 1, 1, datetime('now', '+3 hours')),
    (2, 2, 1, datetime('now', '+3 hours')),
    (3, 3, 3, datetime('now', '+3 hours'));

COMMIT;
