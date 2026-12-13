
<?php
require_once __DIR__ . '/Router.php';

$router = new Router();

// PROJETS
$router->get('/projets', [ProjetController::class, 'afficherTousProjetController']);
$router->get('/projet/afficher', [ProjetController::class, 'afficherProjetController']);
$router->post('/projets/creer', [ProjetController::class, 'creerProjetController']);
$router->post('/projets/modifier', [ProjetController::class, 'modifierProjetController']);
$router->post('/projets/supprimer', [ProjetController::class, 'supprimerProjetController']);

// TACHES
$router->get('/taches', [TacheController::class, 'afficherToutesTacheController']);
$router->get('/tache/afficher', [TacheController::class, 'afficherTacheByIdController']);
$router->get('/taches/projet', [TacheController::class, 'afficherTacheByProjetIdController']);
$router->post('/taches/creer', [TacheController::class, 'creerTacheController']);
$router->post('/taches/modifier', [TacheController::class, 'modifierTacheController']);
$router->post('/taches/supprimer', [TacheController::class, 'supprimerTacheController']);

// SOUS-TACHES
$router->get('/sous-taches', [SousTacheController::class, 'afficherToutesSousTacheController']);
$router->get('/sous-tache/afficher', [SousTacheController::class, 'afficherSousTacheByIdController']);
$router->get('/sous-taches/projet', [SousTacheController::class, 'afficherSousTacheByProjetIdController']);
$router->get('/sous-taches/tache', [SousTacheController::class, 'afficherSousTacheByTacheIdController']);
$router->post('/sous-taches/creer', [SousTacheController::class, 'creerSousTacheController']);
$router->post('/sous-taches/modifier', [SousTacheController::class, 'modifierSousTacheController']);
$router->post('/sous-taches/supprimer', [SousTacheController::class, 'supprimerSousTacheController']);

// UTILISATEURS
$router->get('/utilisateurs', [UtilisateurController::class, 'afficherTousUtilisateurController']);
$router->get('/utilisateur/afficher', [UtilisateurController::class, 'afficherUtilisateurByIdController']);
$router->post('/utilisateurs/creer', [UtilisateurController::class, 'creerUtilisateurController']);
$router->post('/utilisateurs/modifier', [UtilisateurController::class, 'modifierUtilisateurController']);
$router->post('/utilisateurs/supprimer', [UtilisateurController::class, 'supprimerUtilisateurController']);

// RESSOURCES
$router->get('/ressources/projet', [RessourceController::class, 'afficherRessourceByProjetIdController']);
$router->get('/ressources/utilisateur', [RessourceController::class, 'afficherRessourceByUtilisateurIdController']);
$router->post('/ressources/creer', [RessourceController::class, 'creerRessourceController']);
$router->post('/ressources/supprimer', [RessourceController::class, 'supprimerRessourceController']);

// COMMENTAIRES
$router->get('/commentaires/projet', [CommentaireController::class, 'afficherCommentaireByProjetIdController']);
$router->post('/commentaires/creer', [CommentaireController::class, 'creerCommentaireController']);
$router->post('/commentaires/supprimer', [CommentaireController::class, 'supprimerCommentaireController']);

// PARTICIPANTS
$router->get('/participants/projet', [ParticipantProjetController::class, 'afficherParticipantByProjetIdController']);
$router->post('/participants/ajouter', [ParticipantProjetController::class, 'creerParticipantProjetController']);
$router->post('/participants/supprimer', [ParticipantProjetController::class, 'supprimerParticipantProjetController']);

return $router;
?>
