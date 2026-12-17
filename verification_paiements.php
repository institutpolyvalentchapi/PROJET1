<?php
/* BF-07 : Vérification des paiements par l'agent de comptabilité. RG-06, RG-07, BNF-09. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Vérification des paiements';
$user = require_login(['comptable']); // RG-07 : seul un agent comptable confirme un paiement
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $idPaiement = (int) post('id_paiement');
    $decision = post('decision');
    $motif = post('motif');

    if (!in_array($decision, ['confirmer', 'refuser'], true)) {
        flash('error', 'Décision inconnue.');
        redirect('verification_paiements.php');
    }
    if ($decision === 'refuser' && ($motif === '' || mb_strlen($motif) > 200)) {
        flash('error', 'Indiquez le motif du refus (200 caractères maximum).');
        redirect('verification_paiements.php');
    }

    $pdo->beginTransaction();
    $st = $pdo->prepare(
        "SELECT p.*, i.id_etudiant, i.statut AS statut_dossier
           FROM paiements p JOIN inscriptions i ON i.id_inscription = p.id_inscription
          WHERE p.id_paiement = ? AND p.statut = 'en_attente' FOR UPDATE"
    );
    $st->execute([$idPaiement]);
    $p = $st->fetch();

    if (!$p || $p['statut_dossier'] !== 'soumis') {
        $pdo->rollBack();
        flash('error', 'Ce paiement a déjà été traité ou son dossier n’a pas été soumis.');
        redirect('verification_paiements.php');
    }

    if ($decision === 'confirmer') {
        $pdo->prepare("UPDATE paiements SET statut = 'confirme', id_comptable = ?, date_verification = NOW() WHERE id_paiement = ?")
            ->execute([$user['id'], $idPaiement]);
        // RG-06 : le dossier est transmis à la scolarité après confirmation du paiement
        changer_statut($pdo, (int) $p['id_inscription'], 'paiement_confirme', $user['id'], 'Paiement confirmé, dossier transmis à la scolarité');
        notifier($pdo, (int) $p['id_etudiant'], 'Votre paiement a été confirmé. Votre dossier est transmis à la scolarité.');
        flash('success', 'Paiement confirmé : le dossier est transmis à la scolarité.');
    } else {
        $pdo->prepare("UPDATE paiements SET statut = 'refuse', motif_refus = ?, id_comptable = ?, date_verification = NOW() WHERE id_paiement = ?")
            ->execute([$motif, $user['id'], $idPaiement]);
        $pdo->prepare('UPDATE inscriptions SET motif_decision = ? WHERE id_inscription = ?')
            ->execute(['Paiement refusé : ' . $motif, $p['id_inscription']]);
        changer_statut($pdo, (int) $p['id_inscription'], 'correction_demandee', $user['id'], 'Paiement refusé : ' . $motif);
        notifier($pdo, (int) $p['id_etudiant'], 'Votre paiement a été refusé : ' . $motif . ' Déclarez-le à nouveau puis soumettez votre dossier.');
        flash('success', 'Paiement refusé : l’étudiant a été notifié.');
    }
    $pdo->commit();
    redirect('verification_paiements.php');
}

$attente = $pdo->query(
    "SELECT p.*, u.nom, u.prenom, f.nom AS filiere
       FROM paiements p
       JOIN inscriptions i ON i.id_inscription = p.id_inscription
       JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
       JOIN filieres f ON f.id_filiere = i.id_filiere
      WHERE p.statut = 'en_attente' AND i.statut = 'soumis'
      ORDER BY p.date_paiement"
)->fetchAll();

$traites = $pdo->query(
    "SELECT p.*, u.nom, u.prenom, c.nom AS cnom, c.prenom AS cprenom
       FROM paiements p
       JOIN inscriptions i ON i.id_inscription = p.id_inscription
       JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
       LEFT JOIN utilisateurs c ON c.id_utilisateur = p.id_comptable
      WHERE p.statut IN ('confirme','refuse')
      ORDER BY p.date_verification DESC LIMIT 15"
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="card">
  <h1>Paiements à vérifier</h1>
  <p class="muted">Comparez la référence avec votre relevé (Mobile Money, banque ou caisse) avant de confirmer.</p>
  <?php if (!$attente): ?>
    <div class="alert alert-info">Aucun paiement en attente de vérification.</div>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Déclaré le</th><th>Étudiant</th><th>Filière</th><th>Mode</th><th>Référence</th><th class="num">Montant</th><th>Décision</th></tr></thead>
    <tbody>
    <?php foreach ($attente as $p): ?>
      <tr>
        <td><?= h(fdate($p['date_paiement'], true)) ?></td>
        <td><?= h($p['prenom'] . ' ' . $p['nom']) ?></td>
        <td><?= h($p['filiere']) ?></td>
        <td><?= h(MODES_PAIEMENT[$p['mode_paiement']]) ?></td>
        <td><strong><?= h($p['reference']) ?></strong></td>
        <td class="num"><?= h(fcfa($p['montant'])) ?></td>
        <td>
          <form method="post" class="inline" onsubmit="return confirm('Confirmer ce paiement ?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id_paiement" value="<?= (int) $p['id_paiement'] ?>">
            <input type="hidden" name="decision" value="confirmer">
            <button class="btn btn-small" type="submit">Confirmer</button>
          </form>
          <form method="post" style="margin-top:.4rem">
            <?= csrf_field() ?>
            <input type="hidden" name="id_paiement" value="<?= (int) $p['id_paiement'] ?>">
            <input type="hidden" name="decision" value="refuser">
            <input type="text" name="motif" placeholder="Motif du refus" maxlength="200" aria-label="Motif du refus" required>
            <button class="btn btn-small btn-danger" type="submit" style="margin-top:.3rem">Refuser</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php if ($traites): ?>
<section class="card">
  <h2>Derniers paiements traités</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Vérifié le</th><th>Étudiant</th><th>Référence</th><th class="num">Montant</th><th>Résultat</th><th>Par</th></tr></thead>
    <tbody>
    <?php foreach ($traites as $p): ?>
      <tr>
        <td><?= h(fdate($p['date_verification'], true)) ?></td>
        <td><?= h($p['prenom'] . ' ' . $p['nom']) ?></td>
        <td><?= h($p['reference']) ?></td>
        <td class="num"><?= h(fcfa($p['montant'])) ?></td>
        <td><?= $p['statut'] === 'confirme' ? '<span class="badge badge-green">Confirmé</span>' : '<span class="badge badge-red">Refusé</span><br><small>' . h($p['motif_refus']) . '</small>' ?></td>
        <td><?= h(trim(($p['cprenom'] ?? '') . ' ' . ($p['cnom'] ?? ''))) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
