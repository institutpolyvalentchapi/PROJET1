<?php
/* BF-09 : Modification de l'inscription par l'étudiant (avant soumission ou après demande de corrections). */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Modifier l’inscription';
$user = require_login(['etudiant']);
$pdo = db();

$ins = dossier_etudiant($pdo, $user['id']);
if (!$ins) {
    flash('info', 'Vous n’avez pas encore de dossier à modifier.');
    redirect('inscription.php');
}
$id = (int) $ins['id_inscription'];
$modifiable = dossier_modifiable($ins);

// Le changement de filière modifie le montant : impossible une fois un paiement déclaré
$st = $pdo->prepare("SELECT COUNT(*) FROM paiements WHERE id_inscription = ? AND statut IN ('en_attente','confirme')");
$st->execute([$id]);
$paiementDeclare = (int) $st->fetchColumn() > 0;

$filieres = $pdo->query('SELECT id_filiere, nom, frais_inscription FROM filieres WHERE actif = 1 ORDER BY nom')->fetchAll();
$erreurs = [];
$v = [
    'id_filiere' => (string) $ins['id_filiere'], 'date_naissance' => $ins['date_naissance'], 'lieu_naissance' => $ins['lieu_naissance'],
    'sexe' => $ins['sexe'], 'nationalite' => $ins['nationalite'], 'adresse' => $ins['adresse'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (!$modifiable) {
        flash('error', 'Votre dossier est en cours de traitement : il ne peut plus être modifié.');
        redirect('modifier_inscription.php');
    }
    foreach ($v as $k => $_) {
        $v[$k] = post($k);
    }
    if ($paiementDeclare) {
        $v['id_filiere'] = (string) $ins['id_filiere']; // filière verrouillée
    }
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
    $ok = (string) $ins['id_filiere'] === $v['id_filiere'];
    foreach ($filieres as $f) {
        if ((string) $f['id_filiere'] === $v['id_filiere']) $ok = true;
    }
    if (!$ok) $erreurs[] = 'Choisissez une filière dans la liste.';

    if (!$erreurs) {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE inscriptions SET id_filiere = ?, date_naissance = ?, lieu_naissance = ?, sexe = ?, nationalite = ?, adresse = ?
                        WHERE id_inscription = ?')
            ->execute([$v['id_filiere'], $v['date_naissance'], $v['lieu_naissance'], $v['sexe'], $v['nationalite'], $v['adresse'], $id]);
        historiser($pdo, $id, $ins['statut'], $ins['statut'], $user['id'], 'Informations modifiées par l’étudiant');
        $pdo->commit();
        flash('success', 'Vos informations ont été mises à jour.');
        redirect('modifier_inscription.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<section class="card">
  <h1>Modifier mon inscription</h1>
  <p>Statut : <?= badge($ins['statut']) ?> · Année <?= h($ins['annee_academique']) ?></p>
  <?php if (!$modifiable): ?>
    <div class="alert alert-info">Votre dossier est en cours de traitement ou déjà décidé : les informations sont en lecture seule.</div>
  <?php elseif ($paiementDeclare): ?>
    <div class="alert alert-info">Un paiement est déjà déclaré : la filière ne peut plus être changée, car le montant en dépend.</div>
  <?php endif; ?>
  <?php if ($erreurs): ?>
    <div class="alert alert-error"><ul class="errors"><?php foreach ($erreurs as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
  <?php $ro = $modifiable ? '' : ' disabled'; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <label for="id_filiere">Filière</label>
    <select id="id_filiere" name="id_filiere"<?= ($modifiable && !$paiementDeclare) ? '' : ' disabled' ?>>
      <?php foreach ($filieres as $f): ?>
        <option value="<?= (int) $f['id_filiere'] ?>"<?= $v['id_filiere'] === (string) $f['id_filiere'] ? ' selected' : '' ?>>
          <?= h($f['nom']) ?> (<?= h(fcfa($f['frais_inscription'])) ?>)</option>
      <?php endforeach; ?>
      <?php if (!in_array((string) $ins['id_filiere'], array_map(fn($f) => (string) $f['id_filiere'], $filieres), true)): ?>
        <option value="<?= (int) $ins['id_filiere'] ?>" selected><?= h($ins['filiere']) ?></option>
      <?php endif; ?>
    </select>
    <div class="row">
      <div><label for="date_naissance">Date de naissance</label>
        <input type="date" id="date_naissance" name="date_naissance" value="<?= h($v['date_naissance']) ?>" max="<?= date('Y-m-d') ?>"<?= $ro ?>></div>
      <div><label for="lieu_naissance">Lieu de naissance</label>
        <input type="text" id="lieu_naissance" name="lieu_naissance" value="<?= h($v['lieu_naissance']) ?>"<?= $ro ?>></div>
    </div>
    <div class="row">
      <div><label for="sexe">Sexe</label>
        <select id="sexe" name="sexe"<?= $ro ?>>
          <option value="M"<?= $v['sexe'] === 'M' ? ' selected' : '' ?>>Masculin</option>
          <option value="F"<?= $v['sexe'] === 'F' ? ' selected' : '' ?>>Féminin</option>
        </select></div>
      <div><label for="nationalite">Nationalité</label>
        <input type="text" id="nationalite" name="nationalite" value="<?= h($v['nationalite']) ?>"<?= $ro ?>></div>
    </div>
    <label for="adresse">Adresse</label>
    <input type="text" id="adresse" name="adresse" value="<?= h($v['adresse']) ?>"<?= $ro ?>>
    <div class="actions">
      <?php if ($modifiable): ?><button class="btn" type="submit">Enregistrer les modifications</button><?php endif; ?>
      <a href="depot_dossier.php">Retour au dépôt du dossier</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
