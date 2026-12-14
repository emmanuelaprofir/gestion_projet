<?php
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/ParticipantProjetController.php';

function chargerHistoriqueController(PDO $db, int $id_utilisateur): array {
    $resultat = ['projets' => [], 'actions_personnelles' => []];
    if ($id_utilisateur <= 0) return $resultat;

    $projets = afficherProjetParIdUtilisateur($db, $id_utilisateur);
    $logsDejaAffiches = [];
    foreach ($projets as $projet) {
        $role = roleParticipantProjetController($db, $id_utilisateur, (int) $projet['id']);
        if (!in_array($role, ['chef', 'participant'], true)) continue;

        $logs = afficherLogByProjetId($db, (int) $projet['id']);
        foreach ($logs as $log) $logsDejaAffiches[(int) $log['id']] = true;
        $resultat['projets'][] = ['projet' => $projet, 'role' => $role, 'logs' => $logs];
    }

    foreach (afficherLogByUtilisateurId($db, $id_utilisateur) as $log) {
        if (isset($logsDejaAffiches[(int) $log['id']])) continue;
        $id_projet = trouverProjetAssocieAuLog($db, (string) $log['nom_table'], (int) $log['id_table']);
        $projet = $id_projet ? afficherProjet($db, $id_projet) : false;
        $resultat['actions_personnelles'][] = [
            'log' => $log,
            'projet_nom' => $projet !== false ? $projet['nom'] : null
        ];
    }

    foreach ($resultat['projets'] as &$groupe) {
        usort($groupe['logs'], static fn($a, $b) => strcmp($b['date'], $a['date']));
    }
    unset($groupe);
    usort($resultat['projets'], static fn($a, $b) => strcmp($a['projet']['nom'], $b['projet']['nom']));
    usort($resultat['actions_personnelles'], static fn($a, $b) => strcmp($b['log']['date'], $a['log']['date']));
    return $resultat;
}
