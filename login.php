<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/UtilisateurController.php';
if (isset($_SESSION['id_utilisateur'])) {
    header('Location: index.php');
    exit;
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultat = connecterUtilisateurController(
        $db,
        $_POST['email'] ?? '',
        $_POST['mdp'] ?? ''
    );
    if ($resultat['success']) {
        session_regenerate_id(true);
        $_SESSION['id_utilisateur'] = $resultat['id'];
        $_SESSION['nom'] = $resultat['nom'];
        $_SESSION['prenom'] = $resultat['prenom'];
        $_SESSION['email'] = $resultat['email'];
        header('Location: index.php');
        exit;
    }
    $message = $resultat['message'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Planify</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f5f6fa;
            font-family: Arial, sans-serif;
            color: #252638;
        }
        .container {
            width: 100%;
            max-width: 420px;
            margin: 20px;
            padding: 35px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 8px 35px rgba(0,0,0,.08);
        }
        h1 { text-align: center; color: #6c63d9; }
        p { text-align: center; color: #777; }
        label {
            display: block;
            margin: 18px 0 7px;
            font-weight: 600;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        button {
            width: 100%;
            margin-top: 22px;
            padding: 13px;
            border: 0;
            border-radius: 8px;
            background: #6c63d9;
            color: white;
            font-weight: 600;
            cursor: pointer;
        }
        .message {
            padding: 12px;
            margin-top: 15px;
            border-radius: 8px;
            background: #fff0f0;
            color: #bd3434;
        }
        a { color: #6c63d9; }
    </style>
</head>
<body>
<div class="container">
    <h1>Planify</h1>
    <p>Connectez-vous à votre espace de travail</p>
    <?php if ($message !== ''): ?>
        <div class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="login.php">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" required autocomplete="email">
        <label for="mdp">Mot de passe</label>
        <input type="password" id="mdp" name="mdp" required autocomplete="current-password">
        <button type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
</div>
</body>
</html>