<?php
// outils.php : fonctions communes (à inclure après config.php)

// Les trois statuts possibles
const STATUTS = ['present' => 'Présent', 'retard' => 'Retard', 'absent' => 'Absent'];

// Vérifie qu'une date est bien au format AAAA-MM-JJ
function dateValide($d) {
    $x = DateTime::createFromFormat('Y-m-d', (string) $d);
    return $x && $x->format('Y-m-d') === $d;
}

// 2026-11-17 => 17/11/2026
function dateFr($d) {
    return date('d/m/Y', strtotime($d));
}

function estAdmin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}

// Réserve une page à l'administrateur
function exigerAdmin() {
    exigerConnexion();
    if (!estAdmin()) {
        http_response_code(403);
        $titre = 'Accès refusé';
        require __DIR__ . '/header.php';
        echo '<main><div class="erreur">Cette page est réservée à l\'administrateur.</div></main>';
        require __DIR__ . '/footer.php';
        exit;
    }
}
