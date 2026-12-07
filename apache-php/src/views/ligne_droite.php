<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Librairie OpenLayers -->
    <link rel="stylesheet" href="https://unpkg.com/ol/ol.css">
    <script src="https://unpkg.com/ol/dist/ol.js"></script>
    <script src='https://unpkg.com/@turf/turf@6/turf.min.js'></script>
    <title>Ligne droite</title>
    <style>
        #map{
            height:500px;
        }
    </style>
</head>
<body>
    
    // icone sur Paris
    let marker_paris = new ol.layer.Vector({
        source: new ol.source.Vector({
            features: [
                new ol.Feature(new ol.geom.Point(ol.proj.fromLonLat([2.35, 48.85]))),
            ],
        }),
    });
    map.addLayer(marker_paris);
    // icone sur Vancouver
    let marker_vancouver = new ol.layer.Vector({
        source: new ol.source.Vector({
            features: [
                new ol.Feature(new ol.geom.Point(ol.proj.fromLonLat([-123.118, 49.247]))),
            ],
        }),
    });
    map.addLayer(marker_vancouver);

    var p_paris = turf.point([2.35, 48.85]);
    var p_vancouver = turf.point([-123.118, 49.247]);

    var line = turf.greatCircle(p_paris,p_vancouver, {
        properties: { name: "Paris to Vancouver" }, offset:100,
        });

    </script>
</body>
</html>