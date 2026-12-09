<?php
require_once __DIR__ . '/Router.php';
$router = new Router();
$router->get('/projets', [ProjetController::class, 'afficherTousProjetController']);
$router->get('/projet/afficher', [ProjetController::class, 'afficherProjetController']);
$router->post('/projets/creer', [ProjetController::class, 'creerProjetController']);
$router->post('/projets/supprimer', [ProjetController::class, 'supprimerProjetController']);
$router->get('/taches', [TacheController::class, 'index']);
$router->get('/utilisateurs', [UtilisateurController::class, 'index']);
return $router;