<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerConnexion();

$message = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// ---------- Suppression d'une séance (erreur de date, par exemple) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer_seance') {
    $stmt = $pdo->prepare("DELETE FROM seances WHERE id = :id");
    $stmt->execute([':id' => (int) $_POST['id']]);
    $_SESSION['flash'] = 'Séance supprimée.';
    header('Location: ' . BASE_URL . '/pages/historique.php');
    exit;
}

// ---------- Filtres ----------
$cours   = $pdo->query("SELECT * FROM cours ORDER BY intitule")->fetchAll();
$idCours = (int) ($_GET['cours'] ?? 0);
$du      = $_GET['du'] ?? '';
$au      = $_GET['au'] ?? '';
if ($du !== '' && !dateValide($du)) { $du = ''; }
if ($au !== '' && !dateValide($au)) { $au = ''; }

$where  = [];
$params = [];
if ($idCours > 0) { $where[] = 's.id_cours = :cours';  $params[':cours'] = $idCours; }
if ($du !== '')   { $where[] = 's.date_seance >= :du'; $params[':du'] = $du; }
if ($au !== '')   { $where[] = 's.date_seance <= :au'; $params[':au'] = $au; }
$clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Paramètres à conserver dans les liens
$qs = http_build_query(array_filter([
    'cours' => $idCours ?: null,
    'du'    => $du ?: null,
    'au'    => $au ?: null,
]));

// ---------- Séances correspondant aux filtres ----------
$sql = "SELECT s.id, s.id_cours, s.date_seance, c.intitule,
               COALESCE(SUM(p.statut = 'present'), 0) AS presents,
               COALESCE(SUM(p.statut = 'retard'), 0)  AS retards,
               COALESCE(SUM(p.statut = 'absent'), 0)  AS absents
        FROM seances s
        JOIN cours c ON c.id = s.id_cours
        LEFT JOIN presences p ON p.id_seance = s.id
        $clause
        GROUP BY s.id, s.id_cours, s.date_seance, c.intitule
        ORDER BY s.date_seance DESC, s.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$seances = $stmt->fetchAll();

// ---------- Récapitulatif par étudiant ----------
// Si une matière est choisie : ses inscrits + ceux qui ont des présences enregistrées
$whereRecap = '';
$paramsRecap = $params;
if ($idCours > 0) {
    $whereRecap = "WHERE e.id IN (SELECT id_etudiant FROM inscriptions WHERE id_cours = :insc)
                      OR pr.id_etudiant IS NOT NULL";
    $paramsRecap[':insc'] = $idCours;
}
$sql = "SELECT e.id, e.matricule, e.nom, e.prenom,
               COALESCE(SUM(pr.statut = 'present'), 0) AS presents,
               COALESCE(SUM(pr.statut = 'retard'), 0)  AS retards,
               COALESCE(SUM(pr.statut = 'absent'), 0)  AS absents
        FROM etudiants e
        LEFT JOIN (
            SELECT p.id_etudiant, p.statut
            FROM presences p
            JOIN seances s ON s.id = p.id_seance
            $clause
        ) pr ON pr.id_etudiant = e.id
        $whereRecap
        GROUP BY e.id, e.matricule, e.nom, e.prenom
        ORDER BY e.nom, e.prenom";
$stmt = $pdo->prepare($sql);
$stmt->execute($paramsRecap);
$recap = $stmt->fetchAll();

// ---------- Détail d'une séance ----------
$detail = null;
$detailLignes = [];
if (isset($_GET['seance'])) {
    $stmt = $pdo->prepare(
        "SELECT s.id, s.id_cours, s.date_seance, c.intitule, u.nom AS auteur
         FROM seances s
         JOIN cours c ON c.id = s.id_cours
         LEFT JOIN utilisateurs u ON u.id = s.id_utilisateur
         WHERE s.id = :id"
    );
    $stmt->execute([':id' => (int) $_GET['seance']]);
    $detail = $stmt->fetch() ?: null;

    if ($detail) {
        $stmt = $pdo->prepare(
            "SELECT e.matricule, e.nom, e.prenom, p.statut
             FROM presences p JOIN etudiants e ON e.id = p.id_etudiant
             WHERE p.id_seance = :id ORDER BY e.nom, e.prenom"
        );
        $stmt->execute([':id' => $detail['id']]);
        $detailLignes = $stmt->fetchAll();
    }
}

