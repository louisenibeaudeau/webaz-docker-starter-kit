<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=titan-one:400">
    <link rel="stylesheet" href="/assets/CSS/style_accueil.css">
    <title>Hall of fame</title>
</head>
<body>
    <p>Hall of fame</p>

    <?php if (empty($scores)) { ?>
      <div>Aucun score pour l'instant : à toi de jouer !</div>
    <?php } else { ?>
      <table>
        <tr><th>Rang</th><th>Joueur</th><th>Score</th><th>Durée</th></tr>
        <?php foreach ($scores as $i => $s) { ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($s['pseudo']) ?></td>
            <td><?= $s['score'] ?></td>
            <td><?= $s['duree_s'] ?> s</td>
          </tr>
        <?php } ?>
      </table>
    <?php } ?>

    <form method="get" action="/">
      <button type="submit" class="lien">Retour à l'accueil</button>
    </form>
</body>
</html>

