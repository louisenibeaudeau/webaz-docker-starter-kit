<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=titan-one:400">
    <link rel="stylesheet" href="assets/CSS/style_accueil.css">
    <title>Accueil du jeu</title>
</head>
<body>
    <div class="titre">
      <div class="haut"><span>A</span><span>R</span><span>O</span><span>U</span><span>N</span><span>D</span></div>
      <div class="milieu"><span>T</span><span>H</span><span>E</span></div>
    <div class="bas"><span>W</span><span>O</span><span>R</span><span>L</span><span>D</span></div>
    </div>
    <form method="post" action="/page2">
      <div>
        <label>Username : <input type="text" name="user"></label>
      </div>
      <div>
      <button type="submit">Jouer</button>
      </div>
    </form>

    <form method="get" action="/hall_of_fame">
      <button type="submit" class="lien">Hall of fame</button>
    </form>

    <div class="auteurs">Un jeu de Ruben et Louise</div>

</body>
</html>