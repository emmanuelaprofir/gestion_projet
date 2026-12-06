<?php
class Utilisateur{
    function creerUtilisateur(PDO $db, string $nom, string $prenom, string $date_naissance){
         $sql = "INSERT INTO projet (nom, prenom, date_naissance) VALUES (:nom, :prenom, :date_naissance)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':prenom' => $prenom,
            ':date_naissance' => $date_naissance
        ]);
    }

    function supprimerUtilisateur(PDO $db, int $id){
        $sql = "DELETE FROM utilisateur WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
}

?>
