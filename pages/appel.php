<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerConnexion();

$erreur = '';
$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// Retrouve l'id de la séance (0 si elle n'existe pas encore)
function trouverSeance($pdo, $idCours, $date) {
    $stmt = $pdo->prepare("SELECT id FROM seances WHERE id_cours = :c AND date_seance = :d");
    $stmt->execute([':c' => $idCours, ':d' => $date]);
    return (int) $stmt->fetchColumn();
}

// Étudiants inscrits à la matière + ceux qui ont déjà une ligne dans cette séance
function etudiantsDeLaSeance($pdo, $idCours, $idSeance) {
    $stmt = $pdo->prepare(
        "SELECT e.* FROM etudiants e
         WHERE e.id IN (SELECT id_etudiant FROM inscriptions WHERE id_cours = :c)
            OR e.id IN (SELECT id_etudiant FROM presences WHERE id_seance = :s)
         ORDER BY e.nom, e.prenom"
    );
    $stmt->execute([':c' => $idCours, ':s' => $idSeance]);
    return $stmt->fetchAll();
}

$cours = $pdo->query("SELECT * FROM cours ORDER BY intitule")->fetchAll();

// Matière et date choisies (POST à l'enregistrement, GET à l'affichage)
$source  = ($_SERVER['REQUEST_METHOD'] === 'POST') ? $_POST : $_GET;
$idCours = (int) ($source['cours'] ?? 0);
$date    = $source['date'] ?? date('Y-m-d');

$matiere = null;
foreach ($cours as $c) {
    if ((int) $c['id'] === $idCours) { $matiere = $c; }
}
$choixValide = ($matiere !== null && dateValide($date));

// ---------- Enregistrement de l'appel ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enregistrer') {
    if (!$choixValide) {
        $erreur = 'Choisis une matière et une date valide.';
    } else {
        $postStatuts = is_array($_POST['statut'] ?? null) ? $_POST['statut'] : [];

        try {
            $pdo->beginTransaction();

            // Retrouve la séance, ou la crée
            $idSeance = trouverSeance($pdo, $idCours, $date);
            if ($idSeance === 0) {
                $stmt = $pdo->prepare("INSERT INTO seances (id_cours, date_seance) VALUES (:c, :d)");
                $stmt->execute([':c' => $idCours, ':d' => $date]);
                $idSeance = (int) $pdo->lastInsertId();
            }

            $liste = etudiantsDeLaSeance($pdo, $idCours, $idSeance);

            if (count($liste) === 0) {
                $pdo->rollBack();
                $erreur = "Aucun étudiant n'est inscrit à cette matière.";
            } else {
                $ins = $pdo->prepare(
                    "INSERT INTO presences (id_seance, id_etudiant, statut)
                     VALUES (:s, :e, :st)
                     ON DUPLICATE KEY UPDATE statut = :st2"
                );
                $nb = ['present' => 0, 'retard' => 0, 'absent' => 0];

                foreach ($liste as $et) {
                    $st = $postStatuts[$et['id']] ?? 'present';
                    if (!array_key_exists($st, STATUTS)) { $st = 'present'; }
                    $ins->execute([':s' => $idSeance, ':e' => $et['id'], ':st' => $st, ':st2' => $st]);
                    $nb[$st]++;
                }

                // On note qui a fait (ou modifié) l'appel
                $stmt = $pdo->prepare("UPDATE seances SET id_utilisateur = :u WHERE id = :s");
                $stmt->execute([':u' => $_SESSION['id_utilisateur'], ':s' => $idSeance]);

                $pdo->commit();

                $_SESSION['flash'] = 'Appel enregistré : ' . $nb['present'] . ' présent(s), '
                                   . $nb['retard'] . ' en retard, ' . $nb['absent'] . ' absent(s).';
                header('Location: ' . BASE_URL . '/pages/appel.php?cours=' . $idCours . '&date=' . urlencode($date));
                exit;
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $erreur = 'Erreur : ' . $ex->getMessage();
        }
    }
}

// ---------- Chargement de la liste (et d'un appel existant) ----------
$etudiants = [];
$statuts = [];
$seanceExiste = false;
$auteur = '';

