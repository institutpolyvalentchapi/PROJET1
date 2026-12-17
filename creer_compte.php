<?php
/* BF-01 : Création de compte (étudiant). RG-01, RG-02. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Créer un compte';

if (current_user()) {
    redirect('index.php');
}

$erreurs = [];
$v = ['nom' => '', 'prenom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($v as $k => $_) {
        $v[$k] = post($k);
    }
    $mdp  = (string) ($_POST['mot_de_passe'] ?? '');
    $conf = (string) ($_POST['confirmation'] ?? '');

    if ($v['nom'] === '' || mb_strlen($v['nom']) > 80)       $erreurs[] = 'Le nom est obligatoire (80 caractères maximum).';
    if ($v['prenom'] === '' || mb_strlen($v['prenom']) > 80) $erreurs[] = 'Le prénom est obligatoire (80 caractères maximum).';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($v['email']) > 150) $erreurs[] = 'L’adresse e-mail n’est pas valide.';
    if ($v['telephone'] !== '' && !preg_match('/^[0-9+ ().-]{6,30}$/', $v['telephone'])) $erreurs[] = 'Le numéro de téléphone n’est pas valide.';
    if (strlen($mdp) < 8)  $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    if ($mdp !== $conf)    $erreurs[] = 'La confirmation ne correspond pas au mot de passe.';

    $pdo = db();
    if (!$erreurs) {
        // RG-02 : une adresse e-mail ne peut servir qu'à un seul compte
        $st = $pdo->prepare('SELECT 1 FROM utilisateurs WHERE email = ?');
        $st->execute([$v['email']]);
        if ($st->fetchColumn()) {
            $erreurs[] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        }
    }
    if (!$erreurs) {
        $pdo->prepare(
            'INSERT INTO utilisateurs (nom, prenom, email, telephone, mot_de_passe, role) VALUES (?, ?, ?, ?, ?, "etudiant")'
        )->execute([$v['nom'], $v['prenom'], mb_strtolower($v['email']), $v['telephone'] ?: null, password_hash($mdp, PASSWORD_DEFAULT)]);
        flash('success', 'Votre compte a été créé. Vous pouvez maintenant vous connecter.');
        redirect('connexion.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="card card-narrow">
  <h1>Créer un compte étudiant</h1>
  <?php if ($erreurs): ?>
    <div class="alert alert-error"><ul class="errors"><?php foreach ($erreurs as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="row">
      <div><label for="nom">Nom</label><input type="text" id="nom" name="nom" value="<?= h($v['nom']) ?>" required></div>
      <div><label for="prenom">Prénom</label><input type="text" id="prenom" name="prenom" value="<?= h($v['prenom']) ?>" required></div>
    </div>
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="<?= h($v['email']) ?>" required>
    <label for="telephone">Téléphone (facultatif)</label>
    <input type="tel" id="telephone" name="telephone" value="<?= h($v['telephone']) ?>">
    <label for="mot_de_passe">Mot de passe</label>
    <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required autocomplete="new-password">
    <div class="hint">8 caractères minimum.</div>
    <label for="confirmation">Confirmer le mot de passe</label>
    <input type="password" id="confirmation" name="confirmation" minlength="8" required autocomplete="new-password">
    <div class="actions">
      <button class="btn" type="submit">Créer mon compte</button>
      <a href="connexion.php">J’ai déjà un compte</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
