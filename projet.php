<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ProjetController.php';
require_once __DIR__ . '/controllers/TacheController.php';
require_once __DIR__ . '/controllers/SousTacheController.php';

$idUtilisateur = (int) $_SESSION['id_utilisateur'];
$idProjet = (int) ($_GET['id'] ?? $_POST['id_projet'] ?? 0);
$token = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$message = '';
$erreur = false;
if ($idProjet <= 0 || !checkSiParticipantProjetExiste($db, $idUtilisateur, $idProjet)) { http_response_code(404); exit('Projet introuvable.'); }
$roleProjet = roleParticipantProjetController($db, $idUtilisateur, $idProjet);
$peutAjouterTaches = in_array($roleProjet, ['chef', 'participant'], true);
$projet = afficherProjetController($db, $idProjet);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'La page a expiré. Recharge-la puis réessaie.'; $erreur = true;
    } elseif (($_POST['action'] ?? '') === 'ajouter_tache') {
        $resultat = creerTacheController($db, $idUtilisateur, $idProjet, trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''), $_POST['status'] ?? 'a_faire', $_POST['date_limite'] ?? '', (int) ($_POST['ordre'] ?? 0));
        $message = $resultat['message']; $erreur = !$resultat['success'];
    } elseif (($_POST['action'] ?? '') === 'ajouter_sous_tache') {
        $idTache = (int) ($_POST['id_tache'] ?? 0);
        $stmt = $db->prepare('SELECT 1 FROM tache_lien_projet WHERE id_tache = :id_tache AND id_projet = :id_projet');
        $stmt->execute([':id_tache' => $idTache, ':id_projet' => $idProjet]);
        $resultat = $stmt->fetchColumn()
            ? creerSousTachePourTacheController($db, $idUtilisateur, $idTache, trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''))
            : ['success' => false, 'message' => 'La tâche ne fait pas partie de ce projet.'];
        $message = $resultat['message']; $erreur = !$resultat['success'];
    } else { $message = 'Action inconnue.'; $erreur = true; }
}
$taches = afficherTacheByProjetIdController($db, $idProjet);
$pageActive = 'projets';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $e($projet['nom']) ?> - Planify</title><link rel="stylesheet" href="assets/css/app-pages.css"></head>
<body><div class="app-shell"><?php require __DIR__ . '/views/layouts/sidebar.php'; ?><main class="page-main">
    <p><a href="mes_projets.php">← Mes projets</a></p><header class="page-heading"><div><h1><?= $e($projet['nom']) ?></h1><p class="muted"><?= $e($projet['date_debut'] ? date('d/m/Y', strtotime($projet['date_debut'])) : '—') ?> → <?= $e($projet['date_fin'] ? date('d/m/Y', strtotime($projet['date_fin'])) : '—') ?></p><p><?= $e($projet['description'] ?? '') ?></p></div></header>
    <?php if ($message !== ''): ?><div class="alert<?= $erreur ? ' error' : '' ?>" role="status"><?= $e($message) ?></div><?php endif; ?>
    <?php if ($peutAjouterTaches): ?><section class="panel" style="margin-bottom:20px"><h2>Ajouter une tâche</h2><form method="post" class="form-row"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="ajouter_tache"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><div class="field"><label>Nom</label><input name="nom" required></div><div class="field"><label>Description</label><input name="description"></div><div class="field"><label>Échéance</label><input type="date" name="date_limite" required></div><div class="field"><label>Statut</label><select name="status"><option value="a_faire">À faire</option><option value="en_cours">En cours</option><option value="terminee">Terminée</option></select></div><input type="hidden" name="ordre" value="0"><button style="align-self:end">Ajouter la tâche</button></form></section><?php endif; ?>
    <section class="project-list"><h2>Tâches et sous-tâches</h2><?php if (!$taches): ?><div class="empty">Aucune tâche dans ce projet.</div><?php else: foreach ($taches as $tache): $sousTaches = afficherSousTacheByTacheIdController($db, (int) $tache['id']); ?>
        <article class="project-card"><h3><?= $e($tache['nom']) ?></h3><p class="muted"><?= $e($tache['status']) ?><?= !empty($tache['date_limite']) ? ' · échéance ' . $e(date('d/m/Y', strtotime($tache['date_limite']))) : '' ?></p><?php if (!empty($tache['description'])): ?><p><?= $e($tache['description']) ?></p><?php endif; ?>
            <ul class="task-list"><?php foreach ($sousTaches as $sousTache): ?><li><strong><?= $e($sousTache['nom']) ?></strong><?php if (!empty($sousTache['description'])): ?><small><?= $e($sousTache['description']) ?></small><?php endif; ?></li><?php endforeach; ?></ul>
            <?php if ($peutAjouterTaches): ?><form method="post" class="form-row"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="ajouter_sous_tache"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><input type="hidden" name="id_tache" value="<?= (int) $tache['id'] ?>"><div class="field"><label>Nouvelle sous-tâche</label><input name="nom" required></div><div class="field"><label>Description</label><input name="description"></div><button style="align-self:end">Ajouter</button></form><?php endif; ?>
        </article>
    <?php endforeach; endif; ?></section>
</main></div></body></html>
