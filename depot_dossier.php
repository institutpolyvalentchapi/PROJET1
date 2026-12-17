<?php
/* BF-04 : Dépôt du dossier (pièces justificatives) et soumission. RG-05. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Dépôt du dossier';
$user = require_login(['etudiant']);
$pdo = db();

$ins = dossier_etudiant($pdo, $user['id']);
if (!$ins) {
    flash('info', 'Commencez par remplir votre formulaire d’inscription.');
    redirect('inscription.php');
}
$id = (int) $ins['id_inscription'];
$modifiable = dossier_modifiable($ins);
$dossierPieces = UPLOAD_DIR . $id . '/';

const EXT_AUTORISEES = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = post('action');
    if (!$modifiable) {
        flash('error', 'Votre dossier ne peut plus être modifié dans son état actuel.');
        redirect('depot_dossier.php');
    }

    if ($action === 'deposer') {
        $idType = (int) post('id_type');
        $st = $pdo->prepare('SELECT 1 FROM types_pieces WHERE id_type = ?');
        $st->execute([$idType]);
        $f = $_FILES['fichier'] ?? null;

        if (!$st->fetchColumn()) {
            flash('error', 'Type de pièce inconnu.');
        } elseif (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            flash('error', $f && $f['error'] === UPLOAD_ERR_NO_FILE ? 'Choisissez un fichier.' : 'Le téléversement a échoué. Réessayez.');
        } elseif ($f['size'] > UPLOAD_MAX_BYTES) {
            flash('error', 'Le fichier dépasse 5 Mo.');
        } else {
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset(EXT_AUTORISEES[$ext]) || EXT_AUTORISEES[$ext] !== $mime) {
                flash('error', 'Format refusé : seuls les fichiers PDF, JPG et PNG sont acceptés.');
            } else {
                if (!is_dir($dossierPieces)) {
                    mkdir($dossierPieces, 0755, true);
                }
                $nomStocke = bin2hex(random_bytes(16)) . '.' . $ext;
                if (!move_uploaded_file($f['tmp_name'], $dossierPieces . $nomStocke)) {
                    flash('error', 'Impossible d’enregistrer le fichier.');
                } else {
                    $old = $pdo->prepare('SELECT nom_stocke FROM pieces WHERE id_inscription = ? AND id_type = ?');
                    $old->execute([$id, $idType]);
                    $ancien = $old->fetchColumn();
                    $nomOriginal = mb_substr(nom_fichier_sur($f['name']), 0, 200);
                    if ($ancien) {
                        // La pièce remplacée repart à « non examinée »
                        $pdo->prepare('UPDATE pieces SET nom_original = ?, nom_stocke = ?, conforme = NULL, commentaire = NULL, date_depot = NOW()
                                        WHERE id_inscription = ? AND id_type = ?')->execute([$nomOriginal, $nomStocke, $id, $idType]);
                        @unlink($dossierPieces . basename((string) $ancien));
                    } else {
                        $pdo->prepare('INSERT INTO pieces (id_inscription, id_type, nom_original, nom_stocke) VALUES (?, ?, ?, ?)')
                            ->execute([$id, $idType, $nomOriginal, $nomStocke]);
                    }
                    flash('success', 'Pièce enregistrée.');
                }
            }
        }
        redirect('depot_dossier.php');
    }

    if ($action === 'supprimer') {
        $st = $pdo->prepare('SELECT id_piece, nom_stocke FROM pieces WHERE id_piece = ? AND id_inscription = ?');
        $st->execute([(int) post('id_piece'), $id]);
        if ($p = $st->fetch()) {
            $pdo->prepare('DELETE FROM pieces WHERE id_piece = ?')->execute([$p['id_piece']]);
            @unlink($dossierPieces . basename($p['nom_stocke']));
            flash('success', 'Pièce supprimée.');
        }
        redirect('depot_dossier.php');
    }

    if ($action === 'soumettre') {
        $pieces = pieces_du_dossier($pdo, $id);
        $manquantes = [];
        $refusees = 0;
        foreach ($pieces as $p) {
            if ($p['id_piece'] === null && (int) $p['obligatoire']) $manquantes[] = $p['libelle'];   // RG-05
            if ($p['id_piece'] !== null && $p['conforme'] !== null && (int) $p['conforme'] === 0) $refusees++;
        }
        $pay = $pdo->prepare("SELECT statut FROM paiements WHERE id_inscription = ? AND statut IN ('en_attente','confirme') ORDER BY id_paiement DESC LIMIT 1");
        $pay->execute([$id]);
        $statutPaiement = $pay->fetchColumn();

        if ($manquantes) {
            flash('error', 'Pièces obligatoires manquantes : ' . implode(', ', $manquantes) . '.');
        } elseif ($refusees) {
            flash('error', 'Remplacez d’abord les pièces signalées non conformes.');
        } elseif (!$statutPaiement) {
            flash('error', 'Déclarez le paiement des frais avant de soumettre votre dossier.');
        } else {
            $pdo->beginTransaction();
            // Si le paiement a déjà été confirmé (cas d'une correction), le dossier retourne directement à la scolarité
            $nouveau = $statutPaiement === 'confirme' ? 'paiement_confirme' : 'soumis';
            changer_statut($pdo, $id, $nouveau, $user['id'], 'Dossier soumis par l’étudiant');
            $pdo->prepare('UPDATE inscriptions SET date_soumission = NOW(), motif_decision = NULL WHERE id_inscription = ?')->execute([$id]);
            $pdo->commit();
            flash('success', 'Votre dossier a été soumis. Suivez son avancement depuis la page « Suivi ».');
            redirect('suivi_inscription.php');
        }
        redirect('depot_dossier.php');
    }
    redirect('depot_dossier.php');
}

$pieces = pieces_du_dossier($pdo, $id);
$pay = $pdo->prepare('SELECT statut FROM paiements WHERE id_inscription = ? ORDER BY id_paiement DESC LIMIT 1');
$pay->execute([$id]);
$dernierPaiement = $pay->fetchColumn();
$manque = array_filter($pieces, fn($p) => $p['id_piece'] === null && (int) $p['obligatoire']);
$paiementOk = in_array($dernierPaiement, ['en_attente', 'confirme'], true);

require __DIR__ . '/includes/header.php';
?>
<section class="card">
  <h1>Dépôt du dossier</h1>
  <p>Filière : <strong><?= h($ins['filiere']) ?></strong> · Statut : <?= badge($ins['statut']) ?></p>
  <?php if ($ins['statut'] === 'correction_demandee' && $ins['motif_decision']): ?>
    <div class="alert alert-warning"><strong>Corrections demandées :</strong> <?= h($ins['motif_decision']) ?></div>
  <?php endif; ?>
  <?php if (!$modifiable): ?>
    <div class="alert alert-info">Votre dossier est en cours de traitement ou déjà décidé : il ne peut plus être modifié ici.
      <a href="suivi_inscription.php">Voir le suivi</a></div>
  <?php endif; ?>
  <p class="hint">Formats acceptés : PDF, JPG, PNG · 5 Mo maximum par pièce.</p>

  <div class="table-wrap">
  <table>
    <thead><tr><th>Pièce</th><th>Fichier déposé</th><th>Examen</th><?php if ($modifiable): ?><th>Action</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($pieces as $p): ?>
      <tr>
        <td><?= h($p['libelle']) ?><?= (int) $p['obligatoire'] ? ' <small class="muted">(obligatoire)</small>' : ' <small class="muted">(facultative)</small>' ?></td>
        <td>
          <?php if ($p['id_piece']): ?>
            <a href="telecharger_piece.php?id=<?= (int) $p['id_piece'] ?>" target="_blank" rel="noopener"><?= h($p['nom_original']) ?></a>
            <br><small class="muted"><?= h(fdate($p['date_depot'], true)) ?></small>
          <?php else: ?><span class="muted">Non déposée</span><?php endif; ?>
        </td>
        <td><?php if ($p['id_piece']): ?><?= badge_conformite($p['conforme']) ?><?php if ($p['commentaire']): ?><br><small><?= h($p['commentaire']) ?></small><?php endif; endif; ?></td>
        <?php if ($modifiable): ?>
        <td>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="deposer">
            <input type="hidden" name="id_type" value="<?= (int) $p['id_type'] ?>">
            <input type="file" name="fichier" accept=".pdf,.jpg,.jpeg,.png" aria-label="Fichier pour <?= h($p['libelle']) ?>" required>
            <button class="btn btn-small" type="submit"><?= $p['id_piece'] ? 'Remplacer' : 'Déposer' ?></button>
          </form>
          <?php if ($p['id_piece']): ?>
          <form method="post" class="inline" onsubmit="return confirm('Supprimer cette pièce ?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="supprimer">
            <input type="hidden" name="id_piece" value="<?= (int) $p['id_piece'] ?>">
            <button class="btn btn-small btn-danger" type="submit">Supprimer</button>
          </form>
          <?php endif; ?>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>

<?php if ($modifiable): ?>
<section class="card">
  <h2>Soumettre mon dossier</h2>
  <ul class="checklist">
    <li class="<?= !$manque ? 'ok' : '' ?>">Toutes les pièces obligatoires sont déposées</li>
    <li class="<?= $paiementOk ? 'ok' : '' ?>">Le paiement des frais est déclaré (<a href="paiement.php">page Paiement</a>)</li>
  </ul>
  <form method="post" onsubmit="return confirm('Soumettre votre dossier à l’administration ?');">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="soumettre">
    <div class="actions">
      <button class="btn btn-coral" type="submit"<?= (!$manque && $paiementOk) ? '' : ' disabled' ?>>Soumettre mon dossier</button>
      <a href="modifier_inscription.php">Modifier mes informations</a>
    </div>
  </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
