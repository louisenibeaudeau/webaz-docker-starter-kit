// Humanitarian OSM
// const hot = new ol.layer.Tile({
//   source: new ol.source.XYZ({
//     url: 'https://{a-c}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
//     maxZoom: 20,
//     attributions: '© contributeurs OpenStreetMap, style HOT, hébergé par OSM France',
//   }),
// });
// const map = new ol.Map({
//   target: 'map',
//   layers: [hot],
//   view: new ol.View({
//     center: ol.proj.fromLonLat([2.3508, 46.4]), // [longitude, latitude]
//     zoom: 0,
//     minZoom: 1,
//   }),
// });

const pseudo = window.PSEUDO || sessionStorage.getItem('pseudo') || 'Anonyme';
const debut = Date.now();

// ---------- Carte ----------
// Humanitarian OSM
const hot = new ol.layer.Tile({
  source: new ol.source.XYZ({
    url: 'https://{a-c}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
    maxZoom: 20,
    attributions: '© contributeurs OpenStreetMap, style HOT, hébergé par OSM France',
  }),
});

const view = new ol.View({
  center: ol.proj.fromLonLat([2.3508, 46.4]), // [longitude, latitude]
  zoom: 2,
  minZoom: 1,
});

const source = new ol.source.Vector();

// Un objet n'est affiché que si le zoom >= min_zoom
function styleObjet(feature, resolution) {
  const zoom = view.getZoomForResolution(resolution);
  return zoom < feature.get('obj').min_zoom ? null : feature.get('style');
}

const map = new ol.Map({
  target: 'map',
  layers: [hot, new ol.layer.Vector({ source, style: styleObjet })],
  view,
});

function ajouterObjet(o) {
  if (source.getFeatureById(o.id)) return;   // déjà sur la carte
  const f = new ol.Feature({ geometry: new ol.geom.Point(ol.proj.fromLonLat([o.lon, o.lat])) });
  f.setId(o.id);
  f.set('obj', o);
  f.set('style', new ol.style.Style({
    image: new ol.style.Icon({
      src: o.icone_url,
      width: o.taille[0],
      height: o.taille[1],
      anchor: [o.ancre[0] / o.taille[0], o.ancre[1] / o.taille[1]], // fractions
    }),
  }));
  source.addFeature(f);
}

// ---------- Étapes et panneau d'indices ----------
const elEtape = document.getElementById('etape');
const elIndice = document.getElementById('indice');
const elNotes = document.getElementById('notes');

let etape = null;   // étape en cours : { n, total, indice, fin, objets }

async function chargerEtape(n) {
  const r = await fetch(`/api/etapes/${n}`);
  etape = await r.json();
  elEtape.textContent = `Étape ${etape.n} / ${etape.total}`;
  elIndice.textContent = etape.indice;
  etape.objets.forEach(ajouterObjet);
}

// Appelée à chaque action du joueur.
// Si c'est celle qui termine l'étape en cours, on passe à la suivante.
function evenement(nom) {
  if (etape && etape.fin === nom && etape.n < etape.total) {
    chargerEtape(etape.n + 1);
  }
}

// Petite note ajoutée dans le panneau (ex : le code du métronome)
function ajouterNote(texte) {
  const d = document.createElement('div');
  d.textContent = '📝 ' + texte;
  elNotes.appendChild(d);
}

chargerEtape(1);

// ---------- Inventaire ----------
function itemInventaire(o) {
  const img = document.createElement('img');
  img.src = o.icone_url;
  img.title = o.nom;
  img.className = 'objet';
  img.draggable = true;
  img.style.maxWidth = '100%';
  img.style.maxHeight = '100%';
  img.addEventListener('dragstart', e => e.dataTransfer.setData('text/plain', o.id));
  return img;
}

function ramasser(feature, caseEl) {
  const o = feature.get('obj');
  source.removeFeature(feature);
  caseEl.appendChild(itemInventaire(o));
  evenement(`ramasse:${o.id}`);
  if (o.final) fin();
}

// ---------- Carte -> inventaire (on déplace l'icône avec Translate) ----------
const translate = new ol.interaction.Translate({
  filter: f => f.get('obj').type === 'recuperable',
});
map.addInteraction(translate);

translate.on('translatestart', e => {
  e.features.forEach(f => f.set('origine', f.getGeometry().getCoordinates().slice()));
});

translate.on('translateend', e => {
  const f = e.features.item(0);
  // coordonnée de relâchement -> position écran -> élément HTML en dessous
  const pixel = map.getPixelFromCoordinate(e.coordinate);
  const r = map.getTargetElement().getBoundingClientRect();
  const el = document.elementFromPoint(r.left + pixel[0], r.top + pixel[1]);
  const c = el && el.closest('.case');

  if (c && !c.firstChild) ramasser(f, c);
  else f.getGeometry().setCoordinates(f.get('origine'));   // retour à sa place
});

// ---------- Inventaire -> carte (objet qui ouvre un 'bloque_objet') ----------
const mapEl = document.getElementById('map');
mapEl.addEventListener('dragover', e => e.preventDefault());
mapEl.addEventListener('drop', e => {
  e.preventDefault();
  const idItem = Number(e.dataTransfer.getData('text/plain'));
  const cible = map.forEachFeatureAtPixel(map.getEventPixel(e), f => f);
  if (!cible || cible.get('obj').type !== 'bloque_objet') return;
  debloquer(cible, { objet_id: idItem });
});

// ---------- Clics : codes et énigmes ----------
map.on('singleclick', async e => {
  const f = map.forEachFeatureAtPixel(e.pixel, f => f);
  if (!f) return;
  const o = f.get('obj');

  if (o.type === 'code') {
    const { code } = await (await fetch(`/api/objets/${o.id}/code`)).json();
    alert(`${o.nom} affiche : ${code}\n\nLe code est noté dans votre carnet. L'objet disparaît.`);
    ajouterNote(`${o.nom} : ${code}`);
    source.removeFeature(f);               // le métronome disparaît
    evenement(`code:${o.id}`);

  } else if (o.type === 'bloque_objet') {
    alert(`${o.indice}\n\n(Glissez ici l'objet qui l'ouvre depuis votre inventaire.)`);

  } else if (o.type === 'bloque_code') {
    const saisie = prompt(o.indice);
    evenement(`clic:${o.id}`);             // le joueur a trouvé cet objet
    if (saisie === null) return;
    debloquer(f, o.id_bloque ? { code: saisie } : { reponse: saisie });
  }
});

async function debloquer(feature, body) {
  const o = feature.get('obj');
  const r = await fetch(`/api/objets/${o.id}/debloquer`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });
  const data = await r.json();
  if (!data.ok) { alert('Ça ne marche pas...'); return; }

  source.removeFeature(feature);

  if (data.libere) {
    ajouterObjet(data.libere);
    view.animate({
      center: ol.proj.fromLonLat([data.libere.lon, data.libere.lat]),
      zoom: Math.max(data.libere.min_zoom, view.getZoom()),
      duration: 1200,
    });
  } else {
    alert(`${o.nom} s'allume !`);
  }
  evenement(`debloque:${o.id}`);
}

// ---------- Fin de partie ----------
async function fin() {
  const duree = Math.round((Date.now() - debut) / 1000);
  const r = await fetch('/api/scores', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ pseudo, duree_s: duree }),
  });
  const { score } = await r.json();
  elEtape.textContent = 'Terminé !';
  elIndice.textContent = `🎉 Bravo ${pseudo} ! Score : ${score} (${duree} s)`;
  alert(`Bravo ${pseudo} ! Score : ${score} (${duree} s)`);
}