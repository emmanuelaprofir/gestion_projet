<?php
require_once __DIR__ . '/../models/Utilisateur.php';

function creerUtilisateurController(PDO $db,string $nom,string $prenom,string $date_naissance){
    if (empty(trim($nom)) || empty(trim($prenom))) {
        return false;
    }
    if ($date_naissance !== null && !strtotime($date_naissance)) {
        return false;
    }
    $utilisateur = new Utilisateur();
    $utilisateur->creerUtilisateur($db, $nom, $prenom, $date_naissance);
    return true;
}
function supprimerUtilisateurController(PDO $db, int $id){
    $utilisateur = new Utilisateur();
    if ($utilisateur->afficherUtilisateurById($db, $id) === false) {
        return false;
    }
    $utilisateur->supprimerUtilisateur($db, $id);
    return true;
}
function modifierUtilisateurController(
    PDO $db,
    int $id,
    string $nom,
    string $prenom,
    ?string $date_naissance
){
    $utilisateur = new Utilisateur();
    if ($utilisateur->afficherUtilisateurById($db, $id) === false) {
        return false;
    }
    if (empty(trim($nom)) || empty(trim($prenom))) {
        return false;
    }
    if ($date_naissance !== null && !strtotime($date_naissance)) {
        return false;
    }
    $utilisateur->modifierUtilisateur($db, $id, 'nom', $nom);
    $utilisateur->modifierUtilisateur($db, $id, 'prenom', $prenom);
    $utilisateur->modifierUtilisateur($db, $id, 'date_naissance', $date_naissance);
    return true;
}
function afficherTousUtilisateurController(PDO $db){
    $utilisateur = new Utilisateur();
    return $utilisateur->afficherTousUtilisateur($db);
}
function afficherUtilisateurByIdController(PDO $db, int $id){
    $utilisateur = new Utilisateur();
    return $utilisateur->afficherUtilisateurById($db, $id);
}
?>