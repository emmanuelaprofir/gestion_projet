<?php
class Projet{
    function creerProjet(PDO $db, string $nom, string $description, string $dateDebut, string $dateFin){
        $sql = "INSERT INTO projet (nom, description, date_debut, date_fin) VALUES (:nom, :description, :date_debut, :date_fin)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin
        ]);
    }
    function supprimerProjet(PDO $db, int $id){
        $sql = "DELETE FROM projet WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function modifierProjet(PDO $db, int $id, string $champ, string $valeur){
        $sql = "UPDATE projet SET $champ = :valeur WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':champ' => $champ,
            ':valeur' => $valeur
        ]);
    }
    function afficherTousProjet(PDO $db){
        $sql = "SELECT * FROM projet";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    function afficherProjetParId(PDO $db, int $id){
        $sql = "SELECT * FROM projet WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    function checkSiProjetExisteDeja(PDO $db, string $nom, string $description, string $dateDebut, string $dateFin){
        $sql = "SELECT * FROM projet WHERE nom = :nom AND description = :description AND date_debut = :dateDebut AND date_fin = :dateFin";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin
        ]);
        return $stmt->fetch() !== false;
    }
}

?> 
