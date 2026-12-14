<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ProjetController.php';
require_once __DIR__ . '/controllers/RessourceController.php';
require_once __DIR__ . '/controllers/ParticipantProjetController.php';

$idUtilisateur = (int) $_SESSION['id_utilisateur'];
$projets = afficherProjetParIdUtilisateurController($db, $idUtilisateur);
$token = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$message = '';
$erreur = false;
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$projetsChef = array_values(array_filter($projets, fn($p) => roleParticipantProjetController($db, $idUtilisateur, (int) $p['id']) === 'chef'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProjetUpload = (int) ($_POST['id_projet'] ?? 0);
    if (!hash_equals($token, (string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'La page a expiré. Recharge-la puis réessaie.'; $erreur = true;
    } elseif (roleParticipantProjetController($db, $idUtilisateur, $idProjetUpload) !== 'chef') {
        $message = 'Seul le chef du projet peut ajouter une ressource.'; $erreur = true;
    } elseif (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
        $message = 'Le téléversement du fichier a échoué.'; $erreur = true;
    } elseif ($_FILES['pdf']['size'] > 10 * 1024 * 1024) {
        $message = 'Le PDF ne peut pas dépasser 10 Mo.'; $erreur = true;
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($_FILES['pdf']['tmp_name']);
        $extension = strtolower(pathinfo($_FILES['pdf']['name'], PATHINFO_EXTENSION));
        if ($mime !== 'application/pdf' || $extension !== 'pdf') {
            $message = 'Seuls les fichiers PDF sont acceptés.'; $erreur = true;
        } else {
            $dossier = __DIR__ . '/storage/ressources';
            if (!is_dir($dossier) && !mkdir($dossier, 0750, true) && !is_dir($dossier)) {
                $message = 'Le dossier de stockage des fichiers est indisponible.'; $erreur = true;
            } else {
                $nomStockage = bin2hex(random_bytes(16)) . '.pdf';
                $cheminRelatif = 'storage/ressources/' . $nomStockage;
                if (!move_uploaded_file($_FILES['pdf']['tmp_name'], $dossier . '/' . $nomStockage)) {
                    $message = 'Impossible d’enregistrer le PDF.'; $erreur = true;
                } else {
                    $titre = trim(basename($_FILES['pdf']['name']));
                    $resultat = creerRessourceController($db, $idProjetUpload, $idUtilisateur, $titre, trim($_POST['description'] ?? '') ?: $titre, $cheminRelatif);
                    $message = $resultat['message']; $erreur = !$resultat['success'];
                    if ($erreur) @unlink($dossier . '/' . $nomStockage);
                }
            }
        }
    }
}
$pageActive = 'ressources';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Ressources - Planify</title><link rel="stylesheet" href="assets/css/app-pages.css"></head>
<body><div class="app-shell"><?php require __DIR__ . '/views/layouts/sidebar.php'; ?><main class="page-main">
    <header class="page-heading"><div><h1>Ressources</h1><p class="muted">Les documents sont classés par projet. Seuls les PDF sont acceptés (10 Mo maximum).</p></div></header>
    <?php if ($message !== ''): ?><div class="alert<?= $erreur ? ' error' : '' ?>" role="status"><?= $e($message) ?></div><?php endif; ?>
    <?php if ($projetsChef): ?><section class="panel" style="margin-bottom:20px"><h2>Ajouter un PDF</h2><form method="post" enctype="multipart/form-data" class="form-row"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><div class="field"><label for="projet">Projet</label><select id="projet" name="id_projet" required><option value="">Choisir un projet…</option><?php foreach ($projetsChef as $projet): ?><option value="<?= (int) $projet['id'] ?>"><?= $e($projet['nom']) ?></option><?php endforeach; ?></select></div><div class="field"><label for="pdf">Fichier PDF</label><input id="pdf" type="file" name="pdf" accept="application/pdf,.pdf" required></div><div class="field"><label for="description">Description (facultative)</label><input id="description" name="description" maxlength="255"></div><button style="align-self:end">Ajouter la ressource</button></form></section><?php endif; ?>
    <?php foreach ($projets as $projet): $ressources = afficherRessourceByProjetIdController($db, (int) $projet['id']); ?>
        <section class="panel" style="margin-bottom:16px"><h2><?= $e($projet['nom']) ?></h2><?php if (!$ressources): ?><p class="muted">Aucune ressource pour ce projet.</p><?php else: ?><ul class="task-list"><?php foreach ($ressources as $ressource): ?><li><strong><?= $e($ressource['titre']) ?></strong><?php if (!empty($ressource['description'])): ?><small><?= $e($ressource['description']) ?></small><?php endif; ?><a href="ressource_telecharger.php?id=<?= (int) $ressource['id'] ?>">Télécharger le PDF</a></li><?php endforeach; ?></ul><?php endif; ?></section>
    <?php endforeach; ?>
</main></div></body></html>
