<?php
require_once 'config/database.php';

class Interaction {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // Like functionality
    public function likeStory($user_id, $story_id) {
        // Check if already liked
        $query = "SELECT id FROM likes WHERE user_id = :user_id AND story_id = :story_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Already liked'];
        }

        // Add like
        $query = "INSERT INTO likes (user_id, story_id) VALUES (:user_id, :story_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':story_id', $story_id);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Story liked'];
        }
        return ['success' => false, 'message' => 'Failed to like story'];
    }

    public function unlikeStory($user_id, $story_id) {
        $query = "DELETE FROM likes WHERE user_id = :user_id AND story_id = :story_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':story_id', $story_id);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Story unliked'];
        }
        return ['success' => false, 'message' => 'Failed to unlike story'];
    }

    public function isStoryLiked($user_id, $story_id) {
        if (!$user_id) return false;
        
        $query = "SELECT id FROM likes WHERE user_id = :user_id AND story_id = :story_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function getStoryLikeCount($story_id) {
        $query = "SELECT COUNT(*) as count FROM likes WHERE story_id = :story_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }

    // Follow functionality
    public function followUser($follower_id, $following_id) {
        if ($follower_id == $following_id) {
            return ['success' => false, 'message' => 'Cannot follow yourself'];
        }

        // Check if already following
        $query = "SELECT id FROM follows WHERE follower_id = :follower_id AND following_id = :following_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':follower_id', $follower_id);
        $stmt->bindParam(':following_id', $following_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Already following'];
        }

        // Add follow
        $query = "INSERT INTO follows (follower_id, following_id) VALUES (:follower_id, :following_id)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':follower_id', $follower_id);
        $stmt->bindParam(':following_id', $following_id);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'User followed'];
        }
        return ['success' => false, 'message' => 'Failed to follow user'];
    }

    public function unfollowUser($follower_id, $following_id) {
        $query = "DELETE FROM follows WHERE follower_id = :follower_id AND following_id = :following_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':follower_id', $follower_id);
        $stmt->bindParam(':following_id', $following_id);

        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'User unfollowed'];
        }
        return ['success' => false, 'message' => 'Failed to unfollow user'];
    }

    public function isUserFollowed($follower_id, $following_id) {
        if (!$follower_id) return false;
        
        $query = "SELECT id FROM follows WHERE follower_id = :follower_id AND following_id = :following_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':follower_id', $follower_id);
        $stmt->bindParam(':following_id', $following_id);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    // Comment functionality
    public function addComment($user_id, $story_id, $chapter_id, $content) {
        $query = "INSERT INTO comments (user_id, story_id, chapter_id, content) VALUES (:user_id, :story_id, :chapter_id, :content)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->bindParam(':chapter_id', $chapter_id);
        $stmt->bindParam(':content', $content);

        if ($stmt->execute()) {
            return ['success' => true, 'comment_id' => $this->conn->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Failed to add comment'];
    }

    public function getStoryComments($story_id, $chapter_id = null) {
        $query = "SELECT c.*, u.username 
                  FROM comments c 
                  JOIN users u ON c.user_id = u.id 
                  WHERE c.story_id = :story_id";
        
        if ($chapter_id) {
            $query .= " AND c.chapter_id = :chapter_id";
        } else {
            $query .= " AND c.chapter_id IS NULL";
        }
        
        $query .= " ORDER BY c.created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        if ($chapter_id) {
            $stmt->bindParam(':chapter_id', $chapter_id);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getCommentCount($story_id, $chapter_id = null) {
        $query = "SELECT COUNT(*) as count FROM comments WHERE story_id = :story_id";
        
        if ($chapter_id) {
            $query .= " AND chapter_id = :chapter_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        if ($chapter_id) {
            $stmt->bindParam(':chapter_id', $chapter_id);
        }
        $stmt->execute();
        
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
}
?>
