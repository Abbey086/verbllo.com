<?php
require_once 'config/database.php';

class Story {
    private $conn;
    private $stories_table = 'stories';
    private $chapters_table = 'chapters';

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function createStory($user_id, $title, $description, $genre, $tags = []) {
        $query = "INSERT INTO " . $this->stories_table . " (user_id, title, description, genre, tags, status) 
                  VALUES (:user_id, :title, :description, :genre, :tags, 'draft')";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':genre', $genre);
        $stmt->bindParam(':tags', json_encode($tags));

        if ($stmt->execute()) {
            return ['success' => true, 'story_id' => $this->conn->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Failed to create story'];
    }

    public function getUserStories($user_id) {
        $query = "SELECT s.*, 
                         COUNT(c.id) as chapter_count,
                         COUNT(l.id) as like_count,
                         SUM(sv.id) as view_count
                  FROM " . $this->stories_table . " s
                  LEFT JOIN " . $this->chapters_table . " c ON s.id = c.story_id
                  LEFT JOIN likes l ON s.id = l.story_id
                  LEFT JOIN story_views sv ON s.id = sv.story_id
                  WHERE s.user_id = :user_id
                  GROUP BY s.id
                  ORDER BY s.updated_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function getStoryById($story_id, $user_id = null) {
        $query = "SELECT s.*, u.username as author_name
                  FROM " . $this->stories_table . " s
                  JOIN users u ON s.user_id = u.id
                  WHERE s.id = :story_id";
        
        if ($user_id) {
            $query .= " AND s.user_id = :user_id";
        }
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        if ($user_id) {
            $stmt->bindParam(':user_id', $user_id);
        }
        $stmt->execute();
        
        return $stmt->fetch();
    }

    public function updateStory($story_id, $user_id, $title, $description, $genre, $tags = [], $status = null) {
        $query = "UPDATE " . $this->stories_table . " 
                  SET title = :title, description = :description, genre = :genre, tags = :tags";
        
        if ($status) {
            $query .= ", status = :status";
        }
        
        $query .= " WHERE id = :story_id AND user_id = :user_id";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':genre', $genre);
        $stmt->bindParam(':tags', json_encode($tags));
        
        if ($status) {
            $stmt->bindParam(':status', $status);
        }

        if ($stmt->execute()) {
            return ['success' => true];
        }
        return ['success' => false, 'message' => 'Failed to update story'];
    }

    public function deleteStory($story_id, $user_id) {
        $query = "DELETE FROM " . $this->stories_table . " WHERE id = :story_id AND user_id = :user_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            return ['success' => true];
        }
        return ['success' => false, 'message' => 'Failed to delete story'];
    }

    public function addChapter($story_id, $user_id, $title, $content) {
        // First verify the story belongs to the user
        $story = $this->getStoryById($story_id, $user_id);
        if (!$story) {
            return ['success' => false, 'message' => 'Story not found or access denied'];
        }

        // Get next chapter number
        $query = "SELECT MAX(chapter_number) as max_chapter FROM " . $this->chapters_table . " WHERE story_id = :story_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->execute();
        $result = $stmt->fetch();
        $chapter_number = ($result['max_chapter'] ?? 0) + 1;

        // Calculate word count
        $word_count = str_word_count(strip_tags($content));

        // Insert chapter
        $query = "INSERT INTO " . $this->chapters_table . " (story_id, title, content, chapter_number, word_count) 
                  VALUES (:story_id, :title, :content, :chapter_number, :word_count)";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':content', $content);
        $stmt->bindParam(':chapter_number', $chapter_number);
        $stmt->bindParam(':word_count', $word_count);

        if ($stmt->execute()) {
            return ['success' => true, 'chapter_id' => $this->conn->lastInsertId()];
        }
        return ['success' => false, 'message' => 'Failed to add chapter'];
    }

    public function getStoryChapters($story_id) {
        $query = "SELECT * FROM " . $this->chapters_table . " 
                  WHERE story_id = :story_id 
                  ORDER BY chapter_number ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':story_id', $story_id);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    public function publishStory($story_id, $user_id) {
        return $this->updateStory($story_id, $user_id, null, null, null, [], 'published');
    }

    public function getPublishedStories($limit = 20, $offset = 0, $genre = null) {
        $query = "SELECT s.*, u.username as author_name,
                         COUNT(DISTINCT c.id) as chapter_count,
                         COUNT(DISTINCT l.id) as like_count,
                         COUNT(DISTINCT sv.id) as view_count
                  FROM " . $this->stories_table . " s
                  JOIN users u ON s.user_id = u.id
                  LEFT JOIN " . $this->chapters_table . " c ON s.id = c.story_id
                  LEFT JOIN likes l ON s.id = l.story_id
                  LEFT JOIN story_views sv ON s.id = sv.story_id
                  WHERE s.status = 'published'";
        
        if ($genre) {
            $query .= " AND s.genre = :genre";
        }
        
        $query .= " GROUP BY s.id ORDER BY s.updated_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        
        if ($genre) {
            $stmt->bindParam(':genre', $genre);
        }
        
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>
