<?php
// Configuration : chemins, connexion PDO, session et fonctions de base.
// Copiez ce fichier en includes/config.php puis adaptez les paramètres MySQL.

// Racine de l'application (dossier "presence")
define('APP_ROOT', dirname(__DIR__));

// URL de base de l'application (ex. "/presence"), calculée depuis la racine web.
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
if ($docRoot !== false) {
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRootNorm = str_replace('\\', '/', realpath(APP_ROOT));
    $baseUrl = substr($appRootNorm, strlen($docRoot));
    if ($baseUrl === false) {
        $baseUrl = '';
    }
    define('BASE_URL', $baseUrl);
} else {
    define('BASE_URL', '');
}

session_start();

$host = 'localhost';
$base = 'gestion_presence';
$user = 'root';
$pass = '';          // mot de passe MySQL de cet ordinateur (Laragon : souvent vide)

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$base;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base : ' . $e->getMessage());
}

// Échappe le texte avant de l'afficher (protection XSS)
function e($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Bloque l'accès aux pages si on n'est pas connecté
function exigerConnexion() {
    if (empty($_SESSION['id_utilisateur'])) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}
