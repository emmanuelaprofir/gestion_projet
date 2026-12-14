<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/UtilisateurController.php';
$utilisateur = afficherUtilisateurByIdController($db, (int) $_SESSION['id_utilisateur']);
if (!isset($utilisateur['id'])) { session_destroy(); header('Location: login.php'); exit; }
$pageActive = 'parametres';
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Paramètres - Planify</title><link rel="stylesheet" href="assets/css/app-pages.css"></head>
<body><div class="app-shell"><?php require __DIR__ . '/views/layouts/sidebar.php'; ?><main class="page-main">
    <header class="page-heading"><div><h1>Paramètres</h1><p class="muted">Informations de ton compte.</p></div></header>
    <section class="panel" style="max-width:680px"><h2>Mon profil</h2><p><strong>Nom :</strong> <?= $e($utilisateur['nom']) ?></p><p><strong>Prénom :</strong> <?= $e($utilisateur['prenom']) ?></p><p><strong>Adresse e-mail :</strong> <?= $e($utilisateur['email']) ?></p><p><strong>Date de naissance :</strong> <?= $e($utilisateur['date_naissance'] ? date('d/m/Y', strtotime($utilisateur['date_naissance'])) : 'Non renseignée') ?></p><a class="button secondary" href="logout.php">Se déconnecter</a></section>
</main></div></body></html>
