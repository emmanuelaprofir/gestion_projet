<?php
    function creerParticipantProjet(PDO $db, int $id_utilisateur, int $id_projet, string $role){
        $sql = "INSERT INTO participant_projet (id_utilisateur, id_projet, role) VALUES (:id_utilisateur, :id_projet, :role)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_utilisateur' => $id_utilisateur,
            ':id_projet' => $id_projet,
            ':role' => $role
        ]);
    }
    function supprimerParticipantProjet(PDO $db, int $id_utilisateur, int $id_projet){
        $sql = "DELETE FROM participant_projet WHERE id_utilisateur = :id_utilisateur AND id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_utilisateur' => $id_utilisateur,
            ':id_projet' => $id_projet
        ]);
    }
    function supprimerParticipantParProjetId(PDO $db, int $id_projet){
        $sql = "DELETE FROM participant_projet WHERE id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id_projet' => $id_projet]);
    }
    function checkSiParticipantProjetExiste(PDO $db, int $id_utilisateur, int $id_projet){
        $sql = "SELECT * FROM participant_projet WHERE id_utilisateur = :id_utilisateur AND id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_utilisateur' => $id_utilisateur,
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetch() !== false;
    }
    function afficherParticipantByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT * FROM utilisateur JOIN participant_projet ON utilisateur.id = participant_projet.id_utilisateur WHERE participant_projet.id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function modifierRoleParticipant(PDO $db, int $id_projet, int $id_utilisateur, string $role){
    $sql = "UPDATE participant_projet SET role = :role WHERE id_projet = :id_projet AND id_utilisateur = :id_utilisateur";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet,
            ':id_utilisateur' => $id_utilisateur,
            ':role' => $role
        ]);
    }
?>
