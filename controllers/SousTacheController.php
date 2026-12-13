<?php
require_once __DIR__ . '/../models/SousTache.php';
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
function creerSousTacheController(PDO $db, int $id_utilisateur, string $nom, string $description): array {
    if (empty(trim($nom)) || empty(trim($description))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerSousTache($db, $nom, $description);
        $id_sous_tache = (int)$db->lastInsertId();
        creerLog($db, $id_utilisateur, 'ajout', 'sous_tache', $id_sous_tache, "$nomUtilisateur a créé la sous-tâche \"$nom\".");
        $db->commit();
        return ['success' => true, 'message' => 'sous-tâche créée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la création de la sous-tâche'];
    }
}
function supprimerSousTacheController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $sousTache = afficherSousTacheById($db, $id);
    if ($sousTache === false) {
        return ['success' => false, 'message' => 'la sous-tâche n’existe pas'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        $stmt = $db->prepare("SELECT id FROM sous_tache_lien_tache WHERE id_sous_tache = :id");
        $stmt->execute([':id' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $lien) {
            creerLog($db, $id_utilisateur, 'suppression', 'sous_tache_lien_tache', (int)$lien['id'], "$nomUtilisateur a supprimé une association liée à la sous-tâche \"{$sousTache['nom']}\".");
        }
        creerLog($db, $id_utilisateur, 'suppression', 'sous_tache', $id, "$nomUtilisateur a supprimé la sous-tâche \"{$sousTache['nom']}\".");
        $stmt = $db->prepare("DELETE FROM sous_tache_lien_tache WHERE id_sous_tache = :id");
        $stmt->execute([':id' => $id]);
        supprimerSousTache($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'sous-tâche supprimée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la suppression de la sous-tâche'];
    }
}
function modifierSousTacheController(PDO $db, int $id, int $id_utilisateur, string $nom, string $description): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $sousTache = afficherSousTacheById($db, $id);
    if ($sousTache === false) {
        return ['success' => false, 'message' => 'la sous-tâche n’existe pas'];
    }
    if (empty(trim($nom)) || empty(trim($description))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        modifierSousTache($db, $id, 'nom', $nom);
        modifierSousTache($db, $id, 'description', $description);
        creerLog($db, $id_utilisateur, 'modification', 'sous_tache', $id, "$nomUtilisateur a modifié la sous-tâche \"{$sousTache['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'sous-tâche modifiée'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la modification de la sous-tâche'];
    }
}
function afficherToutesSousTacheController(PDO $db) {
    return afficherToutesSousTache($db);
}
function afficherSousTacheByIdController(PDO $db, int $id) {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $sousTache = afficherSousTacheById($db, $id);
    if ($sousTache === false) {
        return ['success' => false, 'message' => 'la sous-tâche n’existe pas'];
    }
    return $sousTache;
}
function afficherSousTacheByProjetIdController(PDO $db, int $id_projet) {
    if ($id_projet <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    return afficherSousTacheByProjetId($db, $id_projet);
}
function afficherSousTacheByTacheIdController(PDO $db, int $id_tache) {
    if ($id_tache <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    return afficherSousTacheByTacheId($db, $id_tache);
}
?>
