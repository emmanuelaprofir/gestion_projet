<?php
require_once __DIR__ . '/../models/Projet.php';

function creerProjetController(
    PDO $db,
    string $nom,
    string $description,
    string $dateDebut,
    string $dateFin

){  
    
    if (checkSiProjetExisteDeja($db, $nom, $description, $dateDebut, $dateFin) == false){

    }

}
function supprimerProjetController(
    PDO $db,
    int $id
){

}
function afficherProjetController(PDO $db, int $id){

}
?>