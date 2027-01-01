<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/assets/CSS/style_carte.css">

    <!-- Librairie OpenLayers -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/ol@10.3.1/ol.css">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=titan-one:400">

    <script src="https://cdn.jsdelivr.net/npm/ol@10.3.1/dist/ol.js"></script>

    <!-- Librairie Vue.js -->
    <script src="https://cdn.jsdelivr.net/npm/vue@3"></script>
    <title>Page 2</title>
</head>
<body>
    <script>
      window.PSEUDO = <?= json_encode($user ?? 'Anonyme', JSON_HEX_TAG | JSON_HEX_AMP) ?>;
      sessionStorage.setItem('pseudo', window.PSEUDO);
    </script>
    <h1>Bienvenue sur le jeu AROUND THE WORLD :  <?= htmlspecialchars($user ?? 'Anonyme') ?></h1>
    <div id="app">
        <div class="barre">
            <div class="etape">{{ titre }}</div>
                <label class="triche"><input type="checkbox" v-model="triche" @change="afficherTriche"> Tricher (carte de chaleur)</label>    
        </div>
        <div class="page">
            <div id="map"></div>
            <div class="tableau">
            <div class="case" v-for="n in nbCases">
                <img v-if="inventaire[n - 1]"
                     :src="inventaire[n - 1].icone_url"
                     :title="inventaire[n - 1].nom"
                     draggable="true"
                     @dragstart="glisser($event, inventaire[n - 1])">
            </div>
            </div>
        </div>
        <div id="panneau">
            <p class="indice">{{ indice }}</p>
            <div class="notes">
                <div>Bloc-notes</div>
                <div v-for="note in notes">📝 {{ note }}</div>
            </div>
        </div>
    </div>
    <script type="module" src="/assets/js/main.js"></script>
</body>
</html>