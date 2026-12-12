<?php
require_once __DIR__ . '/../models/Utilisateur.php';
function creerUtilisateurController(PDO $db, string $nom, string $prenom, ?string $date_naissance){
    if (empty(trim($nom)) || empty(trim($prenom))) {
        return false;
    }
    if ($date_naissance !== null && !strtotime($date_naissance)) {
        return false;
    }
    creerUtilisateur($db, $nom, $prenom, $date_naissance);
    return true;
}
function supprimerUtilisateurController(PDO $db, int $id){
    if ($id <= 0 || afficherUtilisateurById($db, $id) === false) {
        return false;
    }
    supprimerUtilisateur($db, $id);
    return true;
}
function modifierUtilisateurController(PDO $db, int $id, string $nom, string $prenom, ?string $date_naissance){
    if ($id <= 0 || afficherUtilisateurById($db, $id) === false) {
        return false;
    }
    if (empty(trim($nom)) || empty(trim($prenom))) {
        return false;
    }
    if ($date_naissance !== null && !strtotime($date_naissance)) {
        return false;
    }
    modifierUtilisateur($db, $id, 'nom', $nom);
    modifierUtilisateur($db, $id, 'prenom', $prenom);
    modifierUtilisateur($db, $id, 'date_naissance', $date_naissance);
    return true;
}
function afficherTousUtilisateurController(PDO $db){
    afficherTousUtilisateur($db);
}
function afficherUtilisateurByIdController(PDO $db, int $id){
    afficherUtilisateurById($db, $id);
}
?>