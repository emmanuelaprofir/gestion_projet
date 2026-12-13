<?php
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
function creerUtilisateurController(PDO $db, string $nom, string $prenom, ?string $date_naissance): array {
    if (empty(trim($nom)) || empty(trim($prenom))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    if ($date_naissance !== null) {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$date || $date->format('Y-m-d') !== $date_naissance) {
            return ['success' => false, 'message' => 'date de naissance invalide'];
        }
    }
    try {
        creerUtilisateur($db, $nom, $prenom, $date_naissance);
        return ['success' => true, 'message' => 'utilisateur créé'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'erreur lors de la création de l’utilisateur'];
    }
}
    if (afficherUtilisateurById($db, $id_utilisateur) === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerUtilisateur($db, $nom, $prenom, $date_naissance);
        $id_nouvel_utilisateur = (int)$db->lastInsertId();
        creerLog($db, $id_utilisateur, 'ajout', 'utilisateur', $id_nouvel_utilisateur, "$nomUtilisateur a créé l'utilisateur \"$prenom $nom\".");
        $db->commit();
        return ['success' => true, 'message' => 'utilisateur créé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la création de l’utilisateur'];
    }
function supprimerUtilisateurController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $utilisateurASupprimer = afficherUtilisateurById($db, $id);
    if ($utilisateurASupprimer === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerLog($db, $id_utilisateur, 'suppression', 'utilisateur', $id, "$nomUtilisateur a supprimé l'utilisateur \"{$utilisateurASupprimer['prenom']} {$utilisateurASupprimer['nom']}\".");
        supprimerUtilisateur($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'utilisateur supprimé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la suppression de l’utilisateur'];
    }
}
function modifierUtilisateurController(PDO $db, int $id, int $id_utilisateur, string $nom, string $prenom, ?string $date_naissance): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $utilisateurAModifier = afficherUtilisateurById($db, $id);
    if ($utilisateurAModifier === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    if (empty(trim($nom)) || empty(trim($prenom))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    if ($date_naissance !== null) {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$date || $date->format('Y-m-d') !== $date_naissance) {
            return ['success' => false, 'message' => 'date de naissance invalide'];
        }
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        modifierUtilisateur($db, $id, 'nom', $nom);
        modifierUtilisateur($db, $id, 'prenom', $prenom);
        modifierUtilisateur($db, $id, 'date_naissance', $date_naissance);
        creerLog($db, $id_utilisateur, 'modification', 'utilisateur', $id, "$nomUtilisateur a modifié l'utilisateur \"{$utilisateurAModifier['prenom']} {$utilisateurAModifier['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'utilisateur modifié'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la modification de l’utilisateur'];
    }
}
function afficherTousUtilisateurController(PDO $db) {
    return afficherTousUtilisateur($db);
}
function afficherUtilisateurByIdController(PDO $db, int $id) {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $utilisateur = afficherUtilisateurById($db, $id);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    return $utilisateur;
}
?>