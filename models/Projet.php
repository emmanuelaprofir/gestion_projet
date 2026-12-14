<?php
function creerProjet(PDO $db, string $nom, string $description, string $dateDebut, string $dateFin): void {
    $sql = "INSERT INTO projet (nom, description, date_debut, date_fin) VALUES (:nom, :description, :date_debut, :date_fin)";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':nom' => $nom,
        ':description' => $description,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin
    ]);
}
function supprimerProjet(PDO $db, int $id): void {
    $sql = "DELETE FROM projet WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
}
function modifierProjet(PDO $db, int $id, string $champ, string $valeur): void {
    $champsAutorises = ['nom', 'description', 'date_debut', 'date_fin'];
    if (!in_array($champ, $champsAutorises, true)) {
        throw new InvalidArgumentException('Champ non autorisé');
    }
    $sql = "UPDATE projet SET $champ = :valeur WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id' => $id,
        ':valeur' => $valeur
    ]);
}
function afficherTousProjet(PDO $db): array {
    $sql = "SELECT * FROM projet";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function afficherProjetParId(PDO $db, int $id): array|false {
    $sql = "SELECT * FROM projet WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
function afficherProjet(PDO $db, int $id): array|false {
    return afficherProjetParId($db, $id);
}
function checkSiProjetExisteDeja(PDO $db, string $nom, string $description, string $dateDebut, string $dateFin): bool {
    $sql = "SELECT * FROM projet WHERE nom = :nom AND description <=> :description AND date_debut = :date_debut AND date_fin = :date_fin";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':nom' => $nom,
        ':description' => $description,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin
    ]);
    return $stmt->fetch() !== false;
}
function nombreProjetsParIdUtilisateur(PDO $db, int $id_utilisateur): int {
    $sql = "SELECT COUNT(*) FROM participant_projet WHERE id_utilisateur = :id_utilisateur";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id_utilisateur' => $id_utilisateur]);
    return (int) $stmt->fetchColumn();
}
function afficherProjetParIdUtilisateur(PDO $db, int $id_utilisateur): array {
    $sql = "SELECT p.* FROM projet p INNER JOIN participant_projet pp ON p.id = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id_utilisateur' => $id_utilisateur]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function afficherProjetParIdUtilisateurParMois(PDO $db, int $id_utilisateur, int $annee, int $mois): array {
    $dateDebut = sprintf('%04d-%02d-01', $annee, $mois);
    $dateFin = date('Y-m-t', strtotime($dateDebut));
    $sql = "SELECT p.* FROM projet p INNER JOIN participant_projet pp ON p.id = pp.id_projet WHERE pp.id_utilisateur = :id_utilisateur AND p.date_debut <= :date_fin AND p.date_fin >= :date_debut";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id_utilisateur' => $id_utilisateur,
        ':date_debut' => $dateDebut,
        ':date_fin' => $dateFin
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>