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
    $resultat = inscrireUtilisateurController(
        $db,
        $_POST['nom'] ?? '',
        $_POST['prenom'] ?? '',
        !empty($_POST['date_naissance']) ? $_POST['date_naissance'] : null,
        $_POST['email'] ?? '',
        $_POST['mdp'] ?? ''
    );
    if ($resultat['success']) {
        session_regenerate_id(true);
        $_SESSION['id_utilisateur'] = $resultat['id'];
        $_SESSION['nom'] = trim($_POST['nom']);
        $_SESSION['prenom'] = trim($_POST['prenom']);
        $_SESSION['email'] = strtolower(trim($_POST['email']));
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
<title>Inscription - Planify</title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;justify-content:center;align-items:center;background:#f5f6fa;font-family:Arial,sans-serif;color:#252638}
.container{width:100%;max-width:440px;margin:20px;padding:35px;background:white;border-radius:16px;box-shadow:0 8px 35px rgba(0,0,0,.08)}
h1{text-align:center;color:#6c63d9;margin-bottom:8px}
.subtitle{text-align:center;color:#777;margin-bottom:25px}
.form-group{margin-bottom:16px}
label{display:block;margin-bottom:7px;font-size:14px;font-weight:600}
input{width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-size:14px;outline:none}
input:focus{border-color:#6c63d9}
button{width:100%;margin-top:8px;padding:13px;border:0;border-radius:8px;background:#6c63d9;color:white;font-size:15px;font-weight:600;cursor:pointer}
button:hover{background:#5851bd}
.message{padding:12px;margin-bottom:18px;border-radius:8px;background:#fff0f0;color:#bd3434;font-size:14px}
p{text-align:center;color:#777;font-size:14px;margin-top:22px}
a{color:#6c63d9;text-decoration:none}
a:hover{text-decoration:underline}
</style>
</head>
<body>
<div class="container">
<h1>Planify</h1>
<p class="subtitle">Créez votre espace de travail</p>
<?php if ($message !== ''): ?>
<div class="message"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<form method="POST" action="inscription.php">
<div class="form-group">
<label for="prenom">Prénom</label>
<input type="text" id="prenom" name="prenom" value="<?= htmlspecialchars($_POST['prenom'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="given-name" required>
</div>
<div class="form-group">
<label for="nom">Nom</label>
<input type="text" id="nom" name="nom" value="<?= htmlspecialchars($_POST['nom'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="family-name" required>
</div>
<div class="form-group">
<label for="date_naissance">Date de naissance</label>
<input type="date" id="date_naissance" name="date_naissance" value="<?= htmlspecialchars($_POST['date_naissance'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
</div>
<div class="form-group">
<label for="email">Adresse e-mail</label>
<input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" required>
</div>
<div class="form-group">
<label for="mdp">Mot de passe (8 caractères minimum)</label>
<input type="password" id="mdp" name="mdp" minlength="8" autocomplete="new-password" required>
</div>
<button type="submit">Créer mon compte</button>
</form>
<p>Déjà un compte ? <a href="login.php">Se connecter</a></p>
</div>
</body>
</html>
