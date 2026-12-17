<?php
/* Déclaration du paiement des frais d'inscription par l'étudiant (étape du processus 7.1.6).
   La confirmation est faite par la comptabilité : voir verification_paiements.php (BF-07). */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Paiement';
$user = require_login(['etudiant']);
$pdo = db();

$ins = dossier_etudiant($pdo, $user['id']);
if (!$ins) {
    flash('info', 'Commencez par remplir votre formulaire d’inscription.');
    redirect('inscription.php');
}
$id = (int) $ins['id_inscription'];
$modifiable = dossier_modifiable($ins);

$st = $pdo->prepare('SELECT * FROM paiements WHERE id_inscription = ? ORDER BY id_paiement DESC');
$st->execute([$id]);
$paiements = $st->fetchAll();
$actif = null;
foreach ($paiements as $p) {
    if (in_array($p['statut'], ['en_attente', 'confirme'], true)) { $actif = $p; break; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $mode = post('mode_paiement');
    $ref = post('reference');
    if (!$modifiable) {
        flash('error', 'Le paiement ne peut plus être déclaré dans l’état actuel du dossier.');
    } elseif ($actif) {
        flash('error', 'Un paiement est déjà enregistré pour ce dossier.');
    } elseif (!isset(MODES_PAIEMENT[$mode])) {
        flash('error', 'Choisissez un mode de paiement.');
    } elseif ($ref === '' || mb_strlen($ref) > 80) {
        flash('error', 'La référence de la transaction est obligatoire (80 caractères maximum).');
    } else {
        $dup = $pdo->prepare('SELECT 1 FROM paiements WHERE reference = ?');
        $dup->execute([$ref]);
        if ($dup->fetchColumn()) {
            flash('error', 'Cette référence a déjà été utilisée.');
        } else {
            // Le montant vient toujours de la filière, jamais du formulaire
            $pdo->prepare('INSERT INTO paiements (id_inscription, montant, mode_paiement, reference) VALUES (?, ?, ?, ?)')
                ->execute([$id, $ins['frais_inscription'], $mode, $ref]);
            flash('success', 'Paiement déclaré. Il sera vérifié par la comptabilité après la soumission de votre dossier.');
        }
    }
    redirect('paiement.php');
}

require __DIR__ . '/includes/header.php';
?>
<section class="card">
  <h1>Paiement des frais d’inscription</h1>
  <dl class="info">
    <dt>Filière</dt><dd><?= h($ins['filiere']) ?></dd>
    <dt>Montant à payer</dt><dd><strong><?= h(fcfa($ins['frais_inscription'])) ?></strong></dd>
    <dt>Dossier</dt><dd><?= badge($ins['statut']) ?></dd>
  </dl>
</section>

<?php if ($actif): ?>
  <section class="card">
    <h2>Paiement enregistré</h2>
    <p>Référence <strong><?= h($actif['reference']) ?></strong> · <?= h(MODES_PAIEMENT[$actif['mode_paiement']]) ?> · déclaré le <?= h(fdate($actif['date_paiement'], true)) ?></p>
    <p>État : <?= $actif['statut'] === 'confirme' ? '<span class="badge badge-green">Confirmé par la comptabilité</span>' : '<span class="badge badge-amber">En attente de vérification</span>' ?></p>
    <p><a class="btn btn-light" href="depot_dossier.php">Retour au dépôt du dossier</a></p>
  </section>
<?php elseif ($modifiable): ?>
  <section class="card card-narrow">
    <h2>Déclarer mon paiement</h2>
    <p class="hint">Effectuez le paiement auprès de l’université, puis saisissez ci-dessous la référence de la transaction ou du reçu.</p>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <label for="mode_paiement">Mode de paiement</label>
      <select id="mode_paiement" name="mode_paiement" required>
        <option value="">— Choisir —</option>
        <?php foreach (MODES_PAIEMENT as $k => $lib): ?><option value="<?= h($k) ?>"><?= h($lib) ?></option><?php endforeach; ?>
      </select>
      <label for="reference">Référence de la transaction ou du reçu</label>
      <input type="text" id="reference" name="reference" maxlength="80" required>
      <div class="actions"><button class="btn" type="submit">Déclarer le paiement</button></div>
    </form>
  </section>
<?php endif; ?>

<?php if ($paiements): ?>
  <section class="card">
    <h2>Historique de vos paiements</h2>
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Référence</th><th>Mode</th><th class="num">Montant</th><th>État</th></tr></thead>
      <tbody>
      <?php foreach ($paiements as $p): ?>
        <tr>
          <td><?= h(fdate($p['date_paiement'], true)) ?></td>
          <td><?= h($p['reference']) ?></td>
          <td><?= h(MODES_PAIEMENT[$p['mode_paiement']]) ?></td>
          <td class="num"><?= h(fcfa($p['montant'])) ?></td>
          <td><?php
            echo match ($p['statut']) {
                'confirme' => '<span class="badge badge-green">Confirmé</span>',
                'refuse'   => '<span class="badge badge-red">Refusé</span>' . ($p['motif_refus'] ? '<br><small>' . h($p['motif_refus']) . '</small>' : ''),
                default    => '<span class="badge badge-amber">En attente</span>',
            }; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
