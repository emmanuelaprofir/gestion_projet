<?php
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
function creerUtilisateurController(PDO $db, int $id_utilisateur, string $nom, string $prenom, ?string $date_naissance, string $email, string $mdp): array {
    $nom = trim($nom);
    $prenom = trim($prenom);
    $email = strtolower(trim($email));
    if ($id_utilisateur <= 0) {
        return ['success' => false, 'message' => 'id utilisateur invalide'];
    }
    if ($nom === '' || $prenom === '' || $email === '' || $mdp === '') {
        return ['success' => false, 'message' => 'tous les champs obligatoires doivent être renseignés'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'adresse e-mail invalide'];
    }
    if (strlen($mdp) < 8) {
        return ['success' => false, 'message' => 'le mot de passe doit contenir au moins 8 caractères'];
    }
    if ($date_naissance !== null) {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$date || $date->format('Y-m-d') !== $date_naissance || $date > new DateTime('today')) {
            return ['success' => false, 'message' => 'date de naissance invalide'];
        }
    }
    if (emailUtilisateurExiste($db, $email)) {
        return ['success' => false, 'message' => 'cette adresse e-mail est déjà utilisée'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $mdpHash = password_hash($mdp, PASSWORD_DEFAULT);
        $db->beginTransaction();
        $id_nouvel_utilisateur = creerUtilisateur($db, $nom, $prenom, $date_naissance, $email, $mdpHash);
        creerLog($db, $id_utilisateur, 'ajout', 'utilisateur', $id_nouvel_utilisateur, "$nomUtilisateur a créé l'utilisateur \"$prenom $nom\".");
        $db->commit();
        return ['success' => true, 'message' => 'utilisateur créé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return ['success' => false, 'message' => 'erreur lors de la création de l’utilisateur'];
    }
}
function inscrireUtilisateurController(PDO $db, string $nom, string $prenom, ?string $date_naissance, string $email, string $mdp): array {
    $nom = trim($nom);
    $prenom = trim($prenom);
    $email = strtolower(trim($email));
    if ($nom === '' || $prenom === '' || $email === '' || $mdp === '') {
        return ['success' => false, 'message' => 'tous les champs obligatoires doivent être renseignés'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'adresse e-mail invalide'];
    }
    if (strlen($mdp) < 8) {
        return ['success' => false, 'message' => 'le mot de passe doit contenir au moins 8 caractères'];
    }
    if ($date_naissance !== null) {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$date || $date->format('Y-m-d') !== $date_naissance || $date > new DateTime('today')) {
            return ['success' => false, 'message' => 'date de naissance invalide'];
        }
    }
    if (emailUtilisateurExiste($db, $email)) {
        return ['success' => false, 'message' => 'cette adresse e-mail est déjà utilisée'];
    }
    try {
        $mdpHash = password_hash($mdp, PASSWORD_DEFAULT);
        $id = creerUtilisateur($db, $nom, $prenom, $date_naissance, $email, $mdpHash);
        return ['success' => true, 'message' => 'compte créé', 'id' => $id];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'erreur lors de la création du compte'];
    }
}
function connecterUtilisateurController(PDO $db, string $email, string $mdp): array {
    $email = strtolower(trim($email));
    if ($email === '' || $mdp === '') {
        return ['success' => false, 'message' => 'veuillez renseigner votre e-mail et votre mot de passe'];
    }
    $utilisateur = recupererUtilisateurParEmail($db, $email);
    if ($utilisateur === false || !password_verify($mdp, $utilisateur['mdp'])) {
        return ['success' => false, 'message' => 'e-mail ou mot de passe incorrect'];
    }
    if (password_needs_rehash($utilisateur['mdp'], PASSWORD_DEFAULT)) {
        $nouveauHash = password_hash($mdp, PASSWORD_DEFAULT);
        modifierMotDePasseUtilisateur($db, (int) $utilisateur['id'], $nouveauHash);
    }
    return [
        'success' => true,
        'id' => (int) $utilisateur['id'],
        'nom' => $utilisateur['nom'],
        'prenom' => $utilisateur['prenom'],
        'email' => $utilisateur['email']
    ];
}
function supprimerUtilisateurController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0 || $id_utilisateur <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $utilisateurASupprimer = afficherUtilisateurById($db, $id);
    if ($utilisateurASupprimer === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerLog($db, $id_utilisateur, 'suppression', 'utilisateur', $id, "$nomUtilisateur a supprimé l'utilisateur \"{$utilisateurASupprimer['prenom']} {$utilisateurASupprimer['nom']}\".");
        supprimerUtilisateur($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'utilisateur supprimé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return ['success' => false, 'message' => 'erreur lors de la suppression de l’utilisateur'];
    }
}
function modifierUtilisateurController(PDO $db, int $id, int $id_utilisateur, string $nom, string $prenom, ?string $date_naissance, string $email): array {
    if ($id <= 0 || $id_utilisateur <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $utilisateurAModifier = afficherUtilisateurById($db, $id);
    if ($utilisateurAModifier === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    $nom = trim($nom);
    $prenom = trim($prenom);
    $email = strtolower(trim($email));
    if ($nom === '' || $prenom === '' || $email === '') {
        return ['success' => false, 'message' => 'tous les champs obligatoires doivent être renseignés'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'adresse e-mail invalide'];
    }
    if ($date_naissance !== null) {
        $date = DateTime::createFromFormat('Y-m-d', $date_naissance);
        if (!$date || $date->format('Y-m-d') !== $date_naissance || $date > new DateTime('today')) {
            return ['success' => false, 'message' => 'date de naissance invalide'];
        }
    }
    $utilisateurEmail = recupererUtilisateurParEmail($db, $email);
    if ($utilisateurEmail !== false && (int) $utilisateurEmail['id'] !== $id) {
        return ['success' => false, 'message' => 'cette adresse e-mail est déjà utilisée'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        modifierUtilisateur($db, $id, 'nom', $nom);
        modifierUtilisateur($db, $id, 'prenom', $prenom);
        modifierUtilisateur($db, $id, 'date_naissance', $date_naissance);
        modifierUtilisateur($db, $id, 'email', $email);
        creerLog($db, $id_utilisateur, 'modification', 'utilisateur', $id, "$nomUtilisateur a modifié l'utilisateur \"{$utilisateurAModifier['prenom']} {$utilisateurAModifier['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'utilisateur modifié'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return ['success' => false, 'message' => 'erreur lors de la modification de l’utilisateur'];
    }
}
function modifierMotDePasseUtilisateurController(PDO $db, int $id, string $ancienMdp, string $nouveauMdp): array {
    if ($id <= 0 || $ancienMdp === '' || $nouveauMdp === '') {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    if (strlen($nouveauMdp) < 8) {
        return ['success' => false, 'message' => 'le nouveau mot de passe doit contenir au moins 8 caractères'];
    }
    // Récupération du hash à partir de l'identifiant
    $sql = "SELECT mdp FROM utilisateur WHERE id = :id";
    $stmt = $db->prepare($sql);
    $stmt->execute([':id' => $id]);
    $mdpActuel = $stmt->fetchColumn();
    if ($mdpActuel === false || !password_verify($ancienMdp, $mdpActuel)) {
        return ['success' => false, 'message' => 'ancien mot de passe incorrect'];
    }
    try {
        $nouveauHash = password_hash($nouveauMdp, PASSWORD_DEFAULT);
        modifierMotDePasseUtilisateur($db, $id, $nouveauHash);
        return ['success' => true, 'message' => 'mot de passe modifié'];
    } catch (Throwable $e) {
        return ['success' => false, 'message' => 'erreur lors de la modification du mot de passe'];
    }
}
function afficherTousUtilisateurController(PDO $db): array {
    return afficherTousUtilisateur($db);
}
function afficherUtilisateurByIdController(PDO $db, int $id): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $utilisateur = afficherUtilisateurById($db, $id);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    return $utilisateur;
}
?>