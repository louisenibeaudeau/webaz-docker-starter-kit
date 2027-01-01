<?php

declare(strict_types=1);

require_once 'flight/Flight.php';

// ---------------------------------------------------------------------
// Les étapes du jeu
//   indice : texte affiché dans le panneau du bas
//   objets : ids des objets qui apparaissent sur la carte à cette étape
//   fin    : action du joueur qui termine l'étape
//            ramasse:ID  = l'objet ID est glissé dans l'inventaire
//            clic:ID     = le joueur clique sur l'objet ID
//            debloque:ID = l'objet ID est débloqué
// ---------------------------------------------------------------------
const ETAPES = [
    1 => [
        'indice' => "Je commence mon périple dans la ville de naissance du compositeur de la BO de Totoro.",
        'objets' => [1],            // Clé de sol (Nakano)
        'fin'    => 'ramasse:1',
    ],
    2 => [
        'indice' => "Je commence la musique avec LE son des années 80, allons dans sa ville de création.",
        'objets' => [3],            // Synthétiseur (bloqué)
        'fin'    => 'clic:3',
    ],
    3 => [
        'indice' => "Tic tic tic tac... mais qui est le créateur d'Oxygène, et où est-il né ?",
        'objets' => [2],            // Métronome (Lyon) : donne le code du synthé
        'fin'    => 'debloque:3',
    ],
    4 => [
        'indice' => "Maintenant, je veux un instrument à cordes ultra populaire pour ajouter de la mélodie, il doit en avoir dans un pays pleins de toreaux",
        'objets' => [5],            // Valise (Grenade) -> libère la guitare (6)
        'fin'    => 'ramasse:6',
    ],
    5 => [
        'indice' => "Les pulsations me guident vers le désert, maison des touaregs",
        'objets' => [4],            // Percussions (Hoggar)
        'fin'    => 'ramasse:4',
    ],
    6 => [
        'indice' => "Petite halte à l'exemple du premier cours de web.",
        'objets' => [7],            // Piano caché (Clisson) -> libère le piano (8)
        'fin'    => 'ramasse:8',
    ],
];

// ---------------------------------------------------------------------
// Fonctions utilitaires
// ---------------------------------------------------------------------

// Connexion PostgreSQL réutilisable
function db() {
    static $link = null;
    if ($link === null) {
        $link = pg_connect("host=db port=5432 dbname=mydb user=postgres password=postgres");
        if (!$link) {
            Flight::halt(500, 'Connexion BDD impossible');
        }
    }
    return $link;
}

// '{40,40}' -> [40, 40]
function parseArray(string $s): array {
    return array_map('intval', explode(',', trim($s, '{}')));
}

// Même normalisation que la colonne `reponse` (minuscules, sans espaces)
function normaliser(string $s): string {
    return preg_replace('/\s+/', '', mb_strtolower(trim($s)));
}

// Colonnes envoyées au navigateur : SANS code / reponse / id_libere / depart
const COLS = "id, nom, type, ST_X(geom) AS lon, ST_Y(geom) AS lat,
              min_zoom, final, icone_url, icone_taille, icone_ancre, indice, id_bloque";

function formater(array $o): array {
    return [
        'id'        => (int)$o['id'],
        'nom'       => trim($o['nom']),
        'type'      => $o['type'],
        'lon'       => (float)$o['lon'],
        'lat'       => (float)$o['lat'],
        'min_zoom'  => (int)$o['min_zoom'],
        'final'     => $o['final'] === 't',
        'icone_url' => '/' . ltrim($o['icone_url'], '/'),
        'taille'    => parseArray($o['icone_taille']),
        'ancre'     => parseArray($o['icone_ancre']),
        'indice'    => $o['indice'],
        'id_bloque' => $o['id_bloque'] !== null ? (int)$o['id_bloque'] : null,
    ];
}

// Lit le corps JSON d'une requête fetch()
function corps(): array {
    return json_decode(Flight::request()->getBody(), true) ?? [];
}

// ---------------------------------------------------------------------
// Pages
// ---------------------------------------------------------------------

Flight::route('GET /', function () {
    $res = pg_query(db(), "SELECT pseudo, score, duree_s FROM score ORDER BY score DESC LIMIT 3");
    Flight::render('accueil', ['scores' => pg_fetch_all($res)]);
});
// Arrivée depuis le formulaire d'accueil (pseudo en POST)
Flight::route('POST /page2', function () {
    $user = Flight::request()->data->user ?: 'Anonyme';
    Flight::render('page2', ['user' => $user]);
});

// Accès direct à la page (sans passer par le formulaire)
Flight::route('GET /page2', function () {
    Flight::render('page2', ['user' => 'Anonyme']);
});

