<?php
/* BF-05 : Vérification des dossiers par l'agent de scolarité (examen pièce par pièce). RG-06, RG-08. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Vérification des dossiers';
$user = require_login(['scolarite']);
$pdo = db();

// RG-06 : la scolarité ne voit que les dossiers dont le paiement est confirmé
const A_TRAITER = "('paiement_confirme','en_examen')";

$idDetail = (int) ($_GET['id'] ?? 0);
$ins = null;
if ($idDetail) {
    $st = $pdo->prepare(
        'SELECT i.*, f.nom AS filiere, u.nom, u.prenom, u.email, u.telephone
           FROM inscriptions i JOIN filieres f ON f.id_filiere = i.id_filiere
           JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
          WHERE i.id_inscription = ? AND i.statut IN ' . A_TRAITER
    );
    $st->execute([$idDetail]);
    $ins = $st->fetch() ?: null;
    if (!$ins) {
        flash('error', 'Dossier introuvable ou non disponible pour la vérification.');
        redirect('verification_dossiers.php');
    }
}

if ($ins && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $pieces = pieces_du_dossier($pdo, (int) $ins['id_inscription']);
    $pdo->beginTransaction();
    $maj = $pdo->prepare('UPDATE pieces SET conforme = ?, commentaire = ? WHERE id_piece = ? AND id_inscription = ?');
    foreach ($pieces as $p) {
        if ($p['id_piece'] === null) continue;
        $c = $_POST['conforme'][$p['id_piece']] ?? '';
        $com = trim((string) ($_POST['commentaire'][$p['id_piece']] ?? ''));
        $conforme = $c === '1' ? 1 : ($c === '0' ? 0 : null);
        $maj->execute([$conforme, $com !== '' ? mb_substr($com, 0, 250) : null, $p['id_piece'], $ins['id_inscription']]);
    }
    if ($ins['statut'] === 'paiement_confirme') {
        changer_statut($pdo, (int) $ins['id_inscription'], 'en_examen', $user['id'], 'Examen des pièces commencé');
    }
    $pdo->commit();
    flash('success', 'Vérification enregistrée. Vous pouvez maintenant décider du dossier.');
    redirect('validation_dossiers.php?id=' . (int) $ins['id_inscription']);
}

if ($ins) {
    $pieces = pieces_du_dossier($pdo, (int) $ins['id_inscription']);
} else {
    $liste = $pdo->query(
        'SELECT i.id_inscription, i.statut, i.date_soumission, u.nom, u.prenom, f.nom AS filiere,
                (SELECT COUNT(*) FROM pieces p WHERE p.id_inscription = i.id_inscription) AS nb_pieces,
                (SELECT COUNT(*) FROM pieces p WHERE p.id_inscription = i.id_inscription AND p.conforme IS NOT NULL) AS nb_examinees
           FROM inscriptions i JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
           JOIN filieres f ON f.id_filiere = i.id_filiere
          WHERE i.statut IN ' . A_TRAITER . ' ORDER BY i.date_soumission'
    )->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>
<?php if (!$ins): ?>
<section class="card">
  <h1>Dossiers à vérifier</h1>
  <?php if (!$liste): ?>
    <div class="alert alert-info">Aucun dossier en attente : les dossiers apparaissent ici après la confirmation du paiement par la comptabilité.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Soumis le</th><th>Étudiant</th><th>Filière</th><th>Pièces examinées</th><th>Statut</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($liste as $d): ?>
      <tr>
        <td><?= h(fdate($d['date_soumission'], true)) ?></td>
        <td><?= h($d['prenom'] . ' ' . $d['nom']) ?></td>
        <td><?= h($d['filiere']) ?></td>
        <td><?= (int) $d['nb_examinees'] ?> / <?= (int) $d['nb_pieces'] ?></td>
        <td><?= badge($d['statut']) ?></td>
        <td><a class="btn btn-small" href="verification_dossiers.php?id=<?= (int) $d['id_inscription'] ?>">Examiner</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php else: ?>
<section class="card">
  <h1>Dossier de <?= h($ins['prenom'] . ' ' . $ins['nom']) ?></h1>
  <dl class="info">
    <dt>Filière</dt><dd><?= h($ins['filiere']) ?> · année <?= h($ins['annee_academique']) ?></dd>
    <dt>Né(e) le</dt><dd><?= h(fdate($ins['date_naissance'])) ?> à <?= h($ins['lieu_naissance']) ?> · <?= $ins['sexe'] === 'F' ? 'Féminin' : 'Masculin' ?></dd>
    <dt>Nationalité</dt><dd><?= h($ins['nationalite']) ?></dd>
    <dt>Adresse</dt><dd><?= h($ins['adresse']) ?></dd>
    <dt>Contact</dt><dd><?= h($ins['email']) ?><?= $ins['telephone'] ? ' · ' . h($ins['telephone']) : '' ?></dd>
    <dt>Statut</dt><dd><?= badge($ins['statut']) ?></dd>
  </dl>
</section>

<section class="card">
  <h2>Examen des pièces</h2>
  <form method="post">
    <?= csrf_field() ?>
    <div class="table-wrap"><table>
      <thead><tr><th>Pièce</th><th>Fichier</th><th>Conformité</th><th>Commentaire</th></tr></thead>
      <tbody>
      <?php foreach ($pieces as $p): ?>
        <tr>
          <td><?= h($p['libelle']) ?><?= (int) $p['obligatoire'] ? '' : ' <small class="muted">(facultative)</small>' ?></td>
          <?php if ($p['id_piece']): $n = (int) $p['id_piece']; ?>
            <td><a href="telecharger_piece.php?id=<?= $n ?>" target="_blank" rel="noopener"><?= h($p['nom_original']) ?></a></td>
            <td>
              <label style="margin:0;font-weight:400"><input type="radio" name="conforme[<?= $n ?>]" value="1"<?= $p['conforme'] !== null && (int) $p['conforme'] === 1 ? ' checked' : '' ?>> Conforme</label>
              <label style="margin:0;font-weight:400"><input type="radio" name="conforme[<?= $n ?>]" value="0"<?= $p['conforme'] !== null && (int) $p['conforme'] === 0 ? ' checked' : '' ?>> Non conforme</label>
            </td>
            <td><input type="text" name="commentaire[<?= $n ?>]" value="<?= h($p['commentaire']) ?>" maxlength="250" aria-label="Commentaire sur <?= h($p['libelle']) ?>"></td>
          <?php else: ?>
            <td colspan="3"><span class="badge badge-<?= (int) $p['obligatoire'] ? 'red' : 'gray' ?>">Non déposée</span></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <div class="actions">
      <button class="btn" type="submit">Enregistrer la vérification</button>
      <a href="verification_dossiers.php">Retour à la liste</a>
    </div>
  </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
