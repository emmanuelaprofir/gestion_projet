<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ProjetController.php';
require_once __DIR__ . '/controllers/ParticipantProjetController.php';
require_once __DIR__ . '/controllers/UtilisateurController.php';
require_once __DIR__ . '/controllers/TacheController.php';
require_once __DIR__ . '/controllers/SousTacheController.php';

$idUtilisateur = (int) $_SESSION['id_utilisateur'];
$token = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
$message = '';
$erreur = false;
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'La page a expiré. Recharge-la puis réessaie.';
        $erreur = true;
    } else {
        $action = $_POST['action'] ?? '';
        $idProjet = (int) ($_POST['id_projet'] ?? 0);
        $accessible = $idProjet > 0 && checkSiParticipantProjetExiste($db, $idUtilisateur, $idProjet);
        if ($action !== 'creer_projet' && !$accessible) {
            $message = 'Ce projet est introuvable ou tu n’en es pas membre.';
            $erreur = true;
        } else {
            switch ($action) {
                case 'creer_projet':
                    $resultat = creerProjetController($db, $idUtilisateur, trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''), $_POST['date_debut'] ?? '', $_POST['date_fin'] ?? '');
                    $message = $resultat['message']; $erreur = !$resultat['success']; break;
                case 'modifier_projet':
                    $ok = modifierProjetController($db, $idProjet, $idUtilisateur, trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''), $_POST['date_debut'] ?? '', $_POST['date_fin'] ?? '');
                    $message = $ok ? 'Projet modifié.' : 'La modification du projet a échoué.'; $erreur = !$ok; break;
                case 'supprimer_projet':
                    $resultat = supprimerProjetController($db, $idProjet, $idUtilisateur);
                    $message = $resultat['message']; $erreur = !$resultat['success']; break;
                case 'ajouter_participant':
                    $resultat = creerParticipantProjetController($db, (int) ($_POST['id_utilisateur'] ?? 0), $idProjet, $idUtilisateur, $_POST['role'] ?? 'participant');
                    $message = $resultat['message']; $erreur = !$resultat['success']; break;
                case 'ajouter_tache':
                    $resultat = creerTacheController($db, $idUtilisateur, $idProjet, trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''), $_POST['status'] ?? 'a_faire', $_POST['date_limite'] ?? '', (int) ($_POST['ordre'] ?? 0));
                    $message = $resultat['message']; $erreur = !$resultat['success']; break;
                case 'ajouter_sous_tache':
                    $idTache = (int) ($_POST['id_tache'] ?? 0);
                    $stmt = $db->prepare('SELECT 1 FROM tache_lien_projet WHERE id_tache = :id_tache AND id_projet = :id_projet');
                    $stmt->execute([':id_tache' => $idTache, ':id_projet' => $idProjet]);
                    if (!$stmt->fetchColumn()) {
                        $resultat = ['success' => false, 'message' => 'La tâche sélectionnée n’appartient pas à ce projet.'];
                    } else {
                        $resultat = creerSousTachePourTacheController($db, $idUtilisateur, $idTache, trim($_POST['nom'] ?? ''), trim($_POST['description'] ?? ''));
                    }
                    $message = $resultat['message']; $erreur = !$resultat['success']; break;
                default:
                    $message = 'Action inconnue.'; $erreur = true;
            }
        }
    }
}

