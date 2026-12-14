<?php
require_once __DIR__ . '/../models/Projet.php';
require_once __DIR__ . '/ParticipantProjetController.php';
require_once __DIR__ . '/UtilisateurController.php';
require_once __DIR__ . '/../models/Tache.php';
require_once __DIR__ . '/../models/TacheLienProjet.php';
require_once __DIR__ . '/../models/SousTache.php';
require_once __DIR__ . '/../models/SousTacheLienTache.php';
require_once __DIR__ . '/../models/Ressource.php';
require_once __DIR__ . '/../models/Commentaire.php';
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Log.php';
function creerProjetController(PDO $db, int $id_utilisateur, string $nom, string $description, string $dateDebut, string $dateFin): array {
    if (empty(trim($nom)) || empty(trim($dateDebut)) || empty(trim($dateFin))) {
        return ['success' => false, 'message' => 'Le nom et les dates du projet sont obligatoires.'];
    }
    $debut = DateTime::createFromFormat('Y-m-d', $dateDebut);
    $fin = DateTime::createFromFormat('Y-m-d', $dateFin);
    if (!$debut || $debut->format('Y-m-d') !== $dateDebut || !$fin || $fin->format('Y-m-d') !== $dateFin) {
        return ['success' => false, 'message' => 'date invalide'];
    }
    if ($fin < $debut) {
        return ['success' => false, 'message' => 'la date de fin doit être postérieure à la date de début'];
    }
    if (checkSiProjetExisteDeja($db, $nom, $description, $dateDebut, $dateFin)) {
        return ['success' => false, 'message' => 'ce projet existe déjà'];
    }
    if ($id_utilisateur <= 0) {
        return ['success' => false, 'message' => 'utilisateur invalide'];
    }
    try {
        $db->beginTransaction();
        creerProjet($db, $nom, $description, $dateDebut, $dateFin);
        $id_projet = (int) $db->lastInsertId();
        $resultat = creerParticipantProjetController($db, $id_utilisateur, $id_projet, $id_utilisateur, 'chef', true);
        if (!$resultat['success']) {
            throw new Exception($resultat['message']);
        }
        $utilisateur = afficherUtilisateurByIdController($db, $id_utilisateur);
        if ($utilisateur === false) {
            throw new Exception('utilisateur effectuant l’action inexistant');
        }
        $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
        creerLog($db, $id_utilisateur, 'ajout', 'projet', $id_projet, "$nomUtilisateur a créé le projet \"$nom\".");
        $db->commit();
        return ['success' => true, 'message' => 'projet créé avec succès'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la création du projet : ' . $e->getMessage()];
    }
}
function supprimerProjetController(PDO $db, int $id, int $id_utilisateur): array {
    if ($id <= 0) return ['success' => false, 'message' => 'id invalide'];
    if (roleParticipantProjetController($db, $id_utilisateur, $id) !== 'chef') return ['success' => false, 'message' => 'seul un chef peut supprimer le projet'];
    $projet = afficherProjet($db, $id);
    if ($projet === false) return ['success' => false, 'message' => 'le projet n’existe pas'];
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) return ['success' => false, 'message' => 'utilisateur inexistant'];
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        $taches = afficherTacheByProjetId($db, $id);
        foreach ($taches as $tache) {
            $sousTaches = afficherSousTacheByTacheId($db, (int) $tache['id']);
            $stmt = $db->prepare("SELECT id FROM sous_tache_lien_tache WHERE id_tache = :id_tache");
            $stmt->execute([':id_tache' => $tache['id']]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $lien) {
                creerLog($db, $id_utilisateur, 'suppression', 'sous_tache_lien_tache', (int) $lien['id'], "$nomUtilisateur a supprimé une association entre une tâche et une sous-tâche.");
            }
            foreach ($sousTaches as $sousTache) {
                creerLog($db, $id_utilisateur, 'suppression', 'sous_tache', (int) $sousTache['id'], "$nomUtilisateur a supprimé la sous-tâche \"{$sousTache['nom']}\".");
            }
            supprimerSousTacheLienTacheParTacheId($db, (int) $tache['id']);
            foreach ($sousTaches as $sousTache) {
                supprimerSousTache($db, (int) $sousTache['id']);
            }
        }
        $stmt = $db->prepare("SELECT id FROM tache_lien_projet WHERE id_projet = :id_projet");
        $stmt->execute([':id_projet' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $lien) {
            creerLog($db, $id_utilisateur, 'suppression', 'tache_lien_projet', (int) $lien['id'], "$nomUtilisateur a supprimé une association entre une tâche et le projet \"{$projet['nom']}\".");
        }
        foreach ($taches as $tache) {
            creerLog($db, $id_utilisateur, 'suppression', 'tache', (int) $tache['id'], "$nomUtilisateur a supprimé la tâche \"{$tache['nom']}\".");
        }
        $stmt = $db->prepare("SELECT utilisateur.id, utilisateur.nom, utilisateur.prenom FROM participant_projet JOIN utilisateur ON participant_projet.id_utilisateur = utilisateur.id WHERE participant_projet.id_projet = :id_projet");
        $stmt->execute([':id_projet' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $participant) {
            creerLog($db, $id_utilisateur, 'suppression', 'participant_projet', $id, "$nomUtilisateur a retiré {$participant['prenom']} {$participant['nom']} du projet \"{$projet['nom']}\".");
        }
        $stmt = $db->prepare("SELECT id, titre FROM ressource WHERE id_projet = :id_projet");
        $stmt->execute([':id_projet' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ressource) {
            creerLog($db, $id_utilisateur, 'suppression', 'ressource', (int) $ressource['id'], "$nomUtilisateur a supprimé la ressource \"{$ressource['titre']}\".");
        }
        $stmt = $db->prepare("SELECT id, contenu FROM commentaire WHERE id_projet = :id_projet");
        $stmt->execute([':id_projet' => $id]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $commentaire) {
            creerLog($db, $id_utilisateur, 'suppression', 'commentaire', $id, "$nomUtilisateur a supprimé un commentaire du projet \"{$projet['nom']}\".");
        }
        creerLog($db, $id_utilisateur, 'suppression', 'projet', $id, "$nomUtilisateur a supprimé le projet \"{$projet['nom']}\".");
        supprimerTacheLienProjetParProjetId($db, $id);
        foreach ($taches as $tache) {
            supprimerTache($db, (int) $tache['id']);
        }
        supprimerParticipantParProjetId($db, $id);
        supprimerRessourceParProjetId($db, $id);
        supprimerCommentaireParProjetId($db, $id);
        supprimerProjet($db, $id);
        $db->commit();
        return ['success' => true, 'message' => 'projet supprimé'];
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return ['success' => false, 'message' => 'erreur lors de la suppression du projet : ' . $e->getMessage()];
    }
}
function modifierProjetController(PDO $db, int $id, int $id_utilisateur, string $nom, string $description, string $dateDebut, string $dateFin): bool {
    if (roleParticipantProjetController($db, $id_utilisateur, $id) !== 'chef') return false;
    if ($id <= 0 || afficherProjet($db, $id) === false) return false;
    if (empty(trim($nom))) return false;
    $debut = DateTime::createFromFormat('Y-m-d', $dateDebut);
    $fin = DateTime::createFromFormat('Y-m-d', $dateFin);
    if (!$debut || $debut->format('Y-m-d') !== $dateDebut || !$fin || $fin->format('Y-m-d') !== $dateFin || $fin < $debut) return false;
    $utilisateur = afficherUtilisateurById($db, $id_utilisateur);
    if ($utilisateur === false) return false;
    $projet = afficherProjet($db, $id);
    $nomUtilisateur = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
    try {
        $db->beginTransaction();
        modifierProjet($db, $id, 'nom', $nom);
        modifierProjet($db, $id, 'description', $description);
        modifierProjet($db, $id, 'date_debut', $dateDebut);
        modifierProjet($db, $id, 'date_fin', $dateFin);
        creerLog($db, $id_utilisateur, 'modification', 'projet', $id, "$nomUtilisateur a modifié le projet \"{$projet['nom']}\".");
        $db->commit();
        return true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        return false;
    }
}
function afficherTousProjetController(PDO $db): array {
    return afficherTousProjet($db);
}
function afficherProjetController(PDO $db, int $id): array|false {
    if ($id <= 0) return false;
    return afficherProjet($db, $id);
}
function afficherProjetParIdUtilisateurController(PDO $db, int $id_utilisateur): array {
    if ($id_utilisateur <= 0) return [];
    return afficherProjetParIdUtilisateur($db, $id_utilisateur);
}
function afficherProjetParIdUtilisateurParMoisController(PDO $db, int $id_utilisateur, int $annee, int $mois): array {
    if ($id_utilisateur <= 0 || $annee <= 0 || $mois < 1 || $mois > 12) return [];
    return afficherProjetParIdUtilisateurParMois($db, $id_utilisateur, $annee, $mois);
}
function nombreProjetsParIdUtilisateurController(PDO $db, int $id_utilisateur): int {
    if ($id_utilisateur <= 0) return 0;
    return nombreProjetsParIdUtilisateur($db, $id_utilisateur);
}
?>
