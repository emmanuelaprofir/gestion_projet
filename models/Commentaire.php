<?php
    function creerCommentaire(PDO $db, int $id_projet, int $id_utilisateur, string $contenu, string $date){
        $sql = "INSERT INTO commentaire (id_projet, id_utilisateur, contenu, date) VALUES (:id_projet, :id_utilisateur, :contenu, :date)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet,
            ':id_utilisateur' => $id_utilisateur,
            ':contenu' => $contenu,
            ':date' => $date
        ]);
    }
    function supprimerCommentaire(PDO $db, int $id){
        $sql = "DELETE FROM commentaire WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function supprimerCommentaireParProjetId(PDO $db, int $id_projet){
        $sql = "DELETE FROM commentaire WHERE id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_projet' => $id_projet]);
    }
    function afficherCommentaireByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT * FROM commentaire WHERE id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
?>
