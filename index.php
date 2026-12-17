<?php
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Accueil';
$user = current_user();
if ($user) {
    $user = require_login();
}
require __DIR__ . '/includes/header.php';

$accueil = [
    'etudiant' => [
        ['inscription.php', 'Inscription', 'Ouvrir votre dossier et choisir votre filière (BF-03)'],
        ['depot_dossier.php', 'Dépôt du dossier', 'Téléverser vos pièces justificatives et soumettre (BF-04)'],
        ['paiement.php', 'Paiement', 'Déclarer le paiement des frais d’inscription'],
        ['suivi_inscription.php', 'Suivi de l’inscription', 'Voir où en est votre dossier (BF-06)'],
        ['modifier_inscription.php', 'Modifier l’inscription', 'Corriger vos informations (BF-09)'],
    ],
    'comptable' => [
        ['verification_paiements.php', 'Vérification des paiements', 'Confirmer ou refuser les paiements reçus (BF-07)'],
    ],
    'scolarite' => [
        ['verification_dossiers.php', 'Vérification des dossiers', 'Examiner les pièces de chaque dossier (BF-05)'],
        ['validation_dossiers.php', 'Validation des dossiers', 'Valider, rejeter ou demander des corrections (BF-08)'],
    ],
    'recteur' => [
        ['suivi_inscription.php', 'Suivi des inscriptions', 'Voir l’état d’avancement de chaque inscription (BF-06)'],
    ],
    'admin' => [
        ['admin_modification.php', 'Administration', 'Gérer les comptes, les accès et les filières (BF-10)'],
    ],
];
?>
<section class="card">
  <h1>Bienvenue sur <?= h(APP_NAME) ?></h1>
  <p>Plateforme de gestion des inscriptions de l’Université Adventiste Cosendai : les étudiants font leurs démarches à distance,
     les services traitent les dossiers de façon organisée et sécurisée, et la direction suit chaque inscription.</p>
  <?php if (!$user): ?>
    <div class="actions">
      <a class="btn" href="connexion.php">Se connecter</a>
      <a class="btn btn-light" href="creer_compte.php">Créer un compte étudiant</a>
    </div>
  <?php endif; ?>
</section>

<?php if ($user): ?>
  <section>
    <h2>Vos fonctionnalités · <?= h(ROLES[$user['role']]) ?></h2>
    <div class="grid">
      <?php foreach ($accueil[$user['role']] ?? [] as [$href, $nom, $desc]): ?>
        <a class="tile" href="<?= h($href) ?>"><strong><?= h($nom) ?></strong><span><?= h($desc) ?></span></a>
      <?php endforeach; ?>
    </div>
  </section>
<?php else: ?>
  <section>
    <h2>Le parcours d’une inscription</h2>
    <ol class="steps">
      <li>Créer un compte</li><li>Remplir le formulaire et choisir la filière</li><li>Déposer les pièces</li>
      <li>Payer les frais</li><li>Vérification du paiement</li><li>Vérification et décision de la scolarité</li>
    </ol>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
