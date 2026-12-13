<?php
    function creerLog(PDO $db, int $id_utilisateur, string $date, string $action, string $nom_table, int $id_table, string $description){
        $sql = "INSERT INTO log (id_utilisateur, date, action, nom_table, id_table, description) VALUES (:id_utilisateur, :date, :action, :nom_table, :id_table, :description)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_utilisateur' => $id_utilisateur,
            ':date' => $date,
            ':action' => $action,
            ':nom_table' => $nom_table,
            ':id_table' => $id_table,
            ':description' => $description
        ]);
    }
    function afficherLogByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT log.* FROM log WHERE (nom_table = 'projet' AND id_table = :id_projet) OR (nom_table = 'tache' AND EXISTS (SELECT 1 FROM tache_lien_projet WHERE tache_lien_projet.id_tache = log.id_table AND tache_lien_projet.id_projet = :id_projet))
            OR (nom_table = 'sous_tache' AND EXISTS (SELECT 1 FROM sous_tache_lien_tache JOIN tache_lien_projet ON sous_tache_lien_tache.id_tache = tache_lien_projet.id_tache WHERE sous_tache_lien_tache.id_sous_tache = log.id_table AND tache_lien_projet.id_projet = :id_projet))
            OR (nom_table = 'ressource' AND EXISTS (SELECT 1 FROM ressource WHERE ressource.id = log.id_table AND ressource.id_projet = :id_projet))
            OR (nom_table = 'commentaire' AND EXISTS (SELECT 1 FROM commentaire WHERE commentaire.id = log.id_table AND commentaire.id_projet = :id_projet))
            OR (nom_table = 'participant_projet' AND id_table = :id_projet)
            OR (nom_table = 'tache_lien_projet' AND EXISTS (SELECT 1 FROM tache_lien_projet WHERE tache_lien_projet.id = log.id_table AND tache_lien_projet.id_projet = :id_projet))
            OR (nom_table = 'sous_tache_lien_tache' AND EXISTS (SELECT 1 FROM sous_tache_lien_tache JOIN tache_lien_projet ON sous_tache_lien_tache.id_tache = tache_lien_projet.id_tache WHERE sous_tache_lien_tache.id = log.id_table AND tache_lien_projet.id_projet = :id_projet))
            ORDER BY log.date DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_projet' => $id_projet]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function afficherLogByUtilisateurId(PDO $db, int $id_utilisateur){
        $sql = "SELECT log.* FROM log WHERE log.id_utilisateur = :id_utilisateur ORDER BY log.date DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_utilisateur' => $id_utilisateur]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
?>
