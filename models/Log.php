<?php
    function creerLog(PDO $db, int $id_utilisateur, string $action, string $nom_table, int $id_table, string $description){
        $sql = "INSERT INTO log (id_utilisateur, action, nom_table, id_table, description) VALUES (:id_utilisateur, :action, :nom_table, :id_table, :description)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_utilisateur' => $id_utilisateur,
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

    function trouverProjetAssocieAuLog(PDO $db, string $nom_table, int $id_table): ?int {
        $requeteParTable = [
            'projet' => 'SELECT id FROM projet WHERE id = :id',
            'tache' => 'SELECT id_projet FROM tache_lien_projet WHERE id_tache = :id LIMIT 1',
            'tache_lien_projet' => 'SELECT id_projet FROM tache_lien_projet WHERE id = :id',
            'sous_tache' => 'SELECT tlp.id_projet FROM sous_tache_lien_tache slt JOIN tache_lien_projet tlp ON tlp.id_tache = slt.id_tache WHERE slt.id_sous_tache = :id LIMIT 1',
            'sous_tache_lien_tache' => 'SELECT tlp.id_projet FROM sous_tache_lien_tache slt JOIN tache_lien_projet tlp ON tlp.id_tache = slt.id_tache WHERE slt.id = :id LIMIT 1',
            'ressource' => 'SELECT id_projet FROM ressource WHERE id = :id',
            'commentaire' => 'SELECT id_projet FROM commentaire WHERE id = :id',
            'participant_projet' => 'SELECT id FROM projet WHERE id = :id'
        ];
        if (!isset($requeteParTable[$nom_table]) || $id_table <= 0) return null;
        $stmt = $db->prepare($requeteParTable[$nom_table]);
        $stmt->execute([':id' => $id_table]);
        $id_projet = $stmt->fetchColumn();
        return $id_projet === false ? null : (int) $id_projet;
    }
?>
