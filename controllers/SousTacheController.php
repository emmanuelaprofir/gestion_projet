<?php
require_once __DIR__ . '/../models/SousTache.php';
require_once __DIR__ . '/../models/Projet.php';
function creerSousTacheController(PDO $db, string $nom, string $description){
    if (empty(trim($nom)) || empty(trim($description))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    creerSousTache($db, $nom, $description);
    return ['success' => true, 'message' => 'sous-tache créée'];
}
function supprimerSousTacheController(PDO $db, int $id){
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherSousTacheById($db, $id) === false) {
        return ['success' => false, 'message' => 'la sous-tache n’existe pas'];
    }
    supprimerSousTache($db, $id);
    return ['success' => true, 'message' => 'sous-tache supprimée'];
}
function modifierSousTacheController(PDO $db, int $id, string $nom, string $description){
    if ($id <= 0 || afficherSousTacheById($db, $id) === false) {
        return ['success' => false, 'message' => 'la sous-tache n’existe pas'];
    }
    if (empty(trim($nom)) || empty(trim($description))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    modifierSousTache($db, $id, 'nom', $nom);
    modifierSousTache($db, $id, 'description', $description);
    return ['success' => true, 'message' => 'sous-tache modifiée'];
}
function afficherToutesSousTacheController(PDO $db){
    afficherToutesSousTache($db);
}
function afficherSousTacheByIdController(PDO $db, int $id){
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $sousTache = afficherSousTacheById($db, $id);
    if ($sousTache === false) {
        return ['success' => false, 'message' => 'la sous-tache n’existe pas'];
    }
    return $sousTache;
}
function afficherSousTacheByProjetIdController(PDO $db, int $id_projet){
    if ($id_projet <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    afficherSousTacheByProjetId($db, $id_projet);
}
function afficherSousTacheByTacheIdController(PDO $db, int $id_tache){
    if ($id_tache <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    afficherSousTacheByTacheId($db, $id_tache);
}
?>