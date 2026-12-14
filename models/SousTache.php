<?php

    function creerSousTache(PDO $db, string $nom, string $description){
         $sql = "INSERT INTO sous_tache (nom, description) VALUES (:nom, :description)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description
        ]);
    }
    function supprimerSousTache(PDO $db, int $id){
        $sql = "DELETE FROM sous_tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function supprimerSousTacheParTacheId(PDO $db, int $id_tache){
        $sql = "DELETE sous_tache FROM sous_tache JOIN sous_tache_lien_tache ON sous_tache.id = sous_tache_lien_tache.id_sous_tache WHERE sous_tache_lien_tache.id_tache = :id_tache";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_tache' => $id_tache]);
    }
    function modifierSousTache(PDO $db, int $id, string $champ, string $valeur){
        $sql = "UPDATE sous_tache SET $champ = :valeur WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':valeur' => $valeur
        ]);
    }
    function afficherSousTacheById(PDO $db, int $id){
        $sql = "SELECT * FROM sous_tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    function afficherSousTacheByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT * FROM sous_tache JOIN sous_tache_lien_tache ON sous_tache.id = sous_tache_lien_tache.id_sous_tache JOIN tache ON tache.id = sous_tache_lien_tache.id_tache JOIN tache_lien_projet ON tache.id = tache_lien_projet.id_tache WHERE tache_lien_projet.id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function afficherSousTacheByTacheId(PDO $db, int $id_tache){
        $sql = "SELECT * FROM sous_tache JOIN sous_tache_lien_tache ON sous_tache.id = sous_tache_lien_tache.id_sous_tache WHERE sous_tache_lien_tache.id_tache = :id_tache";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_tache' => $id_tache
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function afficherToutesSousTache(PDO $db){
        $sql = "SELECT * FROM sous_tache";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function checkSiSousTacheExiste(PDO $db, string $nom, string $description){
        $sql = "SELECT * FROM sous_tache WHERE nom = :nom AND description = :description";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description
        ]);
        return $stmt->fetch() !== false;
    }

?>
