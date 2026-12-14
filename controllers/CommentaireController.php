<?php
require_once __DIR__ . '/../models/Commentaire.php';
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
require_once __DIR__ . '/ParticipantProjetController.php';
function envoyerMessageChatController(PDO $db, int $id_projet, int $id_utilisateur, string $contenu): array {
    $contenu = trim($contenu);
    $taille = function_exists('mb_strlen') ? mb_strlen($contenu, 'UTF-8') : strlen($contenu);
    if ($id_projet <= 0 || $id_utilisateur <= 0 || $contenu === '' || $taille > 255) {
        return ['success' => false, 'message' => 'Le message doit contenir entre 1 et 255 caractères.'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur, $id_projet) === null) {
        return ['success' => false, 'message' => 'Tu ne participes pas à ce projet.'];
    }
    try {
        creerCommentaire($db, $id_projet, $id_utilisateur, $contenu, date('Y-m-d H:i:s'));
        return ['success' => true, 'message' => 'Message envoyé.'];
    } catch (Throwable $e) {
        error_log('Envoi du message échoué : ' . $e->getMessage());
        return ['success' => false, 'message' => 'Impossible d’envoyer le message.'];
    }
}

function afficherMessagesChatController(PDO $db, int $id_projet, int $id_utilisateur, int $apresId = 0): array {
    if (roleParticipantProjetController($db, $id_utilisateur, $id_projet) === null) return [];
    $stmt = $db->prepare('SELECT c.id, c.contenu, c.date, c.id_utilisateur, u.nom, u.prenom FROM commentaire c JOIN utilisateur u ON u.id = c.id_utilisateur WHERE c.id_projet = :id_projet AND c.id > :apres_id ORDER BY c.id ASC');
    $stmt->execute([':id_projet' => $id_projet, ':apres_id' => max(0, $apresId)]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function creerCommentaireController(PDO $db, int $id_projet, int $id_utilisateur, string $contenu, string $date): array {
    if ($id_projet <= 0 || $id_utilisateur <= 0 || empty(trim($contenu)) || empty(trim($date))) {
        return ['success' => false, 'message' => 'tous les champs sont obligatoires'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur, $id_projet) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut ajouter un commentaire'];
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    if (!strtotime($date)) {
        return ['success' => false, 'message' => 'date invalide'];
    }
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    $projet = afficherProjet($db, $id_projet);
    try {
        $db->beginTransaction();
        creerCommentaire($db, $id_projet, $id_utilisateur, $contenu, $date);
        $id_commentaire = (int)$db->lastInsertId();
        creerLog($db, $id_utilisateur, 'ajout', 'commentaire', $id_commentaire, "$nomUtilisateur a ajouté un commentaire au projet \"{$projet['nom']}\".");
        $db->commit();
        return ['success' => true, 'message' => 'commentaire créé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la création du commentaire'];
    }
}
function supprimerCommentaireController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    $stmt = $db->prepare("SELECT * FROM commentaire WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $commentaire = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($commentaire === false) {
        return ['success' => false, 'message' => 'le commentaire n’existe pas'];
    }
    if (roleParticipantProjetController($db, $id_utilisateur, (int) $commentaire['id_projet']) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut supprimer un commentaire'];
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) {
        return ['success' => false, 'message' => 'utilisateur inexistant'];
    }
    $projet = afficherProjet($db, (int)$commentaire['id_projet']);
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        creerLog($db, $id_utilisateur, 'suppression', 'commentaire', $id, "$nomUtilisateur a supprimé un commentaire du projet \"{$projet['nom']}\".");
        supprimerCommentaire($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'commentaire supprimé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la suppression du commentaire'];
    }
}
function afficherCommentaireByProjetIdController(PDO $db, int $id_projet) {
    if ($id_projet <= 0) {
        return ['success' => false, 'message' => 'id invalide'];
    }
    if (afficherProjet($db, $id_projet) === false) {
        return ['success' => false, 'message' => 'le projet n’existe pas'];
    }
    return afficherCommentaireByProjetId($db, $id_projet);
}
?>
