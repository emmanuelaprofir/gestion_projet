<?php
require_once __DIR__ . '/../models/Tache.php';
require_once __DIR__ . '/../models/TacheLienProjet.php';
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/../models/SousTache.php';
require_once __DIR__ . '/../models/SousTacheLienTache.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/ParticipantProjetController.php';
function rolePourTache(PDO $db, int $id_utilisateur, int $id_tache): ?string {
    $stmt = $db->prepare('SELECT id_projet FROM tache_lien_projet WHERE id_tache = :id_tache LIMIT 1');
    $stmt->execute([':id_tache' => $id_tache]);
    $id_projet = (int) $stmt->fetchColumn();
    return $id_projet > 0 ? roleParticipantProjetController($db, $id_utilisateur, $id_projet) : null;
}
function creerTacheController(PDO $db, int $id_utilisateur, int $id_projet, string $nom, string $description, string $status, string $date_limite, int $ordre): array {
    if (empty(trim($nom)) || empty(trim($date_limite))) {
        return ['success' => false, 'message' => 'Le nom et la date d’échéance sont obligatoires.'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    if (!in_array(roleParticipantProjetController($db, $id_utilisateur, $id_projet), ['chef', 'participant'], true)) {
        return ['success' => false, 'message' => 'seuls les chefs et participants peuvent ajouter des tâches'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $statutsAutorises = ['a_faire', 'en_cours', 'terminee'];
    if (!in_array($status, $statutsAutorises, true)) {
        return ['success' => false, 'message' => 'statut invalide'];
    }
    $date = DateTime::createFromFormat('Y-m-d', $date_limite);
    if (!$date || $date->format('Y-m-d') !== $date_limite) {
        return ['success' => false, 'message' => 'date invalide'];
    }
    if ($ordre < 0) {
        return ['success' => false, 'message' => 'ordre invalide'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    $projet = afficherProjet($db, $id_projet);
    try {
        $db->beginTransaction();
        creerTache($db, $nom, $description, $status, $date_limite, $ordre);
        $id_tache = (int)$db->lastInsertId();
        creerTacheLienProjet($db, $id_tache, $id_projet);
        creerLog($db, $id_utilisateur, 'ajout', 'tache', $id_tache, "$nomUtilisateur a créé la tâche \"$nom\" dans le projet \"{$projet['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'tâche créée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        error_log('Création de tâche échouée : ' . $e->getMessage());
        return ['success' => false, 'message' => 'erreur lors de la création de la tâche'];
    }
}
function supprimerTacheController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $tache = afficherTacheParId($db, $id);
    if ($tache === false) {
        return ['success' => false, 'message' => 'la tâche n’existe pas'];
    }
    if (rolePourTache($db, $id_utilisateur, $id) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut supprimer une tâche'];
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        $sousTaches = afficherSousTacheByTacheId($db, $id);
        $stmt = $db->prepare("SELECT id FROM sous_tache_lien_tache WHERE id_tache = :id");
        $stmt->execute([':id' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $lien) {
            creerLog($db, $id_utilisateur, 'suppression', 'sous_tache_lien_tache', (int)$lien['id'], "$nomUtilisateur a supprimé une association liée à la tâche \"{$tache['nom']}\".");
        }
        foreach ($sousTaches as $sousTache) {
            creerLog($db, $id_utilisateur, 'suppression', 'sous_tache', (int)$sousTache['id'], "$nomUtilisateur a supprimé la sous-tâche \"{$sousTache['nom']}\".");
        }
        $stmt = $db->prepare("SELECT id FROM tache_lien_projet WHERE id_tache = :id");
        $stmt->execute([':id' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $lien) {
            creerLog($db, $id_utilisateur, 'suppression', 'tache_lien_projet', (int)$lien['id'], "$nomUtilisateur a supprimé une association liée à la tâche \"{$tache['nom']}\".");
        }
        creerLog($db, $id_utilisateur, 'suppression', 'tache', $id, "$nomUtilisateur a supprimé la tâche \"{$tache['nom']}\".");
        supprimerSousTacheLienTacheParTacheId($db, $id);
        foreach ($sousTaches as $sousTache) {
            supprimerSousTache($db, (int)$sousTache['id']);
        }
        supprimerTacheLienProjetParTacheId($db, $id);
        supprimerTache($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'tâche supprimée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la suppression de la tâche'];
    }
}
function modifierTacheController(PDO $db, int $id, int $id_utilisateur, string $nom, string $description, string $status, string $date_limite, int $ordre): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $tache = afficherTacheParId($db, $id);
    if ($tache === false) {
        return ['success' => false, 'message' => 'la tâche n’existe pas'];
    }
    if (rolePourTache($db, $id_utilisateur, $id) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut modifier une tâche'];
    if (empty(trim($nom)) || empty(trim($description))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    $statutsAutorises = ['a_faire', 'en_cours', 'terminee'];
    if (!in_array($status, $statutsAutorises, true)) {
        return ['success' => false, 'message' => 'statut invalide'];
    }
    $date = DateTime::createFromFormat('Y-m-d', $date_limite);
    if (!$date || $date->format('Y-m-d') !== $date_limite) {
        return ['success' => false, 'message' => 'date invalide'];
    }
    if ($ordre < 0) {
        return ['success' => false, 'message' => 'ordre invalide'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        modifierTache($db, $id, 'nom', $nom);
        modifierTache($db, $id, 'description', $description);
        modifierTache($db, $id, 'status', $status);
        modifierTache($db, $id, 'date_limite', $date_limite);
        modifierTache($db, $id, 'ordre', (string)$ordre);
        creerLog($db, $id_utilisateur, 'modification', 'tache', $id, "$nomUtilisateur a modifié la tâche \"{$tache['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'tâche modifiée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la modification de la tâche'];
    }
}
function afficherToutesTacheController(PDO $db) {
    return afficherToutesTache($db);
}
function afficherTacheByProjetIdController(PDO $db, int $id_projet) {
    if ($id_projet <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    return afficherTacheByProjetId($db, $id_projet);
}
function afficherTacheByIdController(PDO $db, int $id) {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $tache = afficherTacheParId($db, $id);
    if ($tache === false) {
        return ['success' => false, 'message' => 'la tâche n’existe pas'];
    }
    return $tache;
}
function nombreTachesParIdUtilisateurController(PDO $db, int $id_utilisateur): int {
    if ($id_utilisateur <= 0) {
        return 0;
    }
    return nombreTachesParIdUtilisateur($db, $id_utilisateur);
}
function nombreTachesTermineesParIdUtilisateurController(PDO $db, int $id_utilisateur): int {
    if ($id_utilisateur <= 0) {
        return 0;
    }
    return nombreTachesTermineesParIdUtilisateur($db, $id_utilisateur);
}
function nombreEcheancesParIdUtilisateurParMoisController(PDO $db, int $id_utilisateur, int $annee, int $mois): int {
    if ($id_utilisateur <= 0 || $annee <= 0 || $mois < 1 || $mois > 12) {
        return 0;
    }
    return nombreEcheancesParIdUtilisateurParMois($db, $id_utilisateur, $annee, $mois);
}
function afficherTacheParIdUtilisateurController(PDO $db, int $id_utilisateur): array {
    if ($id_utilisateur <= 0) {
        return [];
    }
    return afficherTacheParIdUtilisateur($db, $id_utilisateur);
}
function afficherTacheParIdUtilisateurParMoisController(PDO $db, int $id_utilisateur, int $annee, int $mois): array {
    if ($id_utilisateur <= 0 || $annee <= 0 || $mois < 1 || $mois > 12) {
        return [];
    }
    return afficherTacheParIdUtilisateurParMois($db, $id_utilisateur, $annee, $mois);
}
?>
