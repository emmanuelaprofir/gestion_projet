<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ProjetController.php';
require_once __DIR__ . '/controllers/CommentaireController.php';

$idUtilisateur = (int) $_SESSION['id_utilisateur'];
$projets = afficherProjetParIdUtilisateurController($db, $idUtilisateur);
$idProjet = (int) ($_GET['projet'] ?? $_POST['id_projet'] ?? 0);
$token = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$messageErreur = '';
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$projetActif = null;
foreach ($projets as $projet) if ((int) $projet['id'] === $idProjet) { $projetActif = $projet; break; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $projetActif !== null) {
    if (!hash_equals($token, (string) ($_POST['csrf_token'] ?? ''))) {
        $messageErreur = 'La page a expiré. Recharge-la puis réessaie.';
    } else {
        $resultat = envoyerMessageChatController($db, $idProjet, $idUtilisateur, $_POST['contenu'] ?? '');
        if ($resultat['success']) { header('Location: chat.php?projet=' . $idProjet . '#messages'); exit; }
        $messageErreur = $resultat['message'];
    }
}
$messages = $projetActif ? afficherMessagesChatController($db, $idProjet, $idUtilisateur) : [];
$pageActive = 'chat';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Chat - Planify</title><link rel="stylesheet" href="assets/css/app-pages.css"><style>
.chat-panel{display:flex;flex-direction:column;height:min(70vh,720px);min-height:420px;padding:0;overflow:hidden}.chat-title{padding:18px 22px;border-bottom:1px solid #ececf2}.chat-messages{flex:1;overflow:auto;padding:20px}.chat-message{max-width:80%;margin:0 0 14px;padding:12px 14px;border-radius:12px;background:#f0efff;overflow-wrap:anywhere}.chat-message.mine{margin-left:auto;background:#e8f7ed}.chat-message header{display:flex;justify-content:space-between;gap:15px;margin-bottom:6px;font-size:12px}.chat-message time{color:#777b8b}.chat-message p{margin:0;white-space:pre-wrap}.chat-compose{display:flex;gap:10px;padding:15px 20px;border-top:1px solid #ececf2}.chat-compose textarea{min-height:44px;max-height:120px}.chat-compose button{align-self:end}
</style></head>
<body><div class="app-shell"><?php require __DIR__ . '/views/layouts/sidebar.php'; ?><main class="page-main">
    <header class="page-heading"><div><h1>Chat</h1><p class="muted">Choisis un projet pour ouvrir sa conversation.</p></div></header>
    <form method="get" class="panel form-row" style="margin-bottom:18px"><div class="field"><label for="projet">Projet</label><select id="projet" name="projet" required onchange="this.form.submit()"><option value="">Choisir un projet…</option><?php foreach ($projets as $projet): ?><option value="<?= (int) $projet['id'] ?>" <?= (int) $projet['id'] === $idProjet ? 'selected' : '' ?>><?= $e($projet['nom']) ?></option><?php endforeach; ?></select></div><button style="align-self:end">Ouvrir le chat</button></form>
    <?php if ($messageErreur !== ''): ?><div class="alert error" role="alert"><?= $e($messageErreur) ?></div><?php endif; ?>
    <?php if ($projetActif): ?><section class="panel chat-panel"><div class="chat-title"><strong><?= $e($projetActif['nom']) ?></strong></div><div class="chat-messages" id="messages"><?php if (!$messages): ?><p class="muted" id="empty-chat">Aucun message. Lance la conversation.</p><?php endif; ?><?php foreach ($messages as $msg): ?><article class="chat-message<?= (int) $msg['id_utilisateur'] === $idUtilisateur ? ' mine' : '' ?>" data-message-id="<?= (int) $msg['id'] ?>"><header><strong><?= $e($msg['prenom'] . ' ' . $msg['nom']) ?></strong><time><?= $e(date('d/m/Y H:i', strtotime($msg['date']))) ?></time></header><p><?= $e($msg['contenu']) ?></p></article><?php endforeach; ?></div><p id="chat-status" class="muted" role="status" aria-live="polite"></p><form id="chat-form" class="chat-compose" data-project-id="<?= $idProjet ?>" data-user-id="<?= $idUtilisateur ?>" data-csrf-token="<?= $e($token) ?>"><textarea id="chat-input" maxlength="255" placeholder="Écrire un message…" required></textarea><button id="send-button">Envoyer</button></form></section>
    <script src="assets/js/chat.js" defer></script>
    <?php elseif (!$projets): ?><div class="empty">Tu dois rejoindre un projet pour accéder à son chat.</div><?php endif; ?>
</main></div></body></html>
