<?php
require_once __DIR__ . '/../models/Ressource.php';
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/ParticipantProjetController.php';
function creerRessourceController(PDO $db, int $id_projet, int $id_utilisateur, string $titre, string $description, string $chemin): array {
    if ($id_projet <= 0 || $id_utilisateur <= 0 || empty(trim($titre)) || empty(trim($description)) || empty(trim($chemin))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    $projet = afficherProjet($db, $id_projet);
    if ($projet === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur, $id_projet) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut ajouter une ressource'];
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    if (checkSiRessourceExiste($db, $id_projet, $id_utilisateur, $titre, $description, $chemin)) {
        return ['success' => false, 'message' => 'cette ressource existe déjà'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerRessource($db, $id_projet, $id_utilisateur, $titre, $description, $chemin);
        $id_ressource = (int)$db->lastInsertId();
        creerLog($db, $id_utilisateur, 'ajout', 'ressource', $id_ressource, "$nomUtilisateur a ajouté la ressource \"$titre\" au projet \"{$projet['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'ressource créée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la création de la ressource'];
    }
}
function supprimerRessourceController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $stmt = $db->prepare("SELECT * FROM ressource WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $ressource = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ressource === false) {
        return ['success' => false, 'message' => 'la ressource n’existe pas'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur, (int) $ressource['id_projet']) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut supprimer une ressource'];
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $projet = afficherProjet($db, (int)$ressource['id_projet']);
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerLog($db, $id_utilisateur, 'suppression', 'ressource', $id, "$nomUtilisateur a supprimé la ressource \"{$ressource['titre']}\" du projet \"{$projet['nom']}\".");
        supprimerRessource($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'ressource supprimée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la suppression de la ressource'];
    }
}
function afficherRessourceByProjetIdController(PDO $db, int $id_projet) {
    if ($id_projet <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    return afficherRessourceByProjetId($db, $id_projet);
}
function afficherRessourceByUtilisateurIdController(PDO $db, int $id_utilisateur) {
    if ($id_utilisateur <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherUtilisateurById($db, $id_utilisateur) === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    return afficherRessourceByUtilisateurId($db, $id_utilisateur);
}
?>
