<?php
class Utilisateur{
    function creerUtilisateur(PDO $db, string $nom, string $prenom){
         $sql = "INSERT INTO projet (nom, description, date_debut, date_fin) VALUES (:nom, :description, :date_debut, :date_fin)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':date_debut' => $dateDebut,
            ':date_fin' => $dateFin
        ]);
    }

    function supprimerUtilisateur(PDO $db, int $id){

    }

}

?>
