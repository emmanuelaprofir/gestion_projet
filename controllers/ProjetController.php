<?php
require_once __DIR__ . '/../models/Projet.php';

function creerProjetController(PDO $db,string $nom,string $description,string $dateDebut,string $dateFin): array {
    if (empty(trim($nom)) || empty(trim($description)) || empty(trim($dateDebut)) || empty(trim($dateFin))) {
        return ['success' => false,'message' => 'tous les champs sont obligatoires'];
    }
    $debut = DateTime::createFromFormat('Y-m-d', $dateDebut);
    $fin = DateTime::createFromFormat('Y-m-d', $dateFin);
    if (!$debut || $debut->format('Y-m-d') !== $dateDebut ||!$fin || $fin->format('Y-m-d') !== $dateFin) {
        return ['success' => false,'message' => 'date invalide'];
    }
    if ($fin < $debut) {
        return ['success' => false,'message' => 'la date de fin doit être postérieure à la date de début'];
    }
    if (checkSiProjetExisteDeja($db, $nom, $description, $dateDebut, $dateFin)) {
        return ['success' => false,'message' => 'ce projet existe déjà'];
    }
    creerProjet($db, $nom, $description, $dateDebut, $dateFin);
    return ['success' => true,'message' => 'projet créé avec succès'];
}
function supprimerProjetController(PDO $db, int $id): array {
    if ($id <= 0) {
        return ['success' => false,'message' => 'id invalide'];
    }
    if (afficherProjetParId($db, $id) === false) {
        return ['success' => false,'message' => 'le projet n’existe pas'];
    }
    supprimerProjet($db, $id);
    return ['success' => true,'message' => 'projet supprimé'];
}
function modifierProjetController(PDO $db, int $id, string $nom, string $description, string $dateDebut, string $dateFin){
    if (afficherProjet($db, $id) === false) {
        return false;
    }
    if (empty(trim($nom)) || empty(trim($description))) {
        return false;
    }
    if (!strtotime($dateDebut) || !strtotime($dateFin)) {
        return false;
    }
    if (strtotime($dateFin) < strtotime($dateDebut)) {
        return false;
    }
    modifierProjet($db, $id, 'nom', $nom);
    modifierProjet($db, $id, 'description', $description);
    modifierProjet($db, $id, 'date_debut', $dateDebut);
    modifierProjet($db, $id, 'date_fin', $dateFin);
    return true;
}
function afficherTousProjetController(PDO $db){
    afficherTousProjet($db);
}
function afficherProjetController(PDO $db, int $id){
    afficherProjet($id);
}
?>