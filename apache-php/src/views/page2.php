<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/CSS/style_carte.css">

    <!-- Librairie OpenLayers -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/ol@10.3.1/ol.css">
    <script src="https://cdn.jsdelivr.net/npm/ol@10.3.1/dist/ol.js"></script>
    <title>Page 2</title>
</head>
<body>
    <script>
      window.PSEUDO = <?= json_encode($user ?? 'Anonyme', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      sessionStorage.setItem('pseudo', window.PSEUDO);
    </script>

    <p>Bienvenue <?= htmlspecialchars($user ?? 'Anonyme') ?></p>

    <div class="page">
        <div id="map"></div>
        <div class="tableau">
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
        </div>
    </div>

    <!-- Panneau d'indices -->
    <div id="panneau">
        <div id="etape">Étape …</div>
        <p id="indice">Chargement…</p>
        <div id="notes"></div>
    </div>

    <script type="module" src="/assets/js/main.js"></script>
</body>
</html>