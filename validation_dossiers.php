<?php
/* BF-08 : Validation ou rejet des dossiers par l'agent de scolarité. RG-06, RG-08, RG-09, RG-11. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Validation des dossiers';
$user = require_login(['scolarite']); // RG-08 : seul un agent de scolarité valide ou rejette
$pdo = db();

const A_DECIDER = "('paiement_confirme','en_examen')";

$idDetail = (int) ($_GET['id'] ?? 0);
$ins = null;
if ($idDetail) {
    $st = $pdo->prepare(
        'SELECT i.*, f.nom AS filiere, u.nom, u.prenom
           FROM inscriptions i JOIN filieres f ON f.id_filiere = i.id_filiere
           JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
          WHERE i.id_inscription = ? AND i.statut IN ' . A_DECIDER
    );
    $st->execute([$idDetail]);
    $ins = $st->fetch() ?: null;
    if (!$ins) {
        flash('error', 'Dossier introuvable ou déjà décidé.');
        redirect('validation_dossiers.php');
    }
}

if ($ins && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $decision = post('decision');
    $motif = post('motif');
    $idIns = (int) $ins['id_inscription'];
    $pieces = pieces_du_dossier($pdo, $idIns);

    if (!in_array($decision, ['valider', 'corriger', 'rejeter'], true)) {
        flash('error', 'Décision inconnue.');
    } elseif ($decision === 'valider' && ($pb = problemes_dossier($pieces))) {
        // RG-09 : un dossier incomplet ou non conforme ne peut pas être validé
        flash('error', 'Validation impossible : ' . implode(' ; ', $pb) . '.');
    } elseif ($decision !== 'valider' && ($motif === '' || mb_strlen($motif) > 500)) {
        flash('error', 'Le motif est obligatoire pour une correction ou un rejet (500 caractères maximum).');
    } else {
        $pdo->beginTransaction();
        $nouveau = ['valider' => 'valide', 'corriger' => 'correction_demandee', 'rejeter' => 'rejete'][$decision];
        $comm = match ($decision) {
            'valider' => 'Dossier validé',
            'corriger' => 'Corrections demandées : ' . $motif,
            'rejeter' => 'Dossier rejeté : ' . $motif,
        };
        changer_statut($pdo, $idIns, $nouveau, $user['id'], mb_substr($comm, 0, 250));
        $pdo->prepare('UPDATE inscriptions SET motif_decision = ?, id_agent_decision = ?, date_decision = NOW() WHERE id_inscription = ?')
            ->execute([$decision === 'valider' ? null : $motif, $user['id'], $idIns]);
        $msg = match ($decision) {
            'valider'  => 'Félicitations : votre inscription administrative est validée.',
            'corriger' => 'Des corrections sont demandées sur votre dossier : ' . $motif,
            'rejeter'  => 'Votre dossier a été rejeté : ' . $motif,
        };
        notifier($pdo, (int) $ins['id_etudiant'], $msg);
        $pdo->commit();
        flash('success', 'Décision enregistrée : l’étudiant est notifié.');
        redirect('validation_dossiers.php');
    }
    redirect('validation_dossiers.php?id=' . $idIns);
}

if ($ins) {
    $pieces = pieces_du_dossier($pdo, (int) $ins['id_inscription']);
    $problemes = problemes_dossier($pieces);
} else {
    $liste = $pdo->query(
        'SELECT i.id_inscription, i.statut, i.date_soumission, u.nom, u.prenom, f.nom AS filiere
           FROM inscriptions i JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
           JOIN filieres f ON f.id_filiere = i.id_filiere
          WHERE i.statut IN ' . A_DECIDER . ' ORDER BY i.date_soumission'
    )->fetchAll();
    $decides = $pdo->query(
        "SELECT i.statut, i.date_decision, u.nom, u.prenom
           FROM inscriptions i JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
          WHERE i.statut IN ('valide','rejete','correction_demandee') AND i.id_agent_decision IS NOT NULL
          ORDER BY i.date_decision DESC LIMIT 10"
    )->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>
<?php if (!$ins): ?>
<section class="card">
  <h1>Dossiers à décider</h1>
  <?php if (!$liste): ?>
    <div class="alert alert-info">Aucun dossier en attente de décision.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Soumis le</th><th>Étudiant</th><th>Filière</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($liste as $d): ?>
      <tr>
        <td><?= h(fdate($d['date_soumission'], true)) ?></td>
        <td><?= h($d['prenom'] . ' ' . $d['nom']) ?></td>
        <td><?= h($d['filiere']) ?></td>
        <td><?= badge($d['statut']) ?></td>
        <td>
          <a class="btn btn-small btn-light" href="verification_dossiers.php?id=<?= (int) $d['id_inscription'] ?>">Vérifier les pièces</a>
          <a class="btn btn-small" href="validation_dossiers.php?id=<?= (int) $d['id_inscription'] ?>">Décider</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php if ($decides): ?>
<section class="card">
  <h2>Dernières décisions</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Date</th><th>Étudiant</th><th>Décision</th></tr></thead>
    <tbody>
    <?php foreach ($decides as $d): ?>
      <tr><td><?= h(fdate($d['date_decision'], true)) ?></td><td><?= h($d['prenom'] . ' ' . $d['nom']) ?></td><td><?= badge($d['statut']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>

<?php else: ?>
<section class="card">
  <h1>Décision pour <?= h($ins['prenom'] . ' ' . $ins['nom']) ?></h1>
  <p><?= h($ins['filiere']) ?> · année <?= h($ins['annee_academique']) ?> · <?= badge($ins['statut']) ?></p>

  <h2>Résultat de la vérification des pièces</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Pièce</th><th>État</th><th>Commentaire</th></tr></thead>
    <tbody>
    <?php foreach ($pieces as $p): ?>
      <tr>
        <td><?= h($p['libelle']) ?></td>
        <td><?php if ($p['id_piece']): ?><?= badge_conformite($p['conforme']) ?><?php else: ?><span class="badge badge-<?= (int) $p['obligatoire'] ? 'red' : 'gray' ?>">Non déposée</span><?php endif; ?></td>
        <td><?= h($p['commentaire']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>

  <?php if ($problemes): ?>
    <div class="alert alert-warning" style="margin-top:1rem"><strong>Le dossier ne peut pas être validé :</strong>
      <ul class="errors"><?php foreach ($problemes as $pb): ?><li><?= h($pb) ?></li><?php endforeach; ?></ul>
      <a href="verification_dossiers.php?id=<?= (int) $ins['id_inscription'] ?>">Retourner à la vérification des pièces</a></div>
  <?php else: ?>
    <div class="alert alert-success" style="margin-top:1rem">Toutes les pièces sont déposées et conformes : le dossier peut être validé.</div>
  <?php endif; ?>
</section>

<section class="card">
  <h2>Décision</h2>
  <form method="post" class="inline" onsubmit="return confirm('Valider définitivement ce dossier ?');">
    <?= csrf_field() ?>
    <input type="hidden" name="decision" value="valider">
    <button class="btn" type="submit"<?= $problemes ? ' disabled' : '' ?>>Valider le dossier</button>
  </form>
  <form method="post" style="margin-top:1rem">
    <?= csrf_field() ?>
    <label for="motif">Motif (obligatoire pour demander des corrections ou rejeter)</label>
    <textarea id="motif" name="motif" maxlength="500"></textarea>
    <div class="actions">
      <button class="btn btn-coral" type="submit" name="decision" value="corriger">Demander des corrections</button>
      <button class="btn btn-danger" type="submit" name="decision" value="rejeter" onclick="return confirm('Rejeter ce dossier ?');">Rejeter le dossier</button>
      <a href="validation_dossiers.php">Retour à la liste</a>
    </div>
  </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
