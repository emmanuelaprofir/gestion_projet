<?php
session_start();
if (empty($_SESSION['id_utilisateur'])) { header('Location: login.php'); exit; }
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/ParticipantProjetController.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $db->prepare('SELECT id, id_projet, titre, chemin FROM ressource WHERE id = :id');
$stmt->execute([':id' => $id]);
$ressource = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ressource || roleParticipantProjetController($db, (int) $_SESSION['id_utilisateur'], (int) $ressource['id_projet']) === null) {
    http_response_code(404); exit('Ressource introuvable.');
}
$nomFichier = basename((string) $ressource['chemin']);
$chemin = __DIR__ . '/storage/ressources/' . $nomFichier;
if (strtolower(pathinfo($nomFichier, PATHINFO_EXTENSION)) !== 'pdf' || !is_file($chemin)) {
    http_response_code(404); exit('Fichier introuvable.');
}
$nomTelechargement = str_replace(["\r", "\n", '"'], '', basename((string) $ressource['titre']));
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($chemin));
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($nomTelechargement));
readfile($chemin);
exit;
