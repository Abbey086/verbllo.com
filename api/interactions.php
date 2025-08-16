<?php
require_once '../config/config.php';
require_once '../classes/User.php';
require_once '../classes/Interaction.php';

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
$interaction = new Interaction();

// Check if user is logged in
if (!$user->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required']);
    exit();
}

$currentUser = $user->getCurrentUser();
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($method) {
    case 'POST':
        $action = $input['action'] ?? '';
        
        switch ($action) {
            case 'like_story':
                $story_id = $input['story_id'] ?? 0;
                echo json_encode($interaction->likeStory($currentUser['id'], $story_id));
                break;
                
            case 'unlike_story':
                $story_id = $input['story_id'] ?? 0;
                echo json_encode($interaction->unlikeStory($currentUser['id'], $story_id));
                break;
                
            case 'follow_user':
                $following_id = $input['user_id'] ?? 0;
                echo json_encode($interaction->followUser($currentUser['id'], $following_id));
                break;
                
            case 'unfollow_user':
                $following_id = $input['user_id'] ?? 0;
                echo json_encode($interaction->unfollowUser($currentUser['id'], $following_id));
                break;
                
            case 'add_comment':
                $story_id = $input['story_id'] ?? 0;
                $chapter_id = $input['chapter_id'] ?? null;
                $content = trim($input['content'] ?? '');
                
                if (empty($content)) {
                    echo json_encode(['success' => false, 'message' => 'Comment cannot be empty']);
                } else {
                    echo json_encode($interaction->addComment($currentUser['id'], $story_id, $chapter_id, $content));
                }
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Invalid action']);
                break;
        }
        break;
        
    case 'GET':
        $action = $_GET['action'] ?? '';
        
        switch ($action) {
            case 'story_stats':
                $story_id = $_GET['story_id'] ?? 0;
                $stats = [
                    'likes' => $interaction->getStoryLikeCount($story_id),
                    'is_liked' => $interaction->isStoryLiked($currentUser['id'], $story_id),
                    'comments' => $interaction->getCommentCount($story_id)
                ];
                echo json_encode($stats);
                break;
                
            case 'comments':
                $story_id = $_GET['story_id'] ?? 0;
                $chapter_id = $_GET['chapter_id'] ?? null;
                $comments = $interaction->getStoryComments($story_id, $chapter_id);
                echo json_encode($comments);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Invalid action']);
                break;
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
        break;
}
?>
