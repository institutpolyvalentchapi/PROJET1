<?php
/** En-tête commun : menu selon le rôle. Variable attendue : $titre. */
$user = current_user();
$page = basename($_SERVER['SCRIPT_NAME']);

$menus = [
    'invite'    => [['index.php', 'Accueil'], ['creer_compte.php', 'Créer un compte'], ['connexion.php', 'Connexion']],
    'etudiant'  => [['index.php', 'Accueil'], ['inscription.php', 'Inscription'], ['depot_dossier.php', 'Dépôt du dossier'],
                    ['paiement.php', 'Paiement'], ['suivi_inscription.php', 'Suivi'], ['modifier_inscription.php', 'Modifier']],
    'comptable' => [['index.php', 'Accueil'], ['verification_paiements.php', 'Vérification des paiements']],
    'scolarite' => [['index.php', 'Accueil'], ['verification_dossiers.php', 'Vérification des dossiers'],
                    ['validation_dossiers.php', 'Validation des dossiers']],
    'recteur'   => [['index.php', 'Accueil'], ['suivi_inscription.php', 'Suivi des inscriptions']],
    'admin'     => [['index.php', 'Accueil'], ['admin_modification.php', 'Administration']],
];
$menu = $menus[$user['role'] ?? 'invite'] ?? $menus['invite'];
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h(($titre ?? 'Accueil') . ' · ' . APP_NAME) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="index.php"><strong><?= h(APP_NAME) ?></strong><span><?= h(APP_SUBTITLE) ?></span></a>
    <nav class="menu" aria-label="Navigation principale">
      <?php foreach ($menu as [$href, $label]): ?>
        <a href="<?= h($href) ?>"<?= $page === $href ? ' class="active" aria-current="page"' : '' ?>><?= h($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php if ($user): ?>
      <form class="userbox" method="post" action="deconnexion.php">
        <?= csrf_field() ?>
        <span><?= h($user['prenom'] . ' ' . $user['nom']) ?><small><?= h(ROLES[$user['role']] ?? '') ?></small></span>
        <button class="btn btn-small btn-light" type="submit">Déconnexion</button>
      </form>
    <?php endif; ?>
  </div>
</header>
<main class="container">
<?php foreach (take_flashes() as $f): ?>
  <div class="alert alert-<?= h($f['type']) ?>" role="alert"><?= h($f['message']) ?></div>
<?php endforeach; ?>