Flight::route('GET /hall_of_fame', function () {
    $res = pg_query(db(), "SELECT pseudo, score, duree_s FROM score ORDER BY score DESC LIMIT 10");
    Flight::render('hall_of_fame', ['scores' => pg_fetch_all($res)]);
});


// ---------------------------------------------------------------------
// API du jeu
// ---------------------------------------------------------------------

// Une étape : indice + objets qui apparaissent
Flight::route('GET /api/etapes/@n', function ($n) {
    $n = (int)$n;
    if (!isset(ETAPES[$n])) {
        Flight::halt(404, 'Étape inconnue');
    }
    $e = ETAPES[$n];

    $ids = '{' . implode(',', $e['objets']) . '}';
    $res = pg_query_params(db(),
        "SELECT " . COLS . " FROM objet WHERE id = ANY($1::int[]) ORDER BY id", [$ids]);
    $res2 = pg_query(db(), "SELECT COUNT(*) FROM objet WHERE type = 'recuperable'");

    Flight::json([
        'cases'  => (int)pg_fetch_result($res2, 0, 0),
        'n'      => $n,
        'total'  => count(ETAPES),
        'indice' => $e['indice'],
        'fin'    => $e['fin'],
        'objets' => array_map('formater', pg_fetch_all($res) ?: []),
    ]);
});

// Code affiché par un objet de type 'code'
Flight::route('GET /api/objets/@id/code', function ($id) {
    $res = pg_query_params(db(), "SELECT code FROM objet WHERE id = $1 AND type = 'code'", [$id]);
    $row = pg_fetch_assoc($res);
    if (!$row) {
        Flight::halt(404, 'Pas un objet code');
    }
    Flight::json(['code' => trim($row['code'])]);
});

// Tentative de déblocage d'un objet bloqué
Flight::route('POST /api/objets/@id/debloquer', function ($id) {
    $b = corps();
    $res = pg_query_params(db(),
        "SELECT type, id_bloque, id_libere, reponse FROM objet WHERE id = $1", [$id]);
    $o = pg_fetch_assoc($res);

    if (!$o || !in_array($o['type'], ['bloque_objet', 'bloque_code'], true)) {
        Flight::halt(404, 'Objet non bloqué');
    }

    $ok = false;
    if ($o['type'] === 'bloque_objet') {
        // il faut avoir glissé le bon objet de l'inventaire
        $ok = isset($b['objet_id']) && (int)$b['objet_id'] === (int)$o['id_bloque'];
    } elseif ($o['id_bloque'] !== null) {
        // code à 4 chiffres d'un autre objet
        $r = pg_query_params(db(), "SELECT code FROM objet WHERE id = $1", [$o['id_bloque']]);
        $ok = isset($b['code']) && trim((string)$b['code']) === trim((string)pg_fetch_result($r, 0, 0));
    } else {
        // énigme textuelle
        $ok = isset($b['reponse']) && normaliser((string)$b['reponse']) === $o['reponse'];
    }

    if (!$ok) {
        Flight::json(['ok' => false]);
        return;
    }

    // Objet libéré (peut être NULL : ex. le synthé ne libère plus rien)
    $libere = null;
    if ($o['id_libere'] !== null) {
        $r = pg_query_params(db(), "SELECT " . COLS . " FROM objet WHERE id = $1", [$o['id_libere']]);
        $libere = formater(pg_fetch_assoc($r));
    }
    Flight::json(['ok' => true, 'libere' => $libere]);
});

// Enregistrer un score (Hall of fame)
Flight::route('POST /api/scores', function () {
    $b = corps();
    $duree  = max(0, (int)($b['duree_s'] ?? 0));
    $score  = max(0, 3600 - $duree);   // une heure de points, 1 point perdu par seconde       
    $pseudo = mb_substr(trim((string)($b['pseudo'] ?? 'Anonyme')), 0, 50);

    pg_query_params(db(),
        "INSERT INTO score (pseudo, score, duree_s) VALUES ($1, $2, $3)",
        [$pseudo, $score, $duree]);

    Flight::json(['ok' => true, 'score' => $score]);
});

// Top 10
Flight::route('GET /api/scores', function () {
    $res = pg_query(db(), "SELECT pseudo, score, duree_s FROM score ORDER BY score DESC LIMIT 10");
    Flight::json(pg_fetch_all($res) ?: []);
});

Flight::route('GET /fin', function () {
    Flight::render('fin', [
        'pseudo' => $_GET['pseudo'] ?? 'Anonyme',
        'score'  => (int)($_GET['score'] ?? 0),
        'duree'  => (int)($_GET['duree'] ?? 0),
    ]);
});

Flight::start();
?>