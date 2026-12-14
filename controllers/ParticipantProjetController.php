<?php
require_once __DIR__ . '/../models/ParticipantProjet.php';
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
function roleParticipantProjetController(PDO $db, int $id_utilisateur, int $id_projet): ?string {
    if ($id_utilisateur <= 0 || $id_projet <= 0) return null;
    $stmt = $db->prepare('SELECT role FROM participant_projet WHERE id_utilisateur = :id_utilisateur AND id_projet = :id_projet');
    $stmt->execute([':id_utilisateur' => $id_utilisateur, ':id_projet' => $id_projet]);
    $role = $stmt->fetchColumn();
    return $role === false ? null : (string) $role;
}

function creerParticipantProjetController(PDO $db, int $id_utilisateur, int $id_projet, int $id_utilisateur_action, string $role, bool $initialOwner = false): array {
    if ($id_utilisateur <= 0 || $id_projet <= 0 || $id_utilisateur_action <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (!in_array($role, ['chef', 'participant', 'visiteur'], true)) {
        return ['success' => false, 'message' => 'rôle invalide'];
    }
    $roleAction = roleParticipantProjetController($db, $id_utilisateur_action, $id_projet);
    if ($roleAction !== 'chef' && !$initialOwner) {
        return ['success' => false, 'message' => 'seul un chef de projet peut gérer les participants'];
    }
    if ($initialOwner && ($id_utilisateur !== $id_utilisateur_action || checkSiParticipantProjetExiste($db, $id_utilisateur_action, $id_projet))) {
        return ['success' => false, 'message' => 'seul le créateur peut être le premier chef du projet'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'l’utilisateur à ajouter n’existe pas'];
    }
    $projet = afficherProjet($db, $id_projet);
    if ($projet === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    $utilisateurAction = afficherUtilisateurById($db, $id_utilisateur_action);
    if ($utilisateurAction === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    if (checkSiParticipantProjetExiste($db, $id_utilisateur, $id_projet)) {
        return ['success' => false, 'message' => 'cet utilisateur participe déjà au projet'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    $nomUtilisateurAction = $utilisateurAction['prenom'] . ' ' . $utilisateurAction['nom'];
    $transactionLocale = !$db->inTransaction();
    try {
        if ($transactionLocale) $db->beginTransaction();
        creerParticipantProjet($db, $id_utilisateur, $id_projet, $role);
        creerLog($db, $id_utilisateur_action, 'ajout', 'participant_projet', $id_projet, "$nomUtilisateurAction a ajouté $nomUtilisateur au projet \"{$projet['nom']}\" avec le rôle $role.");
        if ($transactionLocale) $db->commit();
        return ['success' => true, 'message' => 'participant ajouté au projet'];
    } catch (Throwable $e) {
        if ($transactionLocale && $db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
function supprimerParticipantProjetController(PDO $db, int $id_utilisateur, int $id_projet, int $id_utilisateur_action): array {
    if ($id_utilisateur <= 0 || $id_projet <= 0 || $id_utilisateur_action <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur_action, $id_projet) !== 'chef') {
        return ['success' => false, 'message' => 'seul un chef de projet peut gérer les participants'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    $projet = afficherProjet($db, $id_projet);
    if ($projet === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    if (!checkSiParticipantProjetExiste($db, $id_utilisateur, $id_projet)) {
        return ['success' => false, 'message' => 'cet utilisateur ne participe pas au projet'];
    }
    $utilisateurAction = afficherUtilisateurById($db, $id_utilisateur_action);
    if ($utilisateurAction === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    $nomUtilisateurAction = $utilisateurAction['prenom'] . ' ' . $utilisateurAction['nom'];
    try {
        $db->beginTransaction();
        creerLog($db, $id_utilisateur_action, 'suppression', 'participant_projet', $id_projet, "$nomUtilisateurAction a retiré $nomUtilisateur du projet \"{$projet['nom']}\".");
        supprimerParticipantProjet($db, $id_utilisateur, $id_projet);
        $db->commit();
        return ['success' => true, 'message' => 'participant retiré du projet'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
function modifierRoleParticipantController(PDO $db, int $id_projet, int $id_utilisateur, string $role, int $id_utilisateur_action): array {
    if ($id_projet <= 0 || $id_utilisateur <= 0 || $id_utilisateur_action <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur_action, $id_projet) !== 'chef') {
        return ['success' => false, 'message' => 'seul un chef de projet peut gérer les participants'];
    }
    if (!in_array($role, ['chef', 'participant', 'visiteur'], true)) {
        return ['success' => false, 'message' => 'rôle invalide'];
    }
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'l’utilisateur n’existe pas'];
    }
    $projet = afficherProjet($db, $id_projet);
    if ($projet === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    if (!checkSiParticipantProjetExiste($db, $id_utilisateur, $id_projet)) {
        return ['success' => false, 'message' => 'cet utilisateur ne participe pas au projet'];
    }
    $utilisateurAction = afficherUtilisateurById($db, $id_utilisateur_action);
    if ($utilisateurAction === false) {
        return ['success' => false, 'message' => 'utilisateur effectuant l’action inexistant'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    $nomUtilisateurAction = $utilisateurAction['prenom'] . ' ' . $utilisateurAction['nom'];
    try {
        $db->beginTransaction();
        modifierRoleParticipant($db, $id_projet, $id_utilisateur, $role);
        creerLog($db, $id_utilisateur_action, 'modification', 'participant_projet', $id_projet, "$nomUtilisateurAction a modifié le rôle de $nomUtilisateur en $role dans le projet \"{$projet['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'rôle du participant modifié'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
function afficherParticipantByProjetIdController(PDO $db, int $id_projet): array {
    if ($id_projet <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    return afficherParticipantByProjetId($db, $id_projet);
}
?>
