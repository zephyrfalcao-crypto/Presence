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
            $matricule = trim($_POST['matricule'] ?? '');
            $nom       = trim($_POST['nom'] ?? '');
            $prenom    = trim($_POST['prenom'] ?? '');

            if ($matricule === '' || $nom === '' || $prenom === '') {
                $erreur = 'Tous les champs sont obligatoires.';
            } elseif ($action === 'ajouter') {
                $stmt = $pdo->prepare("INSERT INTO etudiants (matricule, nom, prenom) VALUES (:m, :n, :p)");
                $stmt->execute([':m' => $matricule, ':n' => $nom, ':p' => $prenom]);
                $_SESSION['flash'] = 'Étudiant ajouté. Pense à l\'inscrire à ses matières dans « Inscriptions ».';
                header('Location: ' . BASE_URL . '/pages/etudiants.php');
                exit;
            } else {
                $stmt = $pdo->prepare("UPDATE etudiants SET matricule = :m, nom = :n, prenom = :p WHERE id = :id");
                $stmt->execute([':m' => $matricule, ':n' => $nom, ':p' => $prenom, ':id' => (int) $_POST['id']]);
                $_SESSION['flash'] = 'Étudiant modifié.';
                header('Location: ' . BASE_URL . '/pages/etudiants.php');
                exit;
            }
        } elseif ($action === 'supprimer') {
            $stmt = $pdo->prepare("DELETE FROM etudiants WHERE id = :id");
            $stmt->execute([':id' => (int) $_POST['id']]);
            $_SESSION['flash'] = 'Étudiant supprimé.';
            header('Location: ' . BASE_URL . '/pages/etudiants.php');
            exit;
        }
    } catch (PDOException $ex) {
        $erreur = ($ex->getCode() == 23000)
            ? 'Ce matricule existe déjà.'
            : 'Erreur : ' . $ex->getMessage();
    }
}

// Mode modification : on pré-remplit le formulaire
$edit = null;
if (isset($_GET['modifier'])) {
    $stmt = $pdo->prepare("SELECT * FROM etudiants WHERE id = :id");
    $stmt->execute([':id' => (int) $_GET['modifier']]);
    $edit = $stmt->fetch() ?: null;
}

// Liste avec les matières suivies
$etudiants = $pdo->query(
    "SELECT e.id, e.matricule, e.nom, e.prenom,
            GROUP_CONCAT(c.intitule ORDER BY c.intitule SEPARATOR ', ') AS matieres
     FROM etudiants e
     LEFT JOIN inscriptions i ON i.id_etudiant = e.id
     LEFT JOIN cours c ON c.id = i.id_cours
     GROUP BY e.id, e.matricule, e.nom, e.prenom
     ORDER BY e.nom, e.prenom"
)->fetchAll();

$titre = 'Étudiants';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Étudiants</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <form method="post" class="formulaire">
        <input type="hidden" name="action" value="<?= $edit ? 'modifier' : 'ajouter' ?>">
        <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
        <div><label>Matricule</label><input type="text" name="matricule" value="<?= e($edit['matricule'] ?? '') ?>" required></div>
        <div><label>Nom</label><input type="text" name="nom" value="<?= e($edit['nom'] ?? '') ?>" required></div>
        <div><label>Prénom</label><input type="text" name="prenom" value="<?= e($edit['prenom'] ?? '') ?>" required></div>
        <button class="btn" type="submit"><?= $edit ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($edit): ?><a class="btn btn-gris" href="<?= BASE_URL ?>/pages/etudiants.php">Annuler</a><?php endif; ?>
    </form>

    <?php if (count($etudiants) === 0): ?>
        <p class="vide">Aucun étudiant pour le moment.</p>
    <?php else: ?>
    <table>
        <tr><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Matières</th><th>Actions</th></tr>
        <?php foreach ($etudiants as $et): ?>
        <tr>
            <td><?= e($et['matricule']) ?></td>
            <td><?= e($et['nom']) ?></td>
            <td><?= e($et['prenom']) ?></td>
            <td><?= $et['matieres'] ? e($et['matieres']) : '<span class="vide">aucune</span>' ?></td>
            <td>
                <div class="actions-etudiant">
                <a class="btn btn-petit" href="<?= BASE_URL ?>/pages/etudiants.php?modifier=<?= (int) $et['id'] ?>">Modifier</a>
                <form method="post" onsubmit="return confirm('Supprimer cet étudiant ? Ses présences seront aussi supprimées.');">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id" value="<?= (int) $et['id'] ?>">
                    <button class="btn btn-petit btn-danger" type="submit">Supprimer</button>
                </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
