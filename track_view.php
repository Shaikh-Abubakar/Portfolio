<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

header('Content-Type: application/json');

// State-changing endpoint: POST only, so crawlers, link prefetchers and
// pasted URLs can't inflate view/like counts with a plain GET.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false]);
    exit;
}


$projectId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Confirm the project actually exists and is published before logging
// anything — never trust an id straight from the query string.
$stmt = $pdo->prepare("SELECT id FROM projects WHERE id = :id AND published = 1 LIMIT 1");
$stmt->bindValue(':id', $projectId, PDO::PARAM_INT);
$stmt->execute();

if (!$stmt->fetchColumn()) {
    http_response_code(404);
    echo json_encode(['success' => false]);
    exit;
}

logProjectView($pdo, $projectId, getVisitorIpHash());

echo json_encode(['success' => true]);
