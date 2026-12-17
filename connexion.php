<?php
/* BF-02 : Connexion de tous les utilisateurs. BNF-01 : authentification sécurisée. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Connexion';

if (current_user()) {
    redirect('index.php');
}

$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = mb_strtolower(post('email'));
    $mdp = (string) ($_POST['mot_de_passe'] ?? '');

    $st = db()->prepare('SELECT * FROM utilisateurs WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    // Même message pour un e-mail inconnu et un mot de passe faux
    if (!$u || !password_verify($mdp, $u['mot_de_passe'])) {
        usleep(400000); // ralentit les tentatives répétées
        $erreur = 'E-mail ou mot de passe incorrect.';
    } elseif (!(int) $u['actif']) {
        $erreur = 'Ce compte est désactivé. Contactez l’administrateur.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $u['id_utilisateur'], 'nom' => $u['nom'], 'prenom' => $u['prenom'],
            'email' => $u['email'], 'role' => $u['role'],
        ];
        if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id_utilisateur = ?')
                ->execute([password_hash($mdp, PASSWORD_DEFAULT), $u['id_utilisateur']]);
        }
        flash('success', 'Bienvenue, ' . $u['prenom'] . '.');
        redirect('index.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="card card-narrow">
  <h1>Connexion</h1>
  <?php if ($erreur): ?><div class="alert alert-error"><?= h($erreur) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="<?= h($email) ?>" required autofocus autocomplete="username">
    <label for="mot_de_passe">Mot de passe</label>
    <input type="password" id="mot_de_passe" name="mot_de_passe" required autocomplete="current-password">
    <div class="actions">
      <button class="btn" type="submit">Se connecter</button>
      <a href="creer_compte.php">Créer un compte étudiant</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
