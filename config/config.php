<?php
declare(strict_types=1);

/*
 * Configuration de l'application AGIEC.
 * Adaptez ces valeurs à votre serveur, ou définissez les variables
 * d'environnement DB_HOST, DB_NAME, DB_USER, DB_PASS.
 */
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'agiec');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

define('APP_NAME', 'AGIEC');
define('APP_SUBTITLE', 'Gestion des inscriptions · Université Adventiste Cosendai');
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads/');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); // 5 Mo par pièce

// Session sécurisée
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

// Erreurs : jamais affichées à l'utilisateur, seulement journalisées
ini_set('display_errors', '0');
set_exception_handler(function (Throwable $e): void {
    error_log('[AGIEC] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><link rel="stylesheet" href="assets/css/style.css">'
       . '<main class="container"><div class="card"><h1>Une erreur est survenue</h1>'
       . '<p>Le serveur n’a pas pu traiter votre demande. Réessayez ou contactez l’administrateur.</p>'
       . '<p><a class="btn" href="index.php">Retour à l’accueil</a></p></div></main>';
});

/** Connexion PDO unique (requêtes préparées, exceptions). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}
