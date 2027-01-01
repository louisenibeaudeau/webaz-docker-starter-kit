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
const chaleur = new ol.layer.Tile({
  source: new ol.source.TileWMS({
    url: 'http://localhost:8080/geoserver/wms',
    params: { LAYERS: 'escape:objet' },
  }),
  visible: false,
});

const map = new ol.Map({
  layers: [hot, chaleur, new ol.layer.Vector({ source, style: styleObjet })],
  view,
});

// ---------- Application Vue : le panneau sous la carte ----------
const app = Vue.createApp({
  data() {
    return {
      titre: 'Étape …',
      indice: 'Chargement…',
      notes: [],        // codes découverts
      triche: false,    // case à cocher
      nbCases: 0,       // nombre de cases de l'inventaire
      inventaire: [],   // objets ramassés
    };
  },
  // la page est prête : on peut placer la carte dans #map
  mounted() {
    map.setTarget('map');
  },
  // un seul bloc methods, avec les deux fonctions
  methods: {
    glisser(e, objet) {
      e.dataTransfer.setData('text/plain', objet.id);
    },
    afficherTriche() {
      chaleur.setVisible(this.triche);
    },
  },
}).mount('#app');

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


let etape = null;   // étape en cours : { n, total, indice, fin, objets }

async function chargerEtape(n) {
  const r = await fetch(`/api/etapes/${n}`);
  etape = await r.json();
  app.titre = `Étape ${etape.n} / ${etape.total}`;
  app.indice = etape.indice;
  app.nbCases = etape.cases;
  etape.objets.forEach(ajouterObjet);
}

// Appelée à chaque action du joueur.
// Si c'est celle qui termine l'étape en cours, on passe à la suivante.
function evenement(nom) {
  if (etape && etape.fin === nom && etape.n < etape.total) {
    return chargerEtape(etape.n + 1);
  }
}

function ajouterNote(texte) {
  app.notes.push(texte);
}

chargerEtape(1);


function ramasser(feature) {
  const o = feature.get('obj');
  source.removeFeature(feature);
  app.inventaire.push(o);
  jouerSon(o.id);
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
  const c = el && el.closest('.tableau');

  if (c) ramasser(f);
  else f.getGeometry().setCoordinates(f.get('origine'));   // retour à sa place
});

// ---------- Musique ----------
// id de l'objet -> fichier son
const SONS = {
  3: 'synthe.wav',
  6: 'guitar.wav',
  4: 'percussion.wav',
  8: 'piano.wav',
};
const audio = new AudioContext();
const volumes = {};   // un réglage de volume par instrument

async function chargerMusique() {
  const pistes = [];
  for (const id in SONS) {
    // volume à 0 : l'instrument joue, mais on ne l'entend pas encore
    volumes[id] = audio.createGain();
    volumes[id].gain.value = 0;
    volumes[id].connect(audio.destination);
  }
  for (const id in SONS) {
    const r = await fetch('/assets/musique/' + SONS[id]);
    const piste = audio.createBufferSource();
    piste.buffer = await audio.decodeAudioData(await r.arrayBuffer());
    piste.loop = true;
    piste.connect(volumes[id]);
    pistes.push(piste);
  }
  // les 4 instruments démarrent exactement en même temps
  const depart = audio.currentTime + 0.1;
  pistes.forEach(piste => piste.start(depart));
}
chargerMusique();

// L'instrument est trouvé : on monte son volume
function jouerSon(id) {
  audio.resume();   // le navigateur bloque le son tant que le joueur n'a pas cliqué
  if (volumes[id]) volumes[id].gain.value = 1;
}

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
    await evenement(`clic:${o.id}`);             // le joueur a trouvé cet objet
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
  jouerSon(o.id);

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
  app.titre = 'Terminé !';
  app.indice = `🎉 Bravo ${pseudo} ! Score : ${score} (${duree} s)`;
  // on laisse 8 secondes pour entendre les 4 instruments ensemble, puis on change de page
  setTimeout(() => {
    window.location = '/fin?pseudo=' + encodeURIComponent(pseudo) + '&score=' + score + '&duree=' + duree;
  }, 8000);
}