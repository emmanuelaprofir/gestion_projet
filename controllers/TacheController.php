<?php
require_once __DIR__ . '/../models/Tache.php';
require_once __DIR__ . '/../models/Projet.php';


function creerTacheController(PDO $db,string $nom,string $description, string $status, string $date_limite){
    if (empty(trim($nom)) || empty(trim($description)) || empty(trim($date_limite))) {
        return ['success' => false,'message' => 'tous les champs sont obligatoires'];
    }
    $debut = DateTime::createFromFormat('Y-m-d', $date_limite);
    creerTache($db, $nom, $description, $status, $date_limite);
    return ['success' => true,'message' => 'tache créée'];
}
function supprimerTacheController(PDO $db,int $id){
    if ($id <= 0) {
        return ['success' => false,'message' => 'id invalide'];
    }
    if (afficherTacheParId($db, $id) === false) {
        return ['success' => false,'message' => 'la tache n’existe pas'];
    }
    supprimerProjet($db, $id);
    return ['success' => true,'message' => 'tache supprimée'];
}

function modifierTacheController(PDO $db, int $id, string $nom, string $description, string $status, string $date_limite, int $ordre){
    if (afficherTache($db, $id) === false) {
        return false;
    }
    if (empty(trim($nom)) || empty(trim($description))) {
        return false;
    }
    $statutsAutorises = ['a_faire', 'en_cours', 'terminee'];
    if (!in_array($status, $statutsAutorises)) {
        return false;
    }
    if (!strtotime($date_limite)) {
        return false;
    }
    if ($ordre < 0) {
        return false;
    }
    modifierTache($db, $id, 'nom', $nom);
    modifierTache($db, $id, 'description', $description);
    modifierTache($db, $id, 'status', $status);
    modifierTache($db, $id, 'date_limite', $date_limite);
    modifierTache($db, $id, 'ordre', (string) $ordre);
    return true;
}

function afficherToutesTacheController(PDO $db){
    afficherToutesTache($db);
}

function afficherTacheByProjetIdController(PDO $db, int $id_projet){
    if ($id_projet <= 0) {
        return ['success' => false,'message' => 'id invalide'];
    }
    if (checkSiProjetExisteDeja($db, $id_projet)==false){
        return ['success' => false,'message' => 'le projet n existe pas'];
    }
    afficherToutesTache($db, $id_projet);
}


?>