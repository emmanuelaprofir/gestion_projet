<?php
    function creerSousTacheLienTache(PDO $db, int $id_tache, int $id_sous_tache){
        $sql = "INSERT INTO sous_tache_lien_tache (id_tache, id_sous_tache) VALUES (:id_tache, :id_sous_tache)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_tache' => $id_tache,
            ':id_sous_tache' => $id_sous_tache
        ]);
    }
    function supprimerSousTacheLienTache(PDO $db, int $id){
        $sql = "DELETE FROM sous_tache_lien_tache WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function supprimerSousTacheLienTacheByTacheId(PDO $db, int $id_tache){
        $sql = "DELETE FROM sous_tache_lien_tache WHERE id_tache = :id_tache";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_tache' => $id_tache]);
    }
    function supprimerSousTacheLienTacheParTacheId(PDO $db, int $id_tache){
        supprimerSousTacheLienTacheByTacheId($db, $id_tache);
    }
    function checkSiSousTacheLienTacheExiste(PDO $db, int $id_tache, int $id_sous_tache){
        $sql = "SELECT * FROM sous_tache_lien_tache WHERE id_tache = :id_tache AND id_sous_tache = :id_sous_tache";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_tache' => $id_tache,
            ':id_sous_tache' => $id_sous_tache
        ]);
        return $stmt->fetch() !== false;
    }


?>
