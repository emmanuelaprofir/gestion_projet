<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/HistoriqueController.php';

$historique = chargerHistoriqueController($db, (int) $_SESSION['id_utilisateur']);
$pageActive = 'historique';
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Historique - Planify</title><link rel="stylesheet" href="assets/css/app-pages.css"></head>
<body><div class="app-shell"><?php require __DIR__ . '/views/layouts/sidebar.php'; ?><main class="page-main">
    <header class="page-heading"><div><h1>Historique</h1><p class="muted">Les actions sont affichées selon ton rôle dans chaque projet.</p></div></header>

    <?php foreach ($historique['projets'] as $groupe): ?>
        <section class="history-project">
            <header><h2><?= $e($groupe['projet']['nom']) ?></h2><span class="history-role"><?= $e($groupe['role']) ?></span></header>
            <?php if (!$groupe['logs']): ?><p class="muted">Aucun log pour ce projet.</p><?php else: ?>
                <ul class="history-list">
                    <?php foreach ($groupe['logs'] as $log): ?><li><time><?= $e(date('d/m/Y H:i', strtotime($log['date']))) ?></time><span><?= $e($log['description']) ?></span></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <section class="history-project">
        <header><h2>Mes actions personnelles</h2><span class="history-role">Logs créés par toi</span></header>
        <?php if (!$historique['actions_personnelles']): ?><p class="muted">Aucune action personnelle à afficher.</p><?php else: ?>
            <ul class="history-list">
                <?php foreach ($historique['actions_personnelles'] as $action): $log = $action['log']; ?><li><time><?= $e(date('d/m/Y H:i', strtotime($log['date']))) ?></time><span><?php if ($action['projet_nom']): ?><strong><?= $e($action['projet_nom']) ?> · </strong><?php endif; ?><?= $e($log['description']) ?></span></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main></div></body></html>
