<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="assets/CSS/style_accueil.css">
    <title>Accueil du jeu</title>
</head>
<body>
    <p>Jeu de Ruben et Louise</p>
    <form method="post" action="/views/page2.php">
      <div>
        <label>Username : <input type="text" name="user"></label>
      </div>
      <div>
      <button type="button" onclick="window.location='/views/page2.php'">Jouer</button>
      </div>
    </form>
</body>
</html>