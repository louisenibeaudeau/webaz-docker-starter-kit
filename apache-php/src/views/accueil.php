<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/CSS/style_accueil.css">
    <title>Accueil du jeu</title>
</head>
<body>
    <p>Jeu de Ruben et Louise caca</p>
    <form method="post" action="/views/page2.php">
      <div>
        <label>Username : <input type="text" name="user"></label>
      </div>
      <div>
      <button type="button" onclick="window.location='/views/page2.php'">Jouer</button>
      </div>
    </form>
      <!--
        // var monlayer = new ol.layer.Tile({
        //     source: new ol.source.TileWMS({
        //         url: 'http://localhost:8080/geoserver/wms',
        //         params: {'LAYERS': 'courseau', 'TILED': true},
        //     }),
        // });

        // map.addLayer(monlayer);

        // var vecteur = new ol.layer.Vector({
        //     source: new ol.source.Vector(),
        //     style: new ol.style.Style({
        //         stroke: new ol.style.Stroke({
        //             color: 'red',
        //             width: 5,
        //         }),
        //     }),
        // });

        // map.addLayer(vecteur);

        // var wmsSource = monlayer.getSource();

        // map.on('click', (evt) => {
        //     vecteur.getSource().clear();
        //     let viewResolution = map.getView().getResolution();
        //     let url = wmsSource.getFeatureInfoUrl(
        //         evt.coordinate, // la coordonnée cliquée
        //         viewResolution,
        //         'EPSG:3857', // projection par défaut dans OpenLayers
        //         {'INFO_FORMAT': 'application/json'} // format de retour souhaité
        //     );
        //     fetch(url)
        //     .then(result => result.json())
        //     .then(r => {
        //         let features = new ol.format.GeoJSON().readFeatures(r);
        //         vecteur.getSource().addFeatures(features);
        //     });
        // });
      -->
    </script>
</body>
</html>