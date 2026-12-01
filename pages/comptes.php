<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerAdmin();   // page réservée à l'administrateur

$erreur = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'creer') {
            $nom  = trim($_POST['nom'] ?? '');
            $mdp  = $_POST['mot_de_passe'] ?? '';
            $role = (($_POST['role'] ?? '') === 'admin') ? 'admin' : 'chef';

            if (strlen($nom) < 3) {
                $erreur = "L'identifiant doit contenir au moins 3 caractères.";
            } elseif (strlen($mdp) < 6) {
                $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
            } else {
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, mot_de_passe, role) VALUES (:n, :m, :r)");
                $stmt->execute([':n' => $nom, ':m' => password_hash($mdp, PASSWORD_DEFAULT), ':r' => $role]);
                $_SESSION['flash'] = 'Compte « ' . $nom . ' » créé.';
                header('Location: ' . BASE_URL . '/pages/comptes.php');
                exit;
            }
        } elseif ($action === 'mdp') {
            $nouveau = $_POST['nouveau'] ?? '';
            if (strlen($nouveau) < 6) {
                $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
            } else {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :m WHERE id = :id");
                $stmt->execute([':m' => password_hash($nouveau, PASSWORD_DEFAULT), ':id' => (int) $_POST['id']]);
                $_SESSION['flash'] = 'Mot de passe modifié.';
                header('Location: ' . BASE_URL . '/pages/comptes.php');
                exit;
            }
        } elseif ($action === 'supprimer') {
            $id = (int) $_POST['id'];
            if ($id === (int) $_SESSION['id_utilisateur']) {
                $erreur = 'Tu ne peux pas supprimer ton propre compte.';
            } else {
                $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $_SESSION['flash'] = 'Compte supprimé.';
                header('Location: ' . BASE_URL . '/pages/comptes.php');
                exit;
            }
        }
    } catch (PDOException $ex) {
        $erreur = ($ex->getCode() == 23000)
            ? 'Cet identifiant existe déjà.'
            : 'Erreur : ' . $ex->getMessage();
    }
}

$comptes = $pdo->query("SELECT id, nom, role FROM utilisateurs ORDER BY nom")->fetchAll();

$titre = 'Comptes';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Comptes</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <div class="info">
        Gère les comptes utilisateurs.
    </div>

    <form method="post" class="formulaire">
        <input type="hidden" name="action" value="creer">
        <div><label>Identifiant</label><input type="text" name="nom" required></div>
        <div><label>Mot de passe (6 caractères min.)</label><input type="password" name="mot_de_passe" required minlength="6"></div>
        <fieldset class="choix-role">
            <legend>Rôle</legend>
            <label class="carte-role">
                <input type="radio" name="role" value="chef" checked>
                <span class="role-icone" aria-hidden="true">C</span>
                <span class="role-texte">
                    <strong>Chef de classe</strong>
                    <small>Gère les présences et les cours</small>
                </span>
            </label>
            <label class="carte-role">
                <input type="radio" name="role" value="admin">
                <span class="role-icone" aria-hidden="true">A</span>
                <span class="role-texte">
                    <strong>Administrateur</strong>
                    <small>Accès complet à toutes les fonctions</small>
                </span>
            </label>
        </fieldset>
        <button class="btn" type="submit">Créer le compte</button>
    </form>

    <table>
        <tr><th>Identifiant</th><th>Rôle</th><th>Nouveau mot de passe</th><th></th></tr>
        <?php foreach ($comptes as $c): ?>
        <tr>
            <td><?= e($c['nom']) ?></td>
            <td><?= $c['role'] === 'admin' ? 'Administrateur' : 'Chef de classe' ?></td>
            <td>
                <form method="post" class="en-ligne">
                    <input type="hidden" name="action" value="mdp">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <input type="password" name="nouveau" placeholder="Nouveau" required minlength="6">
                    <button class="btn btn-petit" type="submit">Changer</button>
                </form>
            </td>
            <td>
                <?php if ((int) $c['id'] !== (int) $_SESSION['id_utilisateur']): ?>
                <form method="post" onsubmit="return confirm('Supprimer ce compte ?');">
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <button class="btn btn-petit btn-danger" type="submit">Supprimer</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
