<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/outils.php';
exigerConnexion();

$erreur = '';
$cours   = $pdo->query("SELECT * FROM cours ORDER BY intitule")->fetchAll();
$idCours = (int) ($_GET['cours'] ?? 0);
$du      = $_GET['du'] ?? '';
$au      = $_GET['au'] ?? '';
if ($du !== '' && !dateValide($du)) { $du = ''; }
if ($au !== '' && !dateValide($au)) { $au = ''; }

// ---------- Téléchargement du CSV ----------
if ($idCours > 0) {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE id = :id");
    $stmt->execute([':id' => $idCours]);
    $matiere = $stmt->fetch();

    if (!$matiere) {
        $erreur = 'Matière introuvable.';
    } else {
        $where  = ['s.id_cours = :cours'];
        $params = [':cours' => $idCours];
        if ($du !== '') { $where[] = 's.date_seance >= :du'; $params[':du'] = $du; }
        if ($au !== '') { $where[] = 's.date_seance <= :au'; $params[':au'] = $au; }
        $clause = 'WHERE ' . implode(' AND ', $where);

        // Séances de la période (colonnes du fichier)
        $stmt = $pdo->prepare("SELECT s.id, s.date_seance FROM seances s $clause ORDER BY s.date_seance, s.id");
        $stmt->execute($params);
        $seances = $stmt->fetchAll();

        if (count($seances) === 0) {
            $erreur = 'Aucune séance pour cette matière sur cette période.';
        } else {
            // Présences : $statuts[id_etudiant][id_seance] = 'present' | 'retard' | 'absent'
            $stmt = $pdo->prepare(
                "SELECT p.id_etudiant, p.id_seance, p.statut
                 FROM presences p JOIN seances s ON s.id = p.id_seance $clause"
            );
            $stmt->execute($params);
            $statuts = [];
            foreach ($stmt->fetchAll() as $p) {
                $statuts[$p['id_etudiant']][$p['id_seance']] = $p['statut'];
            }

            // Inscrits à la matière + étudiants ayant des présences sur la période
            $stmt = $pdo->prepare(
                "SELECT e.* FROM etudiants e
                 WHERE e.id IN (SELECT id_etudiant FROM inscriptions WHERE id_cours = :insc)
                    OR e.id IN (SELECT p.id_etudiant FROM presences p JOIN seances s ON s.id = p.id_seance $clause)
                 ORDER BY e.nom, e.prenom"
            );
            $stmt->execute($params + [':insc' => $idCours]);
            $etudiants = $stmt->fetchAll();

            // Nom de fichier sans accents ni espaces
            $slug = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $matiere['intitule']);
            $slug = trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $slug), '_');
            if ($slug === '') { $slug = 'matiere'; }
            $fichier = 'presence_' . $slug . '_' . date('Y-m-d') . '.csv';

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fichier . '"');

            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF"); // BOM UTF-8 pour qu'Excel affiche les accents

            // Ligne d'information, puis ligne vide
            fputcsv($sortie, ['Matière : ' . $matiere['intitule'], 'Enseignant : ' . $matiere['enseignant']], ';', '"', '\\');
            fputcsv($sortie, [], ';', '"', '\\');

            // En-tête
            $entete = ['Matricule', 'Nom', 'Prénom'];
            foreach ($seances as $s) {
                $entete[] = dateFr($s['date_seance']);
            }
            array_push($entete, 'Total présences', 'Dont retards', 'Total absences', 'Taux de présence');
            fputcsv($sortie, $entete, ';', '"', '\\');

            // Une ligne par étudiant (P = présent, R = retard, A = absent)
            foreach ($etudiants as $et) {
                $ligne = [$et['matricule'], $et['nom'], $et['prenom']];
                $nbP = 0; $nbR = 0; $nbA = 0;
                foreach ($seances as $s) {
                    $st = $statuts[$et['id']][$s['id']] ?? null;
                    if ($st === 'present')     { $ligne[] = 'P'; $nbP++; }
                    elseif ($st === 'retard')  { $ligne[] = 'R'; $nbR++; }
                    elseif ($st === 'absent')  { $ligne[] = 'A'; $nbA++; }
                    else                       { $ligne[] = '-'; }
                }
                // Un retard compte comme une présence
                $presences = $nbP + $nbR;
                $total = $presences + $nbA;
                array_push($ligne, $presences, $nbR, $nbA, $total > 0 ? round($presences * 100 / $total) . ' %' : '-');
                fputcsv($sortie, $ligne, ';', '"', '\\');
            }

            fclose($sortie);
            exit;
        }
    }
}

// ---------- Page de choix ----------
$titre = 'Export CSV';
require __DIR__ . '/../includes/header.php';
?>
<main>
    <h1>Export CSV</h1>

    <?php if ($erreur): ?><div class="erreur"><?= e($erreur) ?></div><?php endif; ?>

    <div class="info">
        Choisis une matière : le fichier contient une ligne par étudiant inscrit et une colonne par séance
        (P = présent, R = retard, A = absent), avec les totaux.
        Laisse les dates vides pour exporter toute l'année.
    </div>

    <form method="get" class="formulaire">
        <div>
            <label>Matière</label>
            <select name="cours" required>
                <option value="">-- Choisir --</option>
                <?php foreach ($cours as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $idCours === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= e($c['intitule']) ?> (<?= e($c['enseignant']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div><label>Du (facultatif)</label><input type="date" name="du" value="<?= e($du) ?>"></div>
        <div><label>Au (facultatif)</label><input type="date" name="au" value="<?= e($au) ?>"></div>
        <button class="btn" type="submit">Télécharger le CSV</button>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
