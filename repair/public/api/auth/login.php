<?php
/**
 * Login API Endpoint
 */

require_once __DIR__ . '/../../bootstrap.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$controller = new AuthController();
echo $controller->login();
?>
