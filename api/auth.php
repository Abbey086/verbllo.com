<?php
require_once '../config/config.php';
require_once '../classes/User.php';

// Set JSON header
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$user = new User();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'login':
                $username = $input['username'] ?? '';
                $password = $input['password'] ?? '';
                echo json_encode($user->login($username, $password));
                break;
                
            case 'register':
                $username = $input['username'] ?? '';
                $email = $input['email'] ?? '';
                $password = $input['password'] ?? '';
                echo json_encode($user->register($username, $email, $password));
                break;
                
            case 'logout':
                echo json_encode($user->logout());
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Invalid action']);
                break;
        }
        break;
        
    case 'GET':
        if ($user->isLoggedIn()) {
            echo json_encode(['success' => true, 'user' => $user->getCurrentUser()]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
?>