$titre = 'Historique';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Historique</h1>

    <?php if ($message): ?><div class="succes"><?= e($message) ?></div><?php endif; ?>

    <!-- Filtres -->
    <form method="get" class="formulaire">
        <div>
            <label>Matière</label>
            <select name="cours">
                <option value="0">Toutes les matières</option>
                <?php foreach ($cours as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $idCours === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['intitule']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>Du</label><input type="date" name="du" value="<?= e($du) ?>"></div>
        <div><label>Au</label><input type="date" name="au" value="<?= e($au) ?>"></div>
        <button class="btn" type="submit">Filtrer</button>
        <a class="btn btn-gris" href="<?= BASE_URL ?>/pages/historique.php">Réinitialiser</a>
    </form>

    <!-- Détail d'une séance -->
    <?php if ($detail): ?>
        <h2>Détail : <?= e($detail['intitule']) ?> du <?= e(dateFr($detail['date_seance'])) ?></h2>
        <?php if ($detail['auteur']): ?>
            <p class="vide">Dernier enregistrement par <?= e($detail['auteur']) ?></p>
        <?php endif; ?>
        <table>
            <tr><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Statut</th></tr>
            <?php foreach ($detailLignes as $l): ?>
            <tr>
                <td><?= e($l['matricule']) ?></td>
                <td><?= e($l['nom']) ?></td>
                <td><?= e($l['prenom']) ?></td>
                <td><span class="badge badge-<?= e($l['statut']) ?>"><?= e(STATUTS[$l['statut']] ?? $l['statut']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
        <div class="actions-seance">
            <a class="btn btn-petit" href="<?= BASE_URL ?>/pages/appel.php?cours=<?= (int) $detail['id_cours'] ?>&date=<?= e($detail['date_seance']) ?>">Modifier cet appel</a>
            <form method="post" onsubmit="return confirm('Supprimer cette séance et toutes ses présences ?');">
                <input type="hidden" name="action" value="supprimer_seance">
                <input type="hidden" name="id" value="<?= (int) $detail['id'] ?>">
                <button class="btn btn-petit btn-danger" type="submit">Supprimer la séance</button>
            </form>
            <a class="btn btn-petit btn-gris" href="<?= BASE_URL ?>/pages/historique.php<?= $qs ? '?' . e($qs) : '' ?>">Fermer</a>
        </div>
    <?php endif; ?>

    <!-- Liste des séances -->
    <h2>Séances (<?= count($seances) ?>)</h2>
    <?php if (count($seances) === 0): ?>
        <p class="vide">Aucune séance pour ces critères.</p>
    <?php else: ?>
    <table>
        <tr><th>Date</th><th>Matière</th><th>Présents</th><th>Retards</th><th>Absents</th><th></th></tr>
        <?php foreach ($seances as $s): ?>
        <tr>
            <td><?= e(dateFr($s['date_seance'])) ?></td>
            <td><?= e($s['intitule']) ?></td>
            <td><?= (int) $s['presents'] ?></td>
            <td><?= (int) $s['retards'] ?></td>
            <td><?= (int) $s['absents'] ?></td>
            <td><a class="btn btn-petit" href="<?= BASE_URL ?>/pages/historique.php?<?= e($qs ? $qs . '&' : '') ?>seance=<?= (int) $s['id'] ?>">Détail</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <!-- Récapitulatif par étudiant -->
    <h2>Récapitulatif par étudiant</h2>
    <?php if (count($seances) === 0): ?>
        <p class="vide">Aucune donnée à résumer.</p>
    <?php else: ?>
    <p class="vide">Un retard compte comme une présence dans le taux.</p>
    <table>
        <tr><th>Matricule</th><th>Nom</th><th>Prénom</th><th>Présents</th><th>Retards</th><th>Absents</th><th>Taux</th></tr>
        <?php foreach ($recap as $r): ?>
            <?php
                $total = (int) $r['presents'] + (int) $r['retards'] + (int) $r['absents'];
                $taux  = $total > 0 ? round(((int) $r['presents'] + (int) $r['retards']) * 100 / $total) . ' %' : '-';
            ?>
        <tr>
            <td><?= e($r['matricule']) ?></td>
            <td><?= e($r['nom']) ?></td>
            <td><?= e($r['prenom']) ?></td>
            <td><?= (int) $r['presents'] ?></td>
            <td><?= (int) $r['retards'] ?></td>
            <td><?= (int) $r['absents'] ?></td>
            <td><?= e($taux) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
