<?php

    function creerTache(PDO $db, string $nom, string $description, string $status, string $date_limite, int $ordre = 0): void {
         $sql = "INSERT INTO tache (nom, description, status, date_limite, ordre) VALUES (:nom, :description, :status, :date_limite, :ordre)";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':nom' => $nom,
            ':description' => $description,
            ':status'=> $status,
            ':date_limite'=>$date_limite,
            ':ordre'=>$ordre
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
    function afficherTacheParId(PDO $db, int $id){
        return afficherTacheById($db, $id);
    }
    function afficherTacheByProjetId(PDO $db, int $id_projet){
        $sql = "SELECT * FROM tache JOIN tache_lien_projet ON tache.id = tache_lien_projet.id_tache WHERE tache_lien_projet.id_projet = :id_projet";
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_projet' => $id_projet
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    function afficherToutesTache(PDO $db){
        $sql = "SELECT * FROM tache";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
function nombreTachesParIdUtilisateur(PDO $db, int $id_utilisateur): int {
    $sql = "SELECT COUNT(DISTINCT t.id) FROM tache t INNER JOIN tache_lien_projet tlp ON t.id = tlp.id_tache INNER JOIN participant_projet pp ON tlp.id_projet = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id_utilisateur' => $id_utilisateur]);
    return (int) $stmt->fetchColumn();
}
function nombreTachesTermineesParIdUtilisateur(PDO $db, int $id_utilisateur): int {
    $sql = "SELECT COUNT(DISTINCT t.id) FROM tache t INNER JOIN tache_lien_projet tlp ON t.id = tlp.id_tache INNER JOIN participant_projet pp ON tlp.id_projet = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur AND t.status = 'terminee'";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id_utilisateur' => $id_utilisateur]);
    return (int) $stmt->fetchColumn();
}
function nombreEcheancesParIdUtilisateurParMois(PDO $db, int $id_utilisateur, int $annee, int $mois): int {
    $dateDebut = sprintf('%04d-%02d-01', $annee, $mois);
    $dateFin = date('Y-m-t', strtotime($dateDebut));
    $sql = "SELECT COUNT(DISTINCT t.id) FROM tache t INNER JOIN tache_lien_projet tlp ON t.id = tlp.id_tache INNER JOIN participant_projet pp ON tlp.id_projet = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur AND t.date_limite BETWEEN :date_debut AND :date_fin";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id_utilisateur' => $id_utilisateur,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin
    ]);
    return (int) $stmt->fetchColumn();
}
function afficherTacheParIdUtilisateur(PDO $db, int $id_utilisateur): array {
    $sql = "SELECT DISTINCT t.* FROM tache t INNER JOIN tache_lien_projet tlp ON t.id = tlp.id_tache INNER JOIN participant_projet pp ON tlp.id_projet = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id_utilisateur' => $id_utilisateur]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function afficherTacheParIdUtilisateurParMois(PDO $db, int $id_utilisateur, int $annee, int $mois): array {
    $dateDebut = sprintf('%04d-%02d-01', $annee, $mois);
    $dateFin = date('Y-m-t', strtotime($dateDebut));
    $sql = "SELECT DISTINCT t.* FROM tache t INNER JOIN tache_lien_projet tlp ON t.id = tlp.id_tache INNER JOIN participant_projet pp ON tlp.id_projet = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur AND t.date_limite BETWEEN :date_debut AND :date_fin";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id_utilisateur' => $id_utilisateur,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
