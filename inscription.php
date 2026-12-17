<?php
/* BF-03 : Inscription de l'étudiant (ouverture du dossier). RG-03, RG-04. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Inscription';
$user = require_login(['etudiant']);
$pdo = db();

if (dossier_etudiant($pdo, $user['id'])) {
    flash('info', 'Votre dossier est déjà ouvert pour ' . annee_academique() . '. Poursuivez avec le dépôt des pièces.');
    redirect('depot_dossier.php');
}

$filieres = $pdo->query('SELECT id_filiere, nom, frais_inscription FROM filieres WHERE actif = 1 ORDER BY nom')->fetchAll();
$erreurs = [];
$v = ['id_filiere' => '', 'date_naissance' => '', 'lieu_naissance' => '', 'sexe' => '', 'nationalite' => '', 'adresse' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($v as $k => $_) {
        $v[$k] = post($k);
    }
    // RG-03 : tous les champs obligatoires renseignés
    foreach (['date_naissance' => 'La date de naissance', 'lieu_naissance' => 'Le lieu de naissance',
              'nationalite' => 'La nationalité', 'adresse' => 'L’adresse'] as $k => $lib) {
        if ($v[$k] === '') $erreurs[] = $lib . ' est obligatoire.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $v['date_naissance']);
    if ($v['date_naissance'] !== '' && (!$d || $d->format('Y-m-d') !== $v['date_naissance'] || $d >= new DateTime('today'))) {
        $erreurs[] = 'La date de naissance n’est pas valide.';
    }
    if (!in_array($v['sexe'], ['M', 'F'], true)) $erreurs[] = 'Choisissez le sexe.';
    foreach (['lieu_naissance' => 100, 'nationalite' => 60, 'adresse' => 255] as $k => $max) {
        if (mb_strlen($v[$k]) > $max) $erreurs[] = 'Un champ dépasse ' . $max . ' caractères.';
    }
    // RG-04 : une filière doit être choisie
    $filiereOk = false;
    foreach ($filieres as $f) {
        if ((string) $f['id_filiere'] === $v['id_filiere']) $filiereOk = true;
    }
    if (!$filiereOk) $erreurs[] = 'Choisissez une filière dans la liste.';

    if (!$erreurs) {
        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO inscriptions (id_etudiant, id_filiere, annee_academique, date_naissance, lieu_naissance, sexe, nationalite, adresse)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$user['id'], $v['id_filiere'], annee_academique(), $v['date_naissance'], $v['lieu_naissance'],
                    $v['sexe'], $v['nationalite'], $v['adresse']]);
        historiser($pdo, (int) $pdo->lastInsertId(), null, 'brouillon', $user['id'], 'Ouverture du dossier');
        $pdo->commit();
        flash('success', 'Votre dossier est ouvert. Déposez maintenant vos pièces justificatives.');
        redirect('depot_dossier.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="card">
  <h1>Inscription · année <?= h(annee_academique()) ?></h1>
  <p class="muted">Étape 1 sur 3 : vos informations. Ensuite, vous déposerez vos pièces puis déclarerez le paiement.</p>
  <?php if ($erreurs): ?>
    <div class="alert alert-error"><ul class="errors"><?php foreach ($erreurs as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label for="id_filiere">Filière souhaitée</label>
    <select id="id_filiere" name="id_filiere" required>
      <option value="">— Choisir une filière —</option>
      <?php foreach ($filieres as $f): ?>
        <option value="<?= (int) $f['id_filiere'] ?>"<?= $v['id_filiere'] === (string) $f['id_filiere'] ? ' selected' : '' ?>>
          <?= h($f['nom']) ?> (frais : <?= h(fcfa($f['frais_inscription'])) ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <div class="row">
      <div><label for="date_naissance">Date de naissance</label>
        <input type="date" id="date_naissance" name="date_naissance" value="<?= h($v['date_naissance']) ?>" max="<?= date('Y-m-d') ?>" required></div>
      <div><label for="lieu_naissance">Lieu de naissance</label>
        <input type="text" id="lieu_naissance" name="lieu_naissance" value="<?= h($v['lieu_naissance']) ?>" required></div>
    </div>
    <div class="row">
      <div><label for="sexe">Sexe</label>
        <select id="sexe" name="sexe" required>
          <option value="">—</option>
          <option value="M"<?= $v['sexe'] === 'M' ? ' selected' : '' ?>>Masculin</option>
          <option value="F"<?= $v['sexe'] === 'F' ? ' selected' : '' ?>>Féminin</option>
        </select></div>
      <div><label for="nationalite">Nationalité</label>
        <input type="text" id="nationalite" name="nationalite" value="<?= h($v['nationalite']) ?>" required></div>
    </div>
    <label for="adresse">Adresse</label>
    <input type="text" id="adresse" name="adresse" value="<?= h($v['adresse']) ?>" required>
    <div class="actions">
      <button class="btn" type="submit">Enregistrer et continuer</button>
      <a href="index.php">Annuler</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
