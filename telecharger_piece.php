<?php
/* Téléchargement contrôlé d'une pièce justificative (RG-12, BNF-02).
   Les fichiers ne sont jamais accessibles directement : uploads/ est fermé par .htaccess. */
require __DIR__ . '/includes/bootstrap.php';
$user = require_login(['etudiant', 'scolarite']);
$pdo = db();

$st = $pdo->prepare(
    'SELECT p.nom_stocke, p.nom_original, p.id_inscription, i.id_etudiant
       FROM pieces p JOIN inscriptions i ON i.id_inscription = p.id_inscription
      WHERE p.id_piece = ?'
);
$st->execute([(int) ($_GET['id'] ?? 0)]);
$p = $st->fetch();

// Un étudiant ne voit que ses propres pièces ; la scolarité voit celles des dossiers à examiner
if (!$p || ($user['role'] === 'etudiant' && (int) $p['id_etudiant'] !== $user['id'])) {
    http_response_code(404);
    exit('Pièce introuvable.');
}

$chemin = UPLOAD_DIR . (int) $p['id_inscription'] . '/' . basename($p['nom_stocke']);
if (!is_file($chemin)) {
    http_response_code(404);
    exit('Fichier introuvable sur le serveur.');
}

$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$ext = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($chemin));
header('Content-Disposition: inline; filename="' . nom_fichier_sur($p['nom_original']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($chemin);
