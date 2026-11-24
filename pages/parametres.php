<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerConnexion();

$erreur = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$idUtilisateur = (int) $_SESSION['id_utilisateur'];
$themes = ['bleu' => 'Bleu', 'rose' => 'Rose', 'vert' => 'Vert'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---------- Apparence : couleur et disposition ----------
    if ($action === 'apparence') {
        $theme       = $_POST['theme'] ?? 'bleu';
        $disposition = $_POST['disposition'] ?? 'haut';
        if (!array_key_exists($theme, $themes)) { $theme = 'bleu'; }
        if (!in_array($disposition, ['haut', 'cote'], true)) { $disposition = 'haut'; }

        $stmt = $pdo->prepare("UPDATE utilisateurs SET theme = :t, disposition = :d WHERE id = :id");
        $stmt->execute([':t' => $theme, ':d' => $disposition, ':id' => $idUtilisateur]);

        $_SESSION['theme'] = $theme;
        $_SESSION['disposition'] = $disposition;
        $_SESSION['flash'] = 'Apparence enregistrée.';
        header('Location: ' . BASE_URL . '/pages/parametres.php');
        exit;
    }

    // ---------- Changement de mot de passe ----------
    if ($action === 'motdepasse') {
        $ancien       = $_POST['ancien'] ?? '';
        $nouveau      = $_POST['nouveau'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id");
        $stmt->execute([':id' => $idUtilisateur]);
        $hash = $stmt->fetchColumn();

        if (!$hash || !password_verify($ancien, $hash)) {
            $erreur = 'Ton mot de passe actuel est incorrect.';
        } elseif (strlen($nouveau) < 6) {
            $erreur = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        } elseif ($nouveau !== $confirmation) {
            $erreur = 'La confirmation ne correspond pas au nouveau mot de passe.';
        } else {
            $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :m WHERE id = :id");
            $stmt->execute([':m' => password_hash($nouveau, PASSWORD_DEFAULT), ':id' => $idUtilisateur]);
            $_SESSION['flash'] = 'Mot de passe modifié.';
            header('Location: ' . BASE_URL . '/pages/parametres.php');
            exit;
        }
    }
}

$themeActuel = $_SESSION['theme'] ?? 'bleu';
$dispoActuelle = $_SESSION['disposition'] ?? 'haut';

$titre = 'Mon compte';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Mon compte</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <!-- Apparence -->
    <form method="post" class="bloc">
        <h2>Apparence</h2>
        <input type="hidden" name="action" value="apparence">

        <label class="titre">Couleur</label>
        <div>
            <?php foreach ($themes as $cle => $nomTheme): ?>
                <label class="pastille pastille-<?= $cle ?>">
                    <input type="radio" name="theme" value="<?= $cle ?>" <?= $themeActuel === $cle ? 'checked' : '' ?>>
                    <span class="rond"></span> <?= e($nomTheme) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <label class="titre">Disposition du menu</label>
        <div>
            <label class="choix choix-neutre">
                <input type="radio" name="disposition" value="haut" <?= $dispoActuelle === 'haut' ? 'checked' : '' ?>>
                <span>Menu en haut</span>
            </label>
            <label class="choix choix-neutre">
                <input type="radio" name="disposition" value="cote" <?= $dispoActuelle === 'cote' ? 'checked' : '' ?>>
                <span>Menu à gauche</span>
            </label>
        </div>

        <p class="vide"></p>
        <button class="btn" type="submit">Enregistrer</button>
    </form>

    <!-- Mot de passe -->
    <form method="post" class="bloc">
        <h2>Changer mon mot de passe</h2>
        <input type="hidden" name="action" value="motdepasse">
        <p><label class="champ">Mot de passe actuel</label><input type="password" name="ancien" required></p>
        <p><label class="champ">Nouveau mot de passe (6 caractères min.)</label><input type="password" name="nouveau" required minlength="6"></p>
        <p><label class="champ">Confirmer le nouveau mot de passe</label><input type="password" name="confirmation" required></p>
        <button class="btn" type="submit">Modifier le mot de passe</button>
    </form>
</main>

<script>
// Aperçu immédiat de la couleur et de la disposition
document.querySelectorAll('input[name=theme]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.body.classList.remove('theme-bleu', 'theme-rose', 'theme-vert');
        document.body.classList.add('theme-' + r.value);
    });
});
document.querySelectorAll('input[name=disposition]').forEach(function (r) {
    r.addEventListener('change', function () {
        document.body.classList.remove('disp-haut', 'disp-cote');
        document.body.classList.add('disp-' + r.value);
    });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
