<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerConnexion();

$erreur = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

$cours     = $pdo->query("SELECT * FROM cours ORDER BY intitule")->fetchAll();
$etudiants = $pdo->query("SELECT * FROM etudiants ORDER BY nom, prenom")->fetchAll();

$source  = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$idCours = (int) ($source['cours'] ?? 0);

$matiere = null;
foreach ($cours as $c) {
    if ((int) $c['id'] === $idCours) { $matiere = $c; }
}

// ---------- Enregistrement des inscriptions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enregistrer' && $matiere) {
    $coches  = array_map('intval', is_array($_POST['inscrits'] ?? null) ? $_POST['inscrits'] : []);
    $valides = array_map('intval', array_column($etudiants, 'id'));
    $coches  = array_values(array_intersect($coches, $valides));

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("DELETE FROM inscriptions WHERE id_cours = :c");
        $stmt->execute([':c' => $idCours]);

        $ins = $pdo->prepare("INSERT INTO inscriptions (id_etudiant, id_cours) VALUES (:e, :c)");
        foreach ($coches as $idEtudiant) {
            $ins->execute([':e' => $idEtudiant, ':c' => $idCours]);
        }
        $pdo->commit();

        $_SESSION['flash'] = 'Inscriptions enregistrées : ' . count($coches) . ' étudiant(s) inscrit(s).';
        header('Location: ' . BASE_URL . '/pages/inscriptions.php?cours=' . $idCours);
        exit;
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $erreur = 'Erreur : ' . $ex->getMessage();
    }
}

// Étudiants actuellement inscrits à la matière choisie
$inscrits = [];
if ($matiere) {
    $stmt = $pdo->prepare("SELECT id_etudiant FROM inscriptions WHERE id_cours = :c");
    $stmt->execute([':c' => $idCours]);
    $inscrits = array_map('intval', array_column($stmt->fetchAll(), 'id_etudiant'));
}

$titre = 'Inscriptions';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Inscriptions</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <div class="info">
        Coche les étudiants qui suivent la matière.

    <?php if (count($cours) === 0): ?>
        <p class="vide">Ajoute d'abord une matière dans <a href="<?= BASE_URL ?>/pages/cours.php">Matières</a>.</p>
    <?php else: ?>

    <form method="get" class="formulaire">
        <div>
            <label>Matière</label>
            <select name="cours" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($cours as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $idCours === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['intitule']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn" type="submit">Afficher</button>
    </form>

    <?php if ($matiere): ?>
        <?php if (count($etudiants) === 0): ?>
            <p class="vide">Aucun étudiant pour le moment. <a href="<?= BASE_URL ?>/pages/etudiants.php">Ajouter des étudiants</a></p>
        <?php else: ?>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="cours" value="<?= $idCours ?>">

            <div class="barre-appel">
                <div class="compteur">
                    <?= e($matiere['intitule']) ?> : <strong id="nb-inscrits">0</strong> inscrit(s) sur <?= count($etudiants) ?>
                </div>
                <div>
                    <button type="button" class="btn btn-petit btn-gris" id="tout-cocher">Tout cocher</button>
                    <button type="button" class="btn btn-petit btn-gris" id="tout-decocher">Tout décocher</button>
                </div>
            </div>

            <table>
                <tr><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Inscrit</th></tr>
                <?php foreach ($etudiants as $et): ?>
                <tr>
                    <td><?= e($et['matricule']) ?></td>
                    <td><?= e($et['nom']) ?></td>
                    <td><?= e($et['prenom']) ?></td>
                    <td>
                        <input type="checkbox" class="case-inscrit" name="inscrits[]"
                               value="<?= (int) $et['id'] ?>" <?= in_array((int) $et['id'], $inscrits, true) ? 'checked' : '' ?>>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>

            <p><button class="btn" type="submit">Enregistrer les inscriptions</button></p>
        </form>

        <script>
        var cases = document.querySelectorAll('.case-inscrit');
        function maj() {
            var n = 0;
            cases.forEach(function (c) { if (c.checked) { n++; } });
            document.getElementById('nb-inscrits').textContent = n;
        }
        cases.forEach(function (c) { c.addEventListener('change', maj); });
        document.getElementById('tout-cocher').addEventListener('click', function () {
            cases.forEach(function (c) { c.checked = true; });
            maj();
        });
        document.getElementById('tout-decocher').addEventListener('click', function () {
            cases.forEach(function (c) { c.checked = false; });
            maj();
        });
        maj();
        </script>
        <?php endif; ?>
    <?php endif; ?>

    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
