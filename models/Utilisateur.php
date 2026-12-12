<?php
class Utilisateur{
    function creerUtilisateur(PDO $db, string $nom, string $prenom, ?string $date_naissance){
        $sql = "INSERT INTO utilisateur (nom, prenom, date_naissance)
                VALUES (:nom, :prenom, :date_naissance)";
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
    function modifierUtilisateur(PDO $db, int $id, string $champ, ?string $valeur){
        $sql = "UPDATE utilisateur SET $champ = :valeur WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':valeur' => $valeur
        ]);
    }
    function afficherTousUtilisateur(PDO $db){
        $sql = "SELECT * FROM utilisateur";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function afficherUtilisateurById(PDO $db, int $id){
        $sql = "SELECT * FROM utilisateur WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>