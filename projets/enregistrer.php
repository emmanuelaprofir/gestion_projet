<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/ProjetController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: creer.php');
    exit;
}

$resultat = creerProjetController(
    $db,
    (int)($_SESSION['id_utilisateur'] ?? 0),
    trim($_POST['nom'] ?? ''),
    trim($_POST['description'] ?? ''),
    $_POST['date_debut'] ?? '',
    $_POST['date_fin'] ?? ''
);

if ($resultat['success']) {
    header('Location: ../index.php?projet=cree');
    exit;
}

$message = htmlspecialchars($resultat['message'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création du projet - Planify</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <main class="main">
        <h1>Impossible de créer le projet</h1>
        <p role="alert"><?= $message ?></p>
        <a href="creer.php">Revenir au formulaire</a>
    </main>
</body>
</html>
