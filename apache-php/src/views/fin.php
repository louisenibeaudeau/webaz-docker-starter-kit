<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=titan-one:400">
    <link rel="stylesheet" href="/assets/CSS/style_accueil.css">
    <title>Bravo !</title>
</head>
<body>
    <p>Bravo <?= htmlspecialchars($pseudo) ?> !</p>

    <div>Tu as retrouvé tous les instruments.</div>
    <h2>Score : <?= $score ?> points en <?= $duree ?> secondes</h2>

    <form method="get" action="/hall_of_fame">
      <button type="submit">Voir le Hall of fame</button>
    </form>
    <form method="get" action="/">
      <button type="submit" class="lien">Rejouer</button>
    </form>
</body>