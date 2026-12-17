<?php
/* BF-06 : Suivi de l'inscription (étudiant : son dossier ; recteur : tous les dossiers). RG-10. */
require __DIR__ . '/includes/bootstrap.php';
$titre = 'Suivi de l’inscription';
$user = require_login(['etudiant', 'recteur']);
$pdo = db();

/** Frise d'avancement : 5 étapes déduites du statut du dossier. */
function frise(array $ins, bool $paiementDeclare): string
{
    $s = $ins['statut'];
    $etapes = [
        ['Dossier ouvert', true],
        ['Pièces et paiement soumis', $s !== 'brouillon'],
        ['Paiement confirmé', in_array($s, ['paiement_confirme', 'en_examen', 'valide', 'rejete'], true)],
        ['Examen par la scolarité', in_array($s, ['valide', 'rejete'], true)],
        ['Décision finale', in_array($s, ['valide', 'rejete'], true)],
    ];
    $html = '<ol class="steps">';
    $courant = false;
    foreach ($etapes as $i => [$lib, $fait]) {
        $cls = '';
        if ($fait) {
            $cls = 'done';
            if ($i === 4 && $s === 'rejete') $cls = 'bad';
        } elseif (!$courant) {
            $cls = $s === 'correction_demandee' ? 'bad' : 'current';
            $courant = true;
        }
        $html .= '<li class="' . $cls . '">' . h($lib) . '</li>';
    }
    return $html . '</ol>';
}

function afficher_dossier(PDO $pdo, array $ins, bool $versPieces): void
{
    $id = (int) $ins['id_inscription'];
    $pieces = pieces_du_dossier($pdo, $id);
    $st = $pdo->prepare('SELECT * FROM paiements WHERE id_inscription = ? ORDER BY id_paiement DESC');
    $st->execute([$id]);
    $paiements = $st->fetchAll();
    $st = $pdo->prepare(
        'SELECT h.*, u.nom, u.prenom FROM historique_statuts h JOIN utilisateurs u ON u.id_utilisateur = h.id_utilisateur
          WHERE h.id_inscription = ? ORDER BY h.id_historique DESC'
    );
    $st->execute([$id]);
    $histo = $st->fetchAll();
    ?>
    <section class="card">
      <h1>Dossier <?= h($ins['prenom'] ?? '') ?> <?= h($ins['nom'] ?? '') ?></h1>
      <p><?= h($ins['filiere']) ?> · année <?= h($ins['annee_academique']) ?> · Statut : <?= badge($ins['statut']) ?></p>
      <?= frise($ins, (bool) $paiements) ?>
      <?php if ($ins['motif_decision'] && in_array($ins['statut'], ['correction_demandee', 'rejete'], true)): ?>
        <div class="alert alert-warning"><strong>Motif :</strong> <?= h($ins['motif_decision']) ?></div>
      <?php endif; ?>
      <?php if ($ins['statut'] === 'valide'): ?>
        <div class="alert alert-success">Inscription administrative validée le <?= h(fdate($ins['date_decision'])) ?>.</div>
      <?php endif; ?>
    </section>

    <div class="grid">
      <section class="card">
        <h3>Pièces justificatives</h3>
        <ul class="checklist">
          <?php foreach ($pieces as $p): ?>
            <li class="<?= $p['id_piece'] ? 'ok' : '' ?>"><?= h($p['libelle']) ?>
              <?php if ($p['id_piece']): ?>
                <?php if ($versPieces): ?>
                  <a href="telecharger_piece.php?id=<?= (int) $p['id_piece'] ?>" target="_blank" rel="noopener">(voir)</a>
                <?php endif; ?>
                <?= badge_conformite($p['conforme']) ?>
              <?php else: ?><small class="muted"><?= (int) $p['obligatoire'] ? 'manquante' : 'facultative' ?></small><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
      <section class="card">
        <h3>Paiement</h3>
        <?php if (!$paiements): ?><p class="muted">Aucun paiement déclaré.</p><?php endif; ?>
        <?php foreach ($paiements as $p): ?>
          <p><?= h(fcfa($p['montant'])) ?> · <?= h(MODES_PAIEMENT[$p['mode_paiement']]) ?> ·
            <?= match ($p['statut']) {
                'confirme' => '<span class="badge badge-green">Confirmé</span>',
                'refuse'   => '<span class="badge badge-red">Refusé</span>',
                default    => '<span class="badge badge-amber">En attente</span>',
            } ?></p>
        <?php endforeach; ?>
      </section>
    </div>

    <section class="card">
      <h3>Historique des étapes</h3>
      <ul class="timeline">
        <?php foreach ($histo as $h): ?>
          <li><?= badge($h['nouveau_statut']) ?> <small class="muted"><?= h(fdate($h['date_changement'], true)) ?> · <?= h($h['prenom'] . ' ' . $h['nom']) ?></small>
            <?php if ($h['commentaire']): ?><br><?= h($h['commentaire']) ?><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php
}

require __DIR__ . '/includes/header.php';

if ($user['role'] === 'etudiant') {
    $ins = dossier_etudiant($pdo, $user['id']);
    $ins = $ins ? $ins + ['nom' => $user['nom'], 'prenom' => $user['prenom']] : null;

    // Notifications non lues
    $st = $pdo->prepare('SELECT * FROM notifications WHERE id_utilisateur = ? ORDER BY id_notification DESC LIMIT 8');
    $st->execute([$user['id']]);
    $notifs = $st->fetchAll();
    ?>
    <?php if ($notifs): ?>
    <section class="card">
      <h3>Notifications</h3>
      <ul class="timeline">
        <?php foreach ($notifs as $n): ?>
          <li><?= (int) $n['lu'] ? '' : '<span class="badge badge-amber">Nouveau</span> ' ?><?= h($n['message']) ?>
            <small class="muted">· <?= h(fdate($n['date_creation'], true)) ?></small></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php
        $pdo->prepare('UPDATE notifications SET lu = 1 WHERE id_utilisateur = ? AND lu = 0')->execute([$user['id']]);
    endif;

    if (!$ins) {
        echo '<section class="card"><div class="alert alert-info">Vous n’avez pas encore de dossier. <a href="inscription.php">Commencer mon inscription</a></div></section>';
    } else {
        afficher_dossier($pdo, $ins, true);
        echo '<p><a class="btn btn-light" href="depot_dossier.php">Dépôt du dossier</a> <a class="btn btn-light" href="modifier_inscription.php">Modifier mes informations</a></p>';
    }
} else {
    /* ----- Recteur : vue d'ensemble ----- */
    $idDetail = (int) ($_GET['id'] ?? 0);
    if ($idDetail) {
        $st = $pdo->prepare(
            'SELECT i.*, f.nom AS filiere, u.nom, u.prenom FROM inscriptions i
               JOIN filieres f ON f.id_filiere = i.id_filiere JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant
              WHERE i.id_inscription = ?'
        );
        $st->execute([$idDetail]);
        if ($ins = $st->fetch()) {
            afficher_dossier($pdo, $ins, false);
            echo '<p><a class="btn btn-light" href="suivi_inscription.php">Retour à la liste</a></p>';
        } else {
            echo '<div class="alert alert-error">Dossier introuvable.</div>';
        }
    } else {
        $filtre = (string) ($_GET['statut'] ?? '');
        $q = trim((string) ($_GET['q'] ?? ''));
        $compte = $pdo->query('SELECT statut, COUNT(*) n FROM inscriptions GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
        $total = array_sum($compte);

        $sql = 'SELECT i.id_inscription, i.statut, i.annee_academique, i.date_soumission, u.nom, u.prenom, f.nom AS filiere
                  FROM inscriptions i JOIN utilisateurs u ON u.id_utilisateur = i.id_etudiant JOIN filieres f ON f.id_filiere = i.id_filiere
                 WHERE 1 = 1';
        $params = [];
        if (isset(STATUTS[$filtre])) { $sql .= ' AND i.statut = ?'; $params[] = $filtre; }
        if ($q !== '') { $sql .= ' AND (u.nom LIKE ? OR u.prenom LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
        $st = $pdo->prepare($sql . ' ORDER BY i.date_creation DESC LIMIT 200');
        $st->execute($params);
        $liste = $st->fetchAll();
        ?>
        <section class="card">
          <h1>Suivi des inscriptions · <?= h(annee_academique()) ?></h1>
          <div class="grid">
            <div class="stat"><b><?= (int) $total ?></b>dossiers au total</div>
            <?php foreach (STATUTS as $k => [$lib]): ?>
              <a class="stat" style="text-decoration:none;color:inherit" href="?statut=<?= h($k) ?>"><b><?= (int) ($compte[$k] ?? 0) ?></b><?= h($lib) ?></a>
            <?php endforeach; ?>
          </div>
        </section>
        <section class="card">
          <form class="filters" method="get">
            <div><label for="statut">Statut</label>
              <select id="statut" name="statut"><option value="">Tous</option>
                <?php foreach (STATUTS as $k => [$lib]): ?><option value="<?= h($k) ?>"<?= $filtre === $k ? ' selected' : '' ?>><?= h($lib) ?></option><?php endforeach; ?>
              </select></div>
            <div><label for="q">Nom ou prénom</label><input type="text" id="q" name="q" value="<?= h($q) ?>"></div>
            <div><button class="btn" type="submit">Filtrer</button> <a href="suivi_inscription.php">Réinitialiser</a></div>
          </form>
          <?php if (!$liste): ?>
            <div class="alert alert-info">Aucun dossier ne correspond.</div>
          <?php else: ?>
          <div class="table-wrap"><table>
            <thead><tr><th>Étudiant</th><th>Filière</th><th>Soumis le</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($liste as $d): ?>
              <tr>
                <td><?= h($d['prenom'] . ' ' . $d['nom']) ?></td>
                <td><?= h($d['filiere']) ?></td>
                <td><?= h(fdate($d['date_soumission'])) ?></td>
                <td><?= badge($d['statut']) ?></td>
                <td><a class="btn btn-small btn-light" href="suivi_inscription.php?id=<?= (int) $d['id_inscription'] ?>">Détail</a></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table></div>
          <?php endif; ?>
        </section>
        <?php
    }
}
require __DIR__ . '/includes/footer.php';
