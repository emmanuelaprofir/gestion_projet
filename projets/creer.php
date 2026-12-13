
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/ProjetController.php';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau projet - Planify</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <main class="main">
        <h1>Créer un projet</h1>
        <form method="POST" action="enregistrer.php">
            <label for="nom">Nom du projet</label>
            <input type="text" id="nom" name="nom" required>

            <label for="description">Description</label>
            <textarea id="description" name="description"></textarea>

            <label for="date_debut">Date de début</label>
            <input type="date" id="date_debut" name="date_debut" required>

            <label for="date_fin">Date de fin</label>
            <input type="date" id="date_fin" name="date_fin" required>

            <button type="submit">Créer le projet</button>
            <a href="../index.php">Annuler</a>
        </form>
    </main>
</body>
</html>
