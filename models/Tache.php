<?php
class Tache{
    function creerTache(PDO $db, string $nom, string $description){
         $sql = "INSERT INTO tache (nom, description) VALUES (:nom, :description)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description
        ]);
    }
    function supprimerTache(PDO $db, int $id){
        $sql = "DELETE FROM tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function modifierTache(PDO $db, int $id, string $champ, string $valeur){
        $sql = "UPDATE tache SET $champ = :valeur WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':champ' => $champ,
            ':valeur' => $valeur
        ]);
    }
    function afficherTache(PDO $db, int $id){
        $sql = "SELECT * FROM tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>