if ($choixValide) {
    $idSeance = trouverSeance($pdo, $idCours, $date);
    $etudiants = etudiantsDeLaSeance($pdo, $idCours, $idSeance);

    if ($idSeance > 0) {
        $seanceExiste = true;
        $stmt = $pdo->prepare("SELECT id_etudiant, statut FROM presences WHERE id_seance = :s");
        $stmt->execute([':s' => $idSeance]);
        foreach ($stmt->fetchAll() as $p) {
            $statuts[$p['id_etudiant']] = $p['statut'];
        }
        $stmt = $pdo->prepare(
            "SELECT u.nom FROM seances s LEFT JOIN utilisateurs u ON u.id = s.id_utilisateur WHERE s.id = :s"
        );
        $stmt->execute([':s' => $idSeance]);
        $auteur = (string) $stmt->fetchColumn();
    }
}

$titre = "Faire l'appel";
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Faire l'appel</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <?php if (count($cours) === 0): ?>
        <p class="vide">Ajoute d'abord une matière dans <a href="<?= BASE_URL ?>/pages/cours.php">Matières</a>.</p>
    <?php else: ?>

    <!-- Choix de la matière et de la date -->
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
        <div>
            <label>Date</label>
            <input type="date" name="date" value="<?= e($date) ?>" required>
        </div>
        <button class="btn" type="submit">Afficher</button>
    </form>

    <?php if ($choixValide): ?>
        <?php if ($seanceExiste): ?>
            <div class="info">
                Un appel existe déjà pour cette séance<?= $auteur !== '' ? ' (dernier enregistrement par ' . e($auteur) . ')' : '' ?> :
                tu peux le modifier.
            </div>
        <?php endif; ?>

        <?php if (count($etudiants) === 0): ?>
            <p class="vide">
                Aucun étudiant n'est inscrit à cette matière.
                <a href="<?= BASE_URL ?>/pages/inscriptions.php?cours=<?= $idCours ?>">Gérer les inscriptions</a>
            </p>
        <?php else: ?>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="cours" value="<?= $idCours ?>">
            <input type="hidden" name="date" value="<?= e($date) ?>">

            <div class="barre-appel">
                <div class="compteur">
                    Présents : <strong id="nb-presents">0</strong> &nbsp;|&nbsp;
                    Retards : <strong id="nb-retards">0</strong> &nbsp;|&nbsp;
                    Absents : <strong id="nb-absents">0</strong>
                </div>
                <div>
                    <button type="button" class="btn btn-petit btn-gris" id="tout-present">Tout présent</button>
                    <button type="button" class="btn btn-petit btn-gris" id="tout-absent">Tout absent</button>
                </div>
            </div>

            <table>
                <tr><th>N°</th><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Statut</th></tr>
                <?php foreach ($etudiants as $i => $et): ?>
                    <?php $actuel = $statuts[$et['id']] ?? 'present'; ?>
                    <tr class="ligne-eleve">
                        <td><?= $i + 1 ?></td>
                        <td><?= e($et['matricule']) ?></td>
                        <td><?= e($et['nom']) ?></td>
                        <td><?= e($et['prenom']) ?></td>
                        <td>
                            <?php foreach (STATUTS as $valeur => $libelle): ?>
                                <label class="choix choix-<?= $valeur ?>">
                                    <input type="radio" name="statut[<?= (int) $et['id'] ?>]"
                                           value="<?= $valeur ?>" <?= $actuel === $valeur ? 'checked' : '' ?>>
                                    <span><?= e($libelle) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <p><button class="btn" type="submit">Enregistrer l'appel</button></p>
        </form>

        <script>
        var lignes = document.querySelectorAll('tr.ligne-eleve');

        function maj() {
            var n = { present: 0, retard: 0, absent: 0 };
            lignes.forEach(function (tr) {
                var coche = tr.querySelector('input[type=radio]:checked');
                var v = coche ? coche.value : 'present';
                n[v]++;
                tr.classList.remove('ligne-retard', 'ligne-absent');
                if (v !== 'present') { tr.classList.add('ligne-' + v); }
            });
            document.getElementById('nb-presents').textContent = n.present;
            document.getElementById('nb-retards').textContent = n.retard;
            document.getElementById('nb-absents').textContent = n.absent;
        }

        function toutMettre(valeur) {
            lignes.forEach(function (tr) {
                var r = tr.querySelector('input[value="' + valeur + '"]');
                if (r) { r.checked = true; }
            });
            maj();
        }

        document.querySelectorAll('.ligne-eleve input[type=radio]').forEach(function (r) {
            r.addEventListener('change', maj);
        });
        document.getElementById('tout-present').addEventListener('click', function () { toutMettre('present'); });
        document.getElementById('tout-absent').addEventListener('click', function () { toutMettre('absent'); });
        maj();
        </script>
        <?php endif; ?>
    <?php endif; ?>

    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
