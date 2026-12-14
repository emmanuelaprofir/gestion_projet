<?php
function creerUtilisateur(PDO $db, string $nom, string $prenom, ?string $date_naissance, string $email, string $mdp): int {
    $sql = "INSERT INTO utilisateur (nom, prenom, date_naissance, email, mdp)
            VALUES (:nom, :prenom, :date_naissance, :email, :mdp)";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':nom' => $nom,
        ':prenom' => $prenom,
        ':date_naissance' => $date_naissance,
        ':email' => $email,
        ':mdp' => $mdp
    ]);
    return (int) $db->lastInsertId();
}
function supprimerUtilisateur(PDO $db, int $id): void {
    $sql = "DELETE FROM utilisateur WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
}
function modifierUtilisateur(PDO $db, int $id, string $champ, ?string $valeur): void {
    $champsAutorises = ['nom', 'prenom', 'date_naissance', 'email'];
    if (!in_array($champ, $champsAutorises, true)) {
        throw new InvalidArgumentException('Champ non autorisé');
    }
    $sql = "UPDATE utilisateur SET $champ = :valeur WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id' => $id,
        ':valeur' => $valeur
    ]);
}
function modifierMotDePasseUtilisateur(PDO $db, int $id, string $mdp): void {
    $sql = "UPDATE utilisateur SET mdp = :mdp WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id' => $id,
        ':mdp' => $mdp
    ]);
}
function afficherTousUtilisateur(PDO $db): array {
    $sql = "SELECT id, nom, prenom, date_naissance, email FROM utilisateur";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function afficherUtilisateurById(PDO $db, int $id): array|false {
    $sql = "SELECT id, nom, prenom, date_naissance, email FROM utilisateur WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
function recupererUtilisateurParEmail(PDO $db, string $email): array|false {
    $sql = "SELECT id, nom, prenom, date_naissance, email, mdp FROM utilisateur WHERE email = :email";
    $stmt = $db->prepare($sql);
    $stmt->execute([':email' => $email]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
function emailUtilisateurExiste(PDO $db, string $email): bool {
    $sql = "SELECT COUNT(*) FROM utilisateur WHERE email = :email";
    $stmt = $db->prepare($sql);
    $stmt->execute([':email' => $email]);
    return (int) $stmt->fetchColumn() > 0;
}
?>