<?php
    function creerTacheLienProjet(PDO $db, int $id_tache, int $id_projet){
        $sql = "INSERT INTO tache_lien_projet (id_tache, id_projet) VALUES (:id_tache, :id_projet)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_tache' => $id_tache,
            ':id_projet' => $id_projet
        ]);
    }
    function supprimerTacheLienProjet(PDO $db, int $id){
        $sql = "DELETE FROM tache_lien_projet WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function checkSiTacheLienProjetExiste(PDO $db, int $id_tache, int $id_projet){
        $sql = "SELECT * FROM tache_lien_projet WHERE id_tache = :id_tache AND id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_tache' => $id_tache,
            ':id_sous_tache' => $id_sous_tache
        ]);
        return $stmt->fetch() !== false;
    }


?>