$projets = afficherProjetParIdUtilisateurController($db, $idUtilisateur);
$utilisateurs = afficherTousUtilisateurController($db);
$pageActive = 'projets';
?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mes projets - Planify</title><link rel="stylesheet" href="assets/css/app-pages.css"></head>
<body><div class="app-shell"><?php require __DIR__ . '/views/layouts/sidebar.php'; ?><main class="page-main">
    <header class="page-heading"><div><h1>Mes projets</h1><p class="muted">Un aperçu de tes projets et leurs actions principales.</p></div><button type="button" onclick="document.getElementById('new-project').hidden = !document.getElementById('new-project').hidden">＋ Nouveau projet</button></header>
    <?php if ($message !== ''): ?><div class="alert<?= $erreur ? ' error' : '' ?>" role="status"><?= $e($message) ?></div><?php endif; ?>
    <section id="new-project" class="panel" hidden style="margin-bottom:20px"><h2>Nouveau projet</h2><form method="post" class="form-row"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="creer_projet"><div class="field"><label>Nom</label><input name="nom" required maxlength="255"></div><div class="field"><label>Description</label><input name="description" maxlength="255"></div><div class="field"><label>Début</label><input type="date" name="date_debut" required></div><div class="field"><label>Fin</label><input type="date" name="date_fin" required></div><button style="align-self:end">Créer</button></form></section>
    <?php if (!$projets): ?><div class="empty">Aucun projet pour le moment.</div><?php else: ?>
    <div class="project-cards">
    <?php foreach ($projets as $projet): $idProjet = (int) $projet['id']; $roleProjet = roleParticipantProjetController($db, $idUtilisateur, $idProjet); $peutGerer = $roleProjet === 'chef'; $peutAjouterTaches = in_array($roleProjet, ['chef', 'participant'], true); $membres = afficherParticipantByProjetIdController($db, $idProjet); $tachesProjet = afficherTacheByProjetIdController($db, $idProjet); ?>
        <article class="project-tile">
            <a class="tile-title" href="projet.php?id=<?= $idProjet ?>"><?= $e($projet['nom']) ?></a>
            <div class="tile-dates"><?= $e($projet['date_debut'] ? date('d/m/Y', strtotime($projet['date_debut'])) : '—') ?> → <?= $e($projet['date_fin'] ? date('d/m/Y', strtotime($projet['date_fin'])) : '—') ?></div>
            <div class="tile-dates">Ton rôle : <?= $e($roleProjet ?? 'inconnu') ?></div>
            <?php if (!empty($projet['description'])): ?><p class="tile-description"><?= $e($projet['description']) ?></p><?php endif; ?>
            <div class="tile-actions"><?php if ($peutGerer): ?>
                <form method="post" onsubmit="return confirm('Es-tu sûr·e de vouloir supprimer ce projet ? Cette action est définitive.');"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="supprimer_projet"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><button class="danger">Supprimer</button></form>
            <?php endif; ?></div>
            <?php if ($peutGerer): ?>
            <details id="edit-<?= $idProjet ?>" class="tile-form"><summary>Modifier</summary><form method="post" class="form-row"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="modifier_projet"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><div class="field"><label>Nom</label><input name="nom" value="<?= $e($projet['nom']) ?>" required></div><div class="field"><label>Description</label><input name="description" value="<?= $e($projet['description'] ?? '') ?>"></div><div class="field"><label>Début</label><input type="date" name="date_debut" value="<?= $e(substr((string) $projet['date_debut'], 0, 10)) ?>" required></div><div class="field"><label>Fin</label><input type="date" name="date_fin" value="<?= $e(substr((string) $projet['date_fin'], 0, 10)) ?>" required></div><button>Enregistrer</button></form></details>
            <details id="member-<?= $idProjet ?>" class="tile-form"><summary>Ajouter participant</summary><ul class="member-list"><?php foreach ($membres as $membre): ?><li><?= $e($membre['prenom'] . ' ' . $membre['nom']) ?> · <?= $e($membre['role'] ?? 'participant') ?></li><?php endforeach; ?></ul><form method="post"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="ajouter_participant"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><label>Utilisateur</label><select name="id_utilisateur" required><option value="">Choisir un utilisateur…</option><?php foreach ($utilisateurs as $utilisateur): if ((int) $utilisateur['id'] === $idUtilisateur || checkSiParticipantProjetExiste($db, (int) $utilisateur['id'], $idProjet)) continue; ?><option value="<?= (int) $utilisateur['id'] ?>"><?= $e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?> (<?= $e($utilisateur['email']) ?>)</option><?php endforeach; ?></select><label>Rôle</label><select name="role"><option value="participant">Participant</option><option value="visiteur">Visiteur</option><option value="chef">Chef</option></select><button style="margin-top:10px">Ajouter</button></form></details>
            <?php endif; ?>
            <?php if ($peutAjouterTaches): ?>
            <details class="tile-form"><summary>Ajouter tâche</summary><form method="post"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="ajouter_tache"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><label>Nom</label><input name="nom" required><label>Description</label><textarea name="description"></textarea><label>Échéance</label><input type="date" name="date_limite" required><label>Statut</label><select name="status"><option value="a_faire">À faire</option><option value="en_cours">En cours</option><option value="terminee">Terminée</option></select><input type="hidden" name="ordre" value="0"><button style="margin-top:10px">Ajouter tâche</button></form></details>
            <details class="tile-form"><summary>Ajouter sous-tâche liée à une tâche</summary><?php if (!$tachesProjet): ?><p class="muted">Ajoute d’abord une tâche à ce projet.</p><?php else: ?><form method="post"><input type="hidden" name="csrf_token" value="<?= $e($token) ?>"><input type="hidden" name="action" value="ajouter_sous_tache"><input type="hidden" name="id_projet" value="<?= $idProjet ?>"><label>Tâche associée</label><select name="id_tache" required><option value="">Choisir une tâche…</option><?php foreach ($tachesProjet as $tache): ?><option value="<?= (int) $tache['id'] ?>"><?= $e($tache['nom']) ?></option><?php endforeach; ?></select><label>Nom de la sous-tâche</label><input name="nom" required><label>Description</label><textarea name="description"></textarea><button style="margin-top:10px">Ajouter sous-tâche</button></form><?php endif; ?></details>
            <?php endif; ?>
        </article>
    <?php endforeach; ?></div><?php endif; ?>
</main></div></body></html>
