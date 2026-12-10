<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/CSS/style_carte.css">
    <!-- Librairie OpenLayers -->
    <link rel="stylesheet" href="https://unpkg.com/ol/ol.css">
    <script src="https://unpkg.com/ol/dist/ol.js"></script>
    <title>Page 2</title>
    <style>
        .tableau {
            display: flex;
            gap: 15px;
            align-items: stretch;
        }
        #map {
            height: 700px;
            width: 1100px;
        }
        .cases {
            display: flex;
            flex-direction: column;
            gap: 10px;
            width: 250px;
            height: 700px;
        }
        .case {
            flex: 1;                 /* chaque case prend la même hauteur */
            border: 1px solid #9f0f0f;
            border-radius: 8px;
            padding: 10px;
            background: #f5f5f5;
            box-sizing: border-box;
            overflow: auto;
        }
    </style>
</head>
<body>
    <p>Bienvenue sur la page 2</p>

    <div class="tableau">
        <div id="map"></div>

        <div class="cases">
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
            <div class="case"></div>
        </div>
    </div>

    <script>
    var map = new ol.Map({
        target: 'map',
        view: new ol.View({
            center: ol.proj.fromLonLat([2.35, 48.85]),
            zoom: 13,
        }),
        layers: [
            new ol.layer.Tile({
                source: new ol.source.XYZ({
                    url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                }),
            }),
        ],
    });
    </script>
</body>
</html>