<?php
declare(strict_types=1);

const STATUTS = [
    'brouillon'           => ['Brouillon',                         'gray'],
    'soumis'              => ['Soumis : paiement à vérifier',      'amber'],
    'paiement_confirme'   => ['Paiement confirmé : à la scolarité', 'blue'],
    'en_examen'           => ['En cours d’examen',                 'blue'],
    'valide'              => ['Validé',                            'green'],
    'correction_demandee' => ['Corrections demandées',             'amber'],
    'rejete'              => ['Rejeté',                            'red'],
];

const ROLES = [
    'etudiant'  => 'Étudiant',
    'comptable' => 'Agent de comptabilité',
    'scolarite' => 'Agent de scolarité',
    'recteur'   => 'Recteur',
    'admin'     => 'Administrateur système',
];

const MODES_PAIEMENT = [
    'mobile_money' => 'Mobile Money',
    'virement'     => 'Virement bancaire',
    'especes'      => 'Espèces (reçu de caisse)',
];

/* ---------- Affichage ---------- */

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fdate(?string $d, bool $heure = false): string
{
    if (!$d) {
        return '—';
    }
    $t = strtotime($d);
    return $t ? date($heure ? 'd/m/Y H:i' : 'd/m/Y', $t) : '—';
}

function fcfa($n): string
{
    return number_format((float) $n, 0, ',', ' ') . ' FCFA';
}

function badge(string $statut): string
{
    [$label, $couleur] = STATUTS[$statut] ?? [$statut, 'gray'];
    return '<span class="badge badge-' . $couleur . '">' . h($label) . '</span>';
}

function annee_academique(): string
{
    $y = (int) date('Y');
    return ((int) date('n')) >= 8 ? $y . '-' . ($y + 1) : ($y - 1) . '-' . $y;
}

/* ---------- Navigation, messages, CSRF ---------- */

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Session expirée ou requête invalide. Rechargez la page et recommencez.');
    }
}

/** Valeur POST nettoyée (espaces retirés). */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/* ---------- Authentification et rôles ---------- */

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Exige une connexion et, si $roles n'est pas vide, l'un de ces rôles.
 * Le compte est revérifié en base à chaque requête : un compte désactivé
 * perd son accès immédiatement (RG-12, CV-10).
 */
function require_login(array $roles = []): array
{
    $u = current_user();
    if (!$u) {
        flash('error', 'Veuillez vous connecter pour accéder à cette page.');
        redirect('connexion.php');
    }
    $st = db()->prepare('SELECT role, actif FROM utilisateurs WHERE id_utilisateur = ?');
    $st->execute([$u['id']]);
    $row = $st->fetch();
    if (!$row || !(int) $row['actif']) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('error', 'Ce compte est désactivé ou n’existe plus.');
        redirect('connexion.php');
    }
    $_SESSION['user']['role'] = $row['role'];
    $u['role'] = $row['role'];
    if ($roles && !in_array($u['role'], $roles, true)) {
        http_response_code(403);
        flash('error', 'Cette page n’est pas accessible avec votre rôle.');
        redirect('index.php');
    }
    return $u;
}

/* ---------- Métier : dossiers, statuts, notifications ---------- */

/** Dossier de l'étudiant pour l'année académique en cours. */
function dossier_etudiant(PDO $pdo, int $idEtudiant): ?array
{
    $st = $pdo->prepare(
        'SELECT i.*, f.nom AS filiere, f.frais_inscription
           FROM inscriptions i JOIN filieres f ON f.id_filiere = i.id_filiere
          WHERE i.id_etudiant = ? AND i.annee_academique = ?'
    );
    $st->execute([$idEtudiant, annee_academique()]);
    return $st->fetch() ?: null;
}

/** Un dossier est modifiable par l'étudiant avant envoi ou après demande de corrections. */
function dossier_modifiable(array $ins): bool
{
    return in_array($ins['statut'], ['brouillon', 'correction_demandee'], true);
}

function historiser(PDO $pdo, int $idIns, ?string $ancien, string $nouveau, int $idUser, ?string $commentaire = null): void
{
    $pdo->prepare(
        'INSERT INTO historique_statuts (id_inscription, ancien_statut, nouveau_statut, id_utilisateur, commentaire)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([$idIns, $ancien, $nouveau, $idUser, $commentaire]);
}

/** Change le statut d'un dossier et l'inscrit dans l'historique (RG-11). À appeler dans une transaction. */
function changer_statut(PDO $pdo, int $idIns, string $nouveau, int $idUser, ?string $commentaire = null): void
{
    $st = $pdo->prepare('SELECT statut FROM inscriptions WHERE id_inscription = ? FOR UPDATE');
    $st->execute([$idIns]);
    $ancien = $st->fetchColumn();
    $pdo->prepare('UPDATE inscriptions SET statut = ? WHERE id_inscription = ?')->execute([$nouveau, $idIns]);
    historiser($pdo, $idIns, $ancien === false ? null : (string) $ancien, $nouveau, $idUser, $commentaire);
}

function notifier(PDO $pdo, int $idUtilisateur, string $message): void
{
    $pdo->prepare('INSERT INTO notifications (id_utilisateur, message) VALUES (?, ?)')
        ->execute([$idUtilisateur, mb_substr($message, 0, 250)]);
}

/** Liste des types de pièces avec, pour un dossier, la pièce déposée éventuelle. */
function pieces_du_dossier(PDO $pdo, int $idIns): array
{
    $st = $pdo->prepare(
        'SELECT t.id_type, t.libelle, t.obligatoire,
                p.id_piece, p.nom_original, p.conforme, p.commentaire, p.date_depot
           FROM types_pieces t
           LEFT JOIN pieces p ON p.id_type = t.id_type AND p.id_inscription = ?
          ORDER BY t.obligatoire DESC, t.id_type'
    );
    $st->execute([$idIns]);
    return $st->fetchAll();
}

/**
 * RG-09 : un dossier incomplet ou non conforme ne peut pas être validé.
 * Retourne la liste des problèmes (vide = dossier validable).
 */
function problemes_dossier(array $pieces): array
{
    $pb = [];
    foreach ($pieces as $p) {
        if ($p['id_piece'] === null) {
            if ((int) $p['obligatoire']) {
                $pb[] = 'Pièce obligatoire manquante : ' . $p['libelle'];
            }
        } elseif ($p['conforme'] === null) {
            $pb[] = 'Pièce non examinée : ' . $p['libelle'];
        } elseif ((int) $p['conforme'] === 0) {
            $pb[] = 'Pièce non conforme : ' . $p['libelle'];
        }
    }
    return $pb;
}

function badge_conformite($conforme): string
{
    if ($conforme === null) {
        return '<span class="badge badge-gray">Non examinée</span>';
    }
    return (int) $conforme === 1
        ? '<span class="badge badge-green">Conforme</span>'
        : '<span class="badge badge-red">Non conforme</span>';
}

/** Retire la barre oblique et les points : protège contre les chemins relatifs. */
function nom_fichier_sur(string $s): string
{
    return preg_replace('/[^A-Za-z0-9._-]/', '_', $s) ?? 'fichier';
}
