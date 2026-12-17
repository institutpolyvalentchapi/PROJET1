<?php
/* BF-10 : Modification par l'administrateur système : comptes, accès (rôles) et filières. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Administration';
$user = require_login(['admin']);
$pdo = db();

$section = ($_GET['section'] ?? 'comptes') === 'filieres' ? 'filieres' : 'comptes';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    $cible = (int) post('id_utilisateur');

    switch ($action) {
        case 'creer_compte':
            $nom = post('nom'); $prenom = post('prenom'); $email = mb_strtolower(post('email'));
            $role = post('role'); $mdp = (string) ($_POST['mot_de_passe'] ?? '');
            if ($nom === '' || $prenom === '') $erreurs[] = 'Nom et prénom sont obligatoires.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = 'Adresse e-mail invalide.';
            if (!isset(ROLES[$role])) $erreurs[] = 'Rôle inconnu.';
            if (strlen($mdp) < 8) $erreurs[] = 'Le mot de passe provisoire doit contenir au moins 8 caractères.';
            if (!$erreurs) {
                $dup = $pdo->prepare('SELECT 1 FROM utilisateurs WHERE email = ?');
                $dup->execute([$email]);
                if ($dup->fetchColumn()) {
                    $erreurs[] = 'Cette adresse e-mail est déjà utilisée.';   // RG-02
                } else {
                    $pdo->prepare('INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$nom, $prenom, $email, password_hash($mdp, PASSWORD_DEFAULT), $role]);
                    flash('success', 'Compte créé pour ' . $prenom . ' ' . $nom . '.');
                    redirect('admin_modification.php?section=comptes');
                }
            }
            break;

        case 'changer_role':
        case 'basculer_actif':
        case 'reinitialiser_mdp':
            if ($cible === $user['id']) {
                flash('error', 'Vous ne pouvez pas modifier votre propre compte depuis cette page.');
                redirect('admin_modification.php?section=comptes');
            }
            $st = $pdo->prepare('SELECT * FROM utilisateurs WHERE id_utilisateur = ?');
            $st->execute([$cible]);
            if (!($c = $st->fetch())) {
                flash('error', 'Compte introuvable.');
                redirect('admin_modification.php?section=comptes');
            }
            if ($action === 'changer_role') {
                $role = post('role');
                if (!isset(ROLES[$role])) {
                    flash('error', 'Rôle inconnu.');
                } else {
                    $pdo->prepare('UPDATE utilisateurs SET role = ? WHERE id_utilisateur = ?')->execute([$role, $cible]);
                    flash('success', 'Rôle modifié.');
                }
            } elseif ($action === 'basculer_actif') {
                $pdo->prepare('UPDATE utilisateurs SET actif = 1 - actif WHERE id_utilisateur = ?')->execute([$cible]);
                flash('success', (int) $c['actif'] ? 'Compte désactivé.' : 'Compte réactivé.');
            } else {
                $mdp = (string) ($_POST['mot_de_passe'] ?? '');
                if (strlen($mdp) < 8) {
                    flash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
                } else {
                    $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id_utilisateur = ?')
                        ->execute([password_hash($mdp, PASSWORD_DEFAULT), $cible]);
                    flash('success', 'Mot de passe réinitialisé.');
                }
            }
            redirect('admin_modification.php?section=comptes');

        case 'creer_filiere':
        case 'modifier_filiere':
            $code = strtoupper(post('code')); $nom = post('nom'); $frais = post('frais_inscription');
            $actif = isset($_POST['actif']) ? 1 : 0;
            if (!preg_match('/^[A-Z0-9]{2,20}$/', $code)) $erreurs[] = 'Le code doit contenir 2 à 20 lettres ou chiffres.';
            if ($nom === '' || mb_strlen($nom) > 120) $erreurs[] = 'Le nom de la filière est obligatoire.';
            if (!ctype_digit($frais)) $erreurs[] = 'Les frais doivent être un nombre entier de FCFA.';
            if (!$erreurs) {
                try {
                    if ($action === 'creer_filiere') {
                        $pdo->prepare('INSERT INTO filieres (code, nom, frais_inscription, actif) VALUES (?, ?, ?, 1)')->execute([$code, $nom, $frais]);
                        flash('success', 'Filière ajoutée.');
                    } else {
                        $pdo->prepare('UPDATE filieres SET code = ?, nom = ?, frais_inscription = ?, actif = ? WHERE id_filiere = ?')
                            ->execute([$code, $nom, $frais, $actif, (int) post('id_filiere')]);
                        flash('success', 'Filière modifiée.');
                    }
                    redirect('admin_modification.php?section=filieres');
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $erreurs[] = 'Ce code de filière existe déjà.';
                    } else {
                        throw $e;
                    }
                }
            }
            $section = 'filieres';
            break;
    }
}

$utilisateurs = $pdo->query('SELECT * FROM utilisateurs ORDER BY role, nom, prenom')->fetchAll();
$filieres = $pdo->query('SELECT * FROM filieres ORDER BY nom')->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="card">
  <h1>Administration</h1>
  <p><a class="btn <?= $section === 'comptes' ? '' : 'btn-light' ?>" href="admin_modification.php?section=comptes">Comptes et accès</a>
     <a class="btn <?= $section === 'filieres' ? '' : 'btn-light' ?>" href="admin_modification.php?section=filieres">Filières et frais</a></p>
  <?php if ($erreurs): ?>
    <div class="alert alert-error"><ul class="errors"><?php foreach ($erreurs as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
</section>

<?php if ($section === 'comptes'): ?>
<section class="card">
  <h2>Créer un compte du personnel</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="creer_compte">
    <div class="row">
      <div><label for="c_nom">Nom</label><input type="text" id="c_nom" name="nom" required></div>
      <div><label for="c_prenom">Prénom</label><input type="text" id="c_prenom" name="prenom" required></div>
      <div><label for="c_email">E-mail</label><input type="email" id="c_email" name="email" required></div>
    </div>
    <div class="row">
      <div><label for="c_role">Rôle</label>
        <select id="c_role" name="role"><?php foreach (ROLES as $k => $lib): ?><option value="<?= h($k) ?>"<?= $k === 'scolarite' ? ' selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?></select></div>
      <div><label for="c_mdp">Mot de passe provisoire</label><input type="password" id="c_mdp" name="mot_de_passe" minlength="8" required autocomplete="new-password"></div>
    </div>
    <div class="actions"><button class="btn" type="submit">Créer le compte</button></div>
  </form>
</section>

<section class="card">
  <h2>Comptes existants (<?= count($utilisateurs) ?>)</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>État</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($utilisateurs as $c): $moi = (int) $c['id_utilisateur'] === $user['id']; ?>
      <tr>
        <td><?= h($c['prenom'] . ' ' . $c['nom']) ?><?= $moi ? ' <small class="muted">(vous)</small>' : '' ?></td>
        <td><?= h($c['email']) ?></td>
        <td><?= h(ROLES[$c['role']]) ?></td>
        <td><?= (int) $c['actif'] ? '<span class="badge badge-green">Actif</span>' : '<span class="badge badge-red">Désactivé</span>' ?></td>
        <td>
          <?php if ($moi): ?><small class="muted">—</small><?php else: ?>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="changer_role"><input type="hidden" name="id_utilisateur" value="<?= (int) $c['id_utilisateur'] ?>">
            <select name="role" aria-label="Rôle de <?= h($c['nom']) ?>" style="width:auto">
              <?php foreach (ROLES as $k => $lib): ?><option value="<?= h($k) ?>"<?= $k === $c['role'] ? ' selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-small btn-light" type="submit">Changer</button>
          </form>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="basculer_actif"><input type="hidden" name="id_utilisateur" value="<?= (int) $c['id_utilisateur'] ?>">
            <button class="btn btn-small <?= (int) $c['actif'] ? 'btn-danger' : '' ?>" type="submit"><?= (int) $c['actif'] ? 'Désactiver' : 'Réactiver' ?></button>
          </form>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="reinitialiser_mdp"><input type="hidden" name="id_utilisateur" value="<?= (int) $c['id_utilisateur'] ?>">
            <input type="password" name="mot_de_passe" placeholder="Nouveau mot de passe" minlength="8" style="width:11rem" aria-label="Nouveau mot de passe pour <?= h($c['nom']) ?>" autocomplete="new-password">
            <button class="btn btn-small btn-light" type="submit">Réinitialiser</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>

<?php else: ?>
<section class="card">
  <h2>Ajouter une filière</h2>
  <form method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="creer_filiere">
    <div class="row">
      <div><label for="n_code">Code</label><input type="text" id="n_code" name="code" maxlength="20" required></div>
      <div><label for="n_nom">Nom</label><input type="text" id="n_nom" name="nom" maxlength="120" required></div>
      <div><label for="n_frais">Frais d’inscription (FCFA)</label><input type="number" id="n_frais" name="frais_inscription" min="0" step="1" required></div>
    </div>
    <div class="actions"><button class="btn" type="submit">Ajouter</button></div>
  </form>
</section>
<section class="card">
  <h2>Filières existantes</h2>
  <p class="hint">Désactiver une filière la retire des choix proposés aux nouveaux étudiants sans toucher aux dossiers existants.</p>
  <div class="table-wrap"><table>
    <thead><tr><th>Code</th><th>Nom</th><th>Frais (FCFA)</th><th>Active</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($filieres as $f): ?>
      <tr>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="modifier_filiere"><input type="hidden" name="id_filiere" value="<?= (int) $f['id_filiere'] ?>">
          <td><input type="text" name="code" value="<?= h($f['code']) ?>" maxlength="20" style="width:6rem" aria-label="Code"></td>
          <td><input type="text" name="nom" value="<?= h($f['nom']) ?>" maxlength="120" aria-label="Nom"></td>
          <td><input type="number" name="frais_inscription" value="<?= (int) $f['frais_inscription'] ?>" min="0" step="1" style="width:9rem" aria-label="Frais"></td>
          <td><input type="checkbox" name="actif" value="1"<?= (int) $f['actif'] ? ' checked' : '' ?> aria-label="Active"></td>
          <td><button class="btn btn-small" type="submit">Enregistrer</button></td>
        </form>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
