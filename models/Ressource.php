<?php
    function creerRessource(PDO $db, int $id_projet, int $id_utilisateur, string $titre, string $description, string $chemin){
        $sql = "INSERT INTO ressource (id_projet, id_utilisateur, titre, description, chemin) VALUES (:id_projet, :id_utilisateur, :titre, :description, :chemin)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet,
            ':id_utilisateur' => $id_utilisateur,
            ':titre' => $titre,
            ':description' => $description,
            ':chemin' => $chemin
        ]);
    }
    function supprimerRessource(PDO $db, int $id){
        $sql = "DELETE FROM ressource WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id
        ]);
    }
    function supprimerRessourceParProjetId(PDO $db, int $id_projet){
        $sql = "DELETE FROM ressource WHERE id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_projet' => $id_projet]);
    }
    function checkSiRessourceExiste(PDO $db, int $id_projet, int $id_utilisateur, string $titre, string $description, string $chemin){
        $sql = "SELECT * FROM ressource WHERE id_utilisateur = :id_utilisateur AND id_projet = :id_projet AND titre = :titre AND description = :description AND chemin = :chemin";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet,
            ':id_utilisateur' => $id_utilisateur,
            ':titre' => $titre,
            ':description' => $description,
            ':chemin' => $chemin
        ]);
        return $stmt->fetch() !== false;
    }
    function afficherRessourceByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT * FROM ressource WHERE id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function afficherRessourceByUtilisateurId(PDO $db, int $id_utilisateur){
        $sql = "SELECT * FROM ressource WHERE id_utilisateur = :id_utilisateur";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_utilisateur' => $id_utilisateur
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


?>
