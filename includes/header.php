<?php
// header.php : en-tête et menu communs. Définir $titre avant l'include.
require_once __DIR__ . '/outils.php';

if (!isset($titre)) { $titre = 'Fiche de présence'; }

$theme       = $_SESSION['theme'] ?? 'bleu';
$disposition = $_SESSION['disposition'] ?? 'haut';
if (!in_array($theme, ['bleu', 'rose', 'vert'], true)) { $theme = 'bleu'; }
if (!in_array($disposition, ['haut', 'cote'], true)) { $disposition = 'haut'; }

// Lien du menu, avec la page courante mise en évidence
if (!function_exists('lienMenu')) {
    function lienMenu($chemin, $texte) {
        $actif = (basename($_SERVER['SCRIPT_NAME']) === basename($chemin)) ? ' class="actif"' : '';
        echo '<a href="' . BASE_URL . $chemin . '"' . $actif . '>' . e($texte) . '</a>';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre) ?> - Fiche de présence</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="theme-<?= e($theme) ?> disp-<?= e($disposition) ?>">
<?php if (!empty($_SESSION['id_utilisateur'])): ?>
<nav>
    <?php
    lienMenu('/index.php', 'Accueil');
    lienMenu('/pages/appel.php', "Faire l'appel");
    lienMenu('/pages/historique.php', 'Historique');
    lienMenu('/pages/export.php', 'Export CSV');
    lienMenu('/pages/etudiants.php', 'Étudiants');
    lienMenu('/pages/cours.php', 'Matières');
    lienMenu('/pages/inscriptions.php', 'Inscriptions');
    if (estAdmin()) { lienMenu('/pages/comptes.php', 'Comptes'); }
    lienMenu('/pages/parametres.php', 'Mon compte');
    ?>
    <a class="droite" href="<?= BASE_URL ?>/index.php?action=logout">Déconnexion (<?= e($_SESSION['nom_utilisateur'] ?? '') ?>)</a>
</nav>
<?php endif; ?>
