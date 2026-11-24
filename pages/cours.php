<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerConnexion();

$erreur = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'ajouter' || $action === 'modifier') {
            $intitule   = trim($_POST['intitule'] ?? '');
            $enseignant = trim($_POST['enseignant'] ?? '');

            if ($intitule === '' || $enseignant === '') {
                $erreur = 'Tous les champs sont obligatoires.';
            } elseif ($action === 'ajouter') {
                $stmt = $pdo->prepare("INSERT INTO cours (intitule, enseignant) VALUES (:i, :e)");
                $stmt->execute([':i' => $intitule, ':e' => $enseignant]);
                $_SESSION['flash'] = 'Matière ajoutée. Inscris maintenant ses étudiants dans « Inscriptions ».';
                header('Location: ' . BASE_URL . '/pages/cours.php');
                exit;
            } else {
                $stmt = $pdo->prepare("UPDATE cours SET intitule = :i, enseignant = :e WHERE id = :id");
                $stmt->execute([':i' => $intitule, ':e' => $enseignant, ':id' => (int) $_POST['id']]);
                $_SESSION['flash'] = 'Matière modifiée.';
                header('Location: ' . BASE_URL . '/pages/cours.php');
                exit;
            }
        } elseif ($action === 'supprimer') {
            $stmt = $pdo->prepare("DELETE FROM cours WHERE id = :id");
            $stmt->execute([':id' => (int) $_POST['id']]);
            $_SESSION['flash'] = 'Matière supprimée.';
            header('Location: ' . BASE_URL . '/pages/cours.php');
            exit;
        }
    } catch (PDOException $ex) {
        $erreur = ($ex->getCode() == 23000)
            ? 'Cette matière existe déjà.'
            : 'Erreur : ' . $ex->getMessage();
    }
}

$edit = null;
if (isset($_GET['modifier'])) {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE id = :id");
    $stmt->execute([':id' => (int) $_GET['modifier']]);
    $edit = $stmt->fetch() ?: null;
}

// Liste avec le nombre d'étudiants inscrits
$cours = $pdo->query(
    "SELECT c.id, c.intitule, c.enseignant, COUNT(i.id_etudiant) AS nb_inscrits
     FROM cours c
     LEFT JOIN inscriptions i ON i.id_cours = c.id
     GROUP BY c.id, c.intitule, c.enseignant
     ORDER BY c.intitule"
)->fetchAll();

$titre = 'Matières';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Matières</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <form method="post" class="formulaire">
        <input type="hidden" name="action" value="<?= $edit ? 'modifier' : 'ajouter' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
        <div><label>Intitulé de la matière</label><input type="text" name="intitule" value="<?= e($edit['intitule'] ?? '') ?>" required></div>
        <div><label>Enseignant</label><input type="text" name="enseignant" value="<?= e($edit['enseignant'] ?? '') ?>" required></div>
        <button class="btn" type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($edit): ?><a class="btn btn-gris" href="<?= BASE_URL ?>/pages/cours.php">Annuler</a><?php endif; ?>
    </form>

    <?php if (count($cours) === 0): ?>
        <p class="vide">Aucune matière pour le moment.</p>
    <?php else: ?>
    <table>
        <tr><th>Matière</th><th>Enseignant</th><th>Inscrits</th><th>Actions</th></tr>
        <?php foreach ($cours as $c): ?>
        <tr>
            <td><?= e($c['intitule']) ?></td>
            <td><?= e($c['enseignant']) ?></td>
            <td><a href="<?= BASE_URL ?>/pages/inscriptions.php?cours=<?= (int) $c['id'] ?>"><?= (int) $c['nb_inscrits'] ?> étudiant(s)</a></td>
            <td>
                <a class="btn btn-petit" href="<?= BASE_URL ?>/pages/cours.php?modifier=<?= (int) $c['id'] ?>">Modifier</a>
                <form method="post" onsubmit="return confirm('Supprimer cette matière ? Toutes ses séances et présences seront aussi supprimées.');">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <button class="btn btn-petit btn-danger" type="submit">Supprimer</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
