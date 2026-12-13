<?php
require_once __DIR__ . '/Router.php';
$router = new Router();
// PROJETS
$router->get('/projets', function ($db) {
    return afficherTousProjetController($db);
});
$router->get('/projet/afficher', function ($db) {
    return afficherProjetController($db, (int)($_GET['id'] ?? 0));
});
$router->post('/projets/creer', function ($db) {
    return creerProjetController(
        $db,
        (int)($_SESSION['id_utilisateur'] ?? 0),
        trim($_POST['nom'] ?? ''),
        trim($_POST['description'] ?? ''),
        $_POST['date_debut'] ?? '',
        $_POST['date_fin'] ?? ''
    );
});
$router->post('/projets/modifier', function ($db) {
    return modifierProjetController(
        $db,
        (int)($_POST['id'] ?? 0),
        (int)($_SESSION['id_utilisateur'] ?? 0),
        trim($_POST['nom'] ?? ''),
        trim($_POST['description'] ?? ''),
        $_POST['date_debut'] ?? '',
        $_POST['date_fin'] ?? ''
    );
});
$router->post('/projets/supprimer', function ($db) {
    return supprimerProjetController(
        $db,
        (int)($_POST['id'] ?? 0),
        (int)($_SESSION['id_utilisateur'] ?? 0)
    );
});
// TACHES
$router->get('/taches', function ($db) {
    return afficherToutesTacheController($db);
});
$router->get('/tache/afficher', function ($db) {
    return afficherTacheByIdController($db, (int)($_GET['id'] ?? 0));
});
$router->get('/taches/projet', function ($db) {
    return afficherTacheByProjetIdController($db, (int)($_GET['id_projet'] ?? 0));
});
$router->post('/taches/creer', function ($db) {
    return creerTacheController(
        $db,
        (int)($_SESSION['id_utilisateur'] ?? 0),
        (int)($_POST['id_projet'] ?? 0),
        trim($_POST['nom'] ?? ''),
        trim($_POST['description'] ?? ''),
        $_POST['status'] ?? 'a_faire',
        $_POST['date_limite'] ?? '',
        (int)($_POST['ordre'] ?? 0)
    );
});
$router->post('/taches/modifier', function ($db) {
    return modifierTacheController(
        $db,
        (int)($_POST['id'] ?? 0),
        (int)($_SESSION['id_utilisateur'] ?? 0),
        trim($_POST['nom'] ?? ''),
        trim($_POST['description'] ?? ''),
        $_POST['status'] ?? '',
        $_POST['date_limite'] ?? '',
        (int)($_POST['ordre'] ?? 0)
    );
});
$router->post('/taches/supprimer', function ($db) {
    return supprimerTacheController(
        $db,
        (int)($_POST['id'] ?? 0),
        (int)($_SESSION['id_utilisateur'] ?? 0)
    );
});
return $router;