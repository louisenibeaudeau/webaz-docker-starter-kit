
CREATE EXTENSION IF NOT EXISTS postgis;

DROP TABLE IF EXISTS score;
DROP TABLE IF EXISTS objet;


CREATE TABLE objet (
    id            SERIAL PRIMARY KEY,
    nom           VARCHAR(100) NOT NULL,
    type          VARCHAR(20)  NOT NULL
                  CHECK (type IN ('recuperable', 'code', 'bloque_objet', 'bloque_code')),
    -- Position géographique (WGS84 : longitude, latitude)
    geom          geometry(Point, 4326) NOT NULL,
    min_zoom      INTEGER NOT NULL DEFAULT 2,       -- zoom minimum de visibilité
    depart        BOOLEAN NOT NULL DEFAULT FALSE,   -- chargé au démarrage du jeu ?
    final         BOOLEAN NOT NULL DEFAULT FALSE,   -- objet qui termine le jeu ?
    -- Icône (classe Icone du modèle)
    icone_url     VARCHAR(255) NOT NULL,
    icone_taille  INTEGER[2]   NOT NULL DEFAULT '{40,40}',  -- {largeur, hauteur}
    icone_ancre   INTEGER[2]   NOT NULL DEFAULT '{20,40}',  -- {x, y}
    -- type = 'code' : le code à 4 chiffres affiché
    code          CHAR(4) CHECK (code ~ '^[0-9]{4}$'),
    -- Objets bloqués
    indice        TEXT,                          -- aide ou énigme affichée au joueur
    id_bloque     INTEGER REFERENCES objet(id),  -- objet (ou objet code) qui débloque
    id_libere     INTEGER REFERENCES objet(id),  -- objet libéré une fois débloqué
    -- type = 'bloque_code' SANS id_bloque : réponse textuelle à une énigme
    -- (stockée en minuscules et sans espaces ; l'API compare de la même façon)
    reponse       VARCHAR(100)
);

-- Index spatial (utile pour GeoServer et les requêtes spatiales)
CREATE INDEX objet_geom_idx ON objet USING GIST (geom);

-- ---------------------------------------------------------------------
-- Table score : Hall of fame
-- ---------------------------------------------------------------------
CREATE TABLE score (
    id        SERIAL PRIMARY KEY,
    pseudo    VARCHAR(50) NOT NULL,
    score     INTEGER NOT NULL,
    duree_s   INTEGER NOT NULL,          -- durée de la partie en secondes
    date_fin  TIMESTAMP NOT NULL DEFAULT NOW()
);

-- ---------------------------------------------------------------------
-- Données
-- ST_MakePoint(longitude, latitude) : longitude en premier !
-- Les ids sont fixés à la main pour pouvoir se référencer entre eux.
-- ---------------------------------------------------------------------
INSERT INTO objet
  (id, nom, type, geom, min_zoom, depart, final, icone_url, code, indice, id_bloque, id_libere, reponse)
VALUES
-- 1. Clé de sol (récupérable, départ) : Hamamatsu, "ville de la musique" (Yamaha, Kawai)
(1, 'Clé de sol dorée', 'recuperable',
 ST_SetSRID(ST_MakePoint(137.7340, 34.7045), 4326), 2, TRUE, FALSE,
 'img/cle_de_sol.png', NULL, NULL, NULL, NULL, NULL),

-- 2. Métronome (objet code, départ) : Lyon, ville de naissance de Jean-Michel Jarre (1948)
(2, 'Métronome', 'code',
 ST_SetSRID(ST_MakePoint(4.8357, 45.7640), 4326), 2, TRUE, FALSE,
 'img/metronome.png', '1948', NULL, NULL, NULL, NULL),

-- 3. Synthétiseur Moog (bloqué par code, départ) : saisir le code du métronome (2), libère les percussions (4)
(3, 'Synthétiseur Moog', 'bloque_code',
 ST_SetSRID(ST_MakePoint(-82.5515, 35.5951), 4326), 2, TRUE, FALSE,
 'img/synthe_moog.png', NULL,
 'Ce synthétiseur attend l''année de naissance du père d''Oxygène. Le métronome la connaît.', 2, 4, NULL),

-- 4. Percussions (récupérable, caché) : désert des Touaregs, Hoggar (près de Tamanrasset)
(4, 'Percussions touarègues', 'recuperable',
 ST_SetSRID(ST_MakePoint(5.5228, 22.7850), 4326), 4, FALSE, FALSE,
 'img/percussions.png', NULL, NULL, NULL, NULL, NULL),

-- 5. Valise de la guitare (bloquée par objet, départ) : nécessite la clé de sol (1), libère la guitare (6)
(5, 'Valise de la guitare', 'bloque_objet',
 ST_SetSRID(ST_MakePoint(-3.5986, 37.1773), 4326), 3, TRUE, FALSE,
 'img/valise_guitare.png', NULL,
 'Cette valise ne s''ouvre qu''avec le symbole qui ouvre toute partition.', 1, 6, NULL),

-- 6. Guitare (récupérable, cachée) : Grenade, ville de lutherie
(6, 'Guitare espagnole', 'recuperable',
 ST_SetSRID(ST_MakePoint(-3.5990, 37.1778), 4326), 6, FALSE, FALSE,
 'img/guitare.png', NULL, NULL, NULL, NULL, NULL),

-- 7. Piano mystère (bloqué par énigme, départ) : réponse "hellfest", libère le piano (8)
(7, 'Piano mystère', 'bloque_code',
 ST_SetSRID(ST_MakePoint(-1.2789, 47.0869), 4326), 3, TRUE, FALSE,
 'img/piano_mystere.png', NULL,
 'Un festival de musique ou bien un T-shirt ?', NULL, 8, 'hellfest'),

-- 8. Piano (récupérable, caché, OBJET FINAL) : Florence
(8, 'Piano', 'recuperable',
 ST_SetSRID(ST_MakePoint(11.2462, 43.7792), 4326), 8, FALSE, TRUE,
 'img/piano.png', NULL, NULL, NULL, NULL, NULL);

-- Remet la séquence à jour après les INSERT avec ids explicites
SELECT setval('objet_id_seq', (SELECT MAX(id) FROM objet));

-- Vérification rapide :
-- SELECT id, nom, type, ST_AsText(geom), depart, final FROM objet ORDER BY id;