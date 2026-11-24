<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/outils.php';

// Déconnexion
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// Connexion
$erreurConnexion = '';
if (empty($_SESSION['id_utilisateur'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'connexion') {
        $nom = trim($_POST['nom'] ?? '');
        $mdp = $_POST['mot_de_passe'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE nom = :nom");
        $stmt->execute([':nom' => $nom]);
        $utilisateur = $stmt->fetch();

        if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['id_utilisateur']  = $utilisateur['id'];
            $_SESSION['nom_utilisateur'] = $utilisateur['nom'];
            $_SESSION['role']            = $utilisateur['role'] ?? 'chef';
            $_SESSION['theme']           = $utilisateur['theme'] ?? 'bleu';
            $_SESSION['disposition']     = $utilisateur['disposition'] ?? 'haut';
            header('Location: ' . BASE_URL . '/index.php');
            exit;
        }
        $erreurConnexion = 'Identifiant ou mot de passe incorrect.';
    }

    $titre = 'Connexion';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="boite-login">
        <h1>Connexion</h1>
        <?php if ($erreurConnexion): ?>
            <div class="erreur"><?= e($erreurConnexion) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="connexion">
            <label>Identifiant</label>
            <input type="text" name="nom" required autofocus>
            <label>Mot de passe</label>
            <input type="password" name="mot_de_passe" required>
            <button class="btn" type="submit">Se connecter</button>
        </form>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Tableau de bord
$nbEtudiants = $pdo->query("SELECT COUNT(*) FROM etudiants")->fetchColumn();
$nbCours     = $pdo->query("SELECT COUNT(*) FROM cours")->fetchColumn();
$nbSeances   = $pdo->query("SELECT COUNT(*) FROM seances")->fetchColumn();

// 5 dernières séances
$sql = "SELECT s.id, s.date_seance, c.intitule, u.nom AS auteur,
               COALESCE(SUM(p.statut = 'present'), 0) AS presents,
               COALESCE(SUM(p.statut = 'retard'), 0)  AS retards,
               COALESCE(SUM(p.statut = 'absent'), 0)  AS absents
        FROM seances s
        JOIN cours c ON c.id = s.id_cours
        LEFT JOIN utilisateurs u ON u.id = s.id_utilisateur
        LEFT JOIN presences p ON p.id_seance = s.id
        GROUP BY s.id, s.date_seance, c.intitule, u.nom
        ORDER BY s.date_seance DESC, s.id DESC
        LIMIT 5";
$dernieres = $pdo->query($sql)->fetchAll();

$titre = 'Accueil';
require __DIR__ . '/includes/header.php';
?>
<main>
    <h1>Tableau de bord</h1>

    <div class="cartes">
        <div class="carte"><div class="nombre"><?= (int) $nbEtudiants ?></div>Étudiants</div>
        <div class="carte"><div class="nombre"><?= (int) $nbCours ?></div>Matières</div>
        <div class="carte"><div class="nombre"><?= (int) $nbSeances ?></div>Séances</div>
    </div>

    <p><a class="btn" href="<?= BASE_URL ?>/pages/appel.php">Faire l'appel</a></p>

    <h2>Dernières séances</h2>
    <?php if (count($dernieres) === 0): ?>
        <p class="vide">Aucune séance enregistrée pour le moment.</p>
    <?php else: ?>
    <table>
        <tr><th>Date</th><th>Matière</th><th>Présents</th><th>Retards</th><th>Absents</th><th>Par</th></tr>
        <?php foreach ($dernieres as $s): ?>
        <tr>
            <td><?= e(dateFr($s['date_seance'])) ?></td>
            <td><?= e($s['intitule']) ?></td>
            <td><?= (int) $s['presents'] ?></td>
            <td><?= (int) $s['retards'] ?></td>
            <td><?= (int) $s['absents'] ?></td>
            <td><?= e($s['auteur'] ?? '-') ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
