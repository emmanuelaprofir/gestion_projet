<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['id_utilisateur'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Connexion requise.']);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/controllers/CommentaireController.php';
require_once __DIR__ . '/controllers/ParticipantProjetController.php';

$idUtilisateur = (int) $_SESSION['id_utilisateur'];
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $idProjet = (int) ($_GET['projet'] ?? 0);
        $apresId = (int) ($_GET['apres'] ?? 0);
        if (roleParticipantProjetController($db, $idUtilisateur, $idProjet) === null) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Accès refusé.']);
            exit;
        }
        echo json_encode([
            'success' => true,
            'messages' => afficherMessagesChatController($db, $idProjet, $idUtilisateur, $apresId)
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($method === 'POST') {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Jeton de sécurité invalide.']);
            exit;
        }
        $donnees = json_decode(file_get_contents('php://input'), true);
        $idProjet = (int) ($donnees['projet'] ?? 0);
        $resultat = envoyerMessageChatController($db, $idProjet, $idUtilisateur, (string) ($donnees['contenu'] ?? ''));
        if (!$resultat['success']) http_response_code(422);
        echo json_encode($resultat, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée.']);
} catch (Throwable $exception) {
    error_log('API chat : ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur du chat.']);
}
