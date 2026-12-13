<?php

    function creerTache(PDO $db, string $nom, string $description, string $status, string $date_limite){
         $sql = "INSERT INTO tache (nom, description, status, date_limite) VALUES (:nom, :description, :status, :date_limite)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':status'=> $status,
            ':date_limite'=>$date_limite
        ]);
    }
    function supprimerTache(PDO $db, int $id){
        $sql = "DELETE FROM tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function supprimerTacheParProjetId(PDO $db, int $id_projet){
        $sql = "DELETE tache FROM tache JOIN tache_lien_projet ON tache.id = tache_lien_projet.id_tache WHERE tache_lien_projet.id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_projet' => $id_projet]);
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
    function afficherTacheById(PDO $db, int $id){
        $sql = "SELECT * FROM tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    function afficherTacheByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT * FROM tache JOIN tache_lien_projet ON tache.id = tache_lien_projet.id_tache WHERE tache_lien_projet.id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    function afficherToutesTache(PDO $db){
        $sql = "SELECT * FROM tache";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

?>
