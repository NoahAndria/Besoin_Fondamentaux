PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

ALTER TABLE vehicule ADD COLUMN nombre_places INTEGER
    CHECK (nombre_places IS NULL OR (typeof(nombre_places) = 'integer' AND nombre_places > 0));

ALTER TABLE circuit_vehicule RENAME TO ancien_circuit_vehicule;
ALTER TABLE reservation RENAME TO ancienne_reservation;

CREATE TABLE circuit_vehicule (
    id INTEGER PRIMARY KEY,
    id_vehicule INTEGER NOT NULL REFERENCES vehicule(id),
    id_circuit INTEGER NOT NULL REFERENCES circuit(id),
    depart TEXT NOT NULL CHECK (datetime(depart, '+0 seconds') IS depart),
    UNIQUE (id_vehicule, id_circuit, depart)
);

INSERT INTO circuit_vehicule (id, id_vehicule, id_circuit, depart)
SELECT id, id_vehicule, id_circuit, depart FROM ancien_circuit_vehicule;

CREATE TABLE reservation (
    id INTEGER PRIMARY KEY,
    id_reserveur INTEGER NOT NULL REFERENCES client(id),
    id_depart INTEGER NOT NULL REFERENCES circuit_vehicule(id),
    nombre_places INTEGER NOT NULL DEFAULT 1 CHECK (typeof(nombre_places) = 'integer' AND nombre_places > 0),
    confirmation_token TEXT UNIQUE,
    dateReservation TEXT NOT NULL CHECK (datetime(dateReservation, '+0 seconds') IS dateReservation)
);

INSERT INTO reservation (id, id_reserveur, id_depart, dateReservation)
SELECT r.id, r.id_reserveur, d.id, r.dateReservation
FROM ancienne_reservation r
LEFT JOIN circuit_vehicule d ON d.id_vehicule = r.id_vehicule AND d.id_circuit = r.id_circuit;

DROP TABLE ancienne_reservation;
DROP TABLE ancien_circuit_vehicule;

CREATE INDEX idx_depart_date ON circuit_vehicule (depart);
CREATE INDEX idx_reservation_depart ON reservation (id_depart);
CREATE INDEX idx_reservation_client ON reservation (id_reserveur);

COMMIT;
