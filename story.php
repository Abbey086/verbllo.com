<?php
require_once 'config/config.php';
require_once 'classes/User.php';
require_once 'classes/Story.php';
require_once 'classes/Interaction.php';

$user = new User();
$storyClass = new Story();
$interaction = new Interaction();

$isLoggedIn = $user->isLoggedIn();
$currentUser = $isLoggedIn ? $user->getCurrentUser() : null;

$story_id = $_GET['id'] ?? 0;
$story = $storyClass->getStoryById($story_id);

if (!$story || $story['status'] !== 'published') {
    header('Location: browse.php');
    exit();
}

// Get chapters
$chapters = $storyClass->getStoryChapters($story_id);

// Get interaction data
$likeCount = $interaction->getStoryLikeCount($story_id);
$isLiked = $isLoggedIn ? $interaction->isStoryLiked($currentUser['id'], $story_id) : false;
$isFollowing = $isLoggedIn ? $interaction->isUserFollowed($currentUser['id'], $story['user_id']) : false;
$commentCount = $interaction->getCommentCount($story_id);
$comments = $interaction->getStoryComments($story_id);

// Record view (simple implementation)
if ($story_id) {
    $db = new Database();
    $conn = $db->getConnection();
    $stmt = $conn->prepare("INSERT INTO story_views (story_id, user_id, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$story_id, $currentUser['id'] ?? null, $_SERVER['REMOTE_ADDR']]);
}

// Get view count
$viewQuery = "SELECT COUNT(*) as count FROM story_views WHERE story_id = ?";
$stmt = $conn->prepare($viewQuery);
$stmt->execute([$story_id]);
$viewCount = $stmt->fetch()['count'] ?? 0;

// Parse tags
$tags = json_decode($story['tags'] ?? '[]', true) ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($story['title']); ?> - <?php echo APP_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#1e40af',
                        secondary: '#64748b',
                        accent: '#f59e0b',
                        background: '#ffffff',
                        foreground: '#1f2937'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <a href="index.php" class="text-2xl font-bold text-primary">Wrimo</a>
                </div>
                <div class="flex items-center gap-4">
                    <a href="browse.php" class="text-secondary hover:text-primary transition-colors">Browse</a>
                    <?php if ($isLoggedIn): ?>
                        <a href="stories/create.php" class="text-secondary hover:text-primary transition-colors">Write</a>
                        <div class="relative group">
                            <button class="flex items-center gap-2 text-secondary hover:text-primary transition-colors">
                                <span><?php echo htmlspecialchars($currentUser['username']); ?></span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all">
                                <a href="dashboard.php" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">Dashboard</a>
                                <a href="stories/manage.php" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">My Stories</a>
                                <hr class="my-1">
                                <a href="auth/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-50">Sign Out</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="auth/login.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Sign In
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Breadcrumb -->
        <div class="flex items-center gap-2 text-sm text-secondary mb-6">
            <a href="browse.php" class="hover:text-primary">Browse</a>
            <span>→</span>
            <span><?php echo htmlspecialchars($story['title']); ?></span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Story Info -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-md border p-8">
                    <h1 class="text-3xl font-bold text-foreground mb-4">
                        <?php echo htmlspecialchars($story['title']); ?>
                    </h1>
                    
                    <div class="flex items-center gap-4 text-secondary mb-6">
                        <span>by <a href="author.php?id=<?php echo $story['user_id']; ?>" class="text-primary hover:underline">
                            <?php echo htmlspecialchars($story['author_name']); ?>
                        </a></span>
                        <span>•</span>
                        <span><?php echo date('M j, Y', strtotime($story['created_at'])); ?></span>
                        <span>•</span>
                        <span><?php echo count($chapters); ?> chapters</span>
                    </div>

                    <div class="flex flex-wrap gap-2 mb-6">
                        <span class="bg-primary text-white px-3 py-1 rounded-full text-sm">
                            <?php echo $story['genre']; ?>
                        </span>
                        <?php foreach ($tags as $tag): ?>
                            <span class="bg-gray-100 text-gray-700 px-3 py-1 rounded-full text-sm">
                                <?php echo htmlspecialchars($tag); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <div class="prose max-w-none mb-8">
                        <p class="text-foreground leading-relaxed">
                            <?php echo nl2br(htmlspecialchars($story['description'])); ?>
                        </p>
                    </div>

                    <?php if (!empty($chapters)): ?>
                        <div class="border-t pt-6">
                            <h2 class="text-xl font-semibold mb-4">Start Reading</h2>
                            <a href="read.php?story_id=<?php echo $story['id']; ?>&chapter=1" 
                               class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors inline-block">
                                Read Chapter 1: <?php echo htmlspecialchars($chapters[0]['title']); ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Comments Section -->
                <div class="bg-white rounded-lg shadow-md border p-6 mt-6">
                    <h3 class="text-xl font-semibold mb-4">Comments (<?php echo $commentCount; ?>)</h3>
                    
                    <?php if ($isLoggedIn): ?>
                        <!-- Add Comment Form -->
                        <form id="comment-form" class="mb-6">
                            <textarea 
                                id="comment-content" 
                                placeholder="Share your thoughts about this story..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                                rows="3"
                            ></textarea>
                            <div class="flex justify-end mt-2">
                                <button type="submit" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                    Post Comment
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="bg-gray-50 rounded-lg p-4 mb-6 text-center">
                            <p class="text-secondary mb-2">Sign in to leave a comment</p>
                            <a href="auth/login.php" class="text-primary hover:underline">Sign In</a>
                        </div>
                    <?php endif; ?>

                    <!-- Comments List -->
                    <div id="comments-list" class="space-y-4">
                        <?php if (empty($comments)): ?>
                            <p class="text-secondary text-center py-4">No comments yet. Be the first to share your thoughts!</p>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="border-b pb-4 last:border-b-0">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="font-medium text-foreground"><?php echo htmlspecialchars($comment['username']); ?></span>
                                        <span class="text-sm text-secondary"><?php echo date('M j, Y \a\t g:i A', strtotime($comment['created_at'])); ?></span>
                                    </div>
                                    <p class="text-foreground"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Story Stats -->
                <div class="bg-white rounded-lg shadow-md border p-6">
                    <h3 class="font-semibold text-foreground mb-4">Story Stats</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-secondary">Chapters</span>
                            <span class="font-medium"><?php echo count($chapters); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-secondary">Likes</span>
                            <span class="font-medium" id="like-count"><?php echo $likeCount; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-secondary">Views</span>
                            <span class="font-medium"><?php echo $viewCount; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-secondary">Comments</span>
                            <span class="font-medium" id="comment-count"><?php echo $commentCount; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-secondary">Status</span>
                            <span class="font-medium text-green-600">Published</span>
                        </div>
                    </div>
                </div>

                <!-- Chapter List -->
                <?php if (!empty($chapters)): ?>
                    <div class="bg-white rounded-lg shadow-md border p-6">
                        <h3 class="font-semibold text-foreground mb-4">Chapters</h3>
                        <div class="space-y-2 max-h-64 overflow-y-auto">
                            <?php foreach ($chapters as $chapter): ?>
                                <a href="read.php?story_id=<?php echo $story['id']; ?>&chapter=<?php echo $chapter['chapter_number']; ?>" 
                                   class="block p-3 rounded-lg hover:bg-gray-50 transition-colors">
                                    <div class="font-medium text-sm text-foreground">
                                        Chapter <?php echo $chapter['chapter_number']; ?>
                                    </div>
                                    <div class="text-sm text-secondary line-clamp-1">
                                        <?php echo htmlspecialchars($chapter['title']); ?>
                                    </div>
                                    <div class="text-xs text-secondary mt-1">
                                        <?php echo number_format($chapter['word_count']); ?> words
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Actions -->
                <div class="bg-white rounded-lg shadow-md border p-6">
                    <h3 class="font-semibold text-foreground mb-4">Actions</h3>
                    <div class="space-y-3">
                        <?php if ($isLoggedIn): ?>
                            <!-- Added functional like button -->
                            <button id="like-btn" onclick="toggleLike()" 
                                    class="w-full px-4 py-2 rounded-lg transition-colors <?php echo $isLiked ? 'bg-red-100 text-red-600' : 'bg-red-50 text-red-600 hover:bg-red-100'; ?>">
                                <?php echo $isLiked ? '❤️ Liked' : '🤍 Like Story'; ?>
                            </button>
                            
                            <!-- Added functional follow button -->
                            <?php if ($currentUser['id'] != $story['user_id']): ?>
                                <button id="follow-btn" onclick="toggleFollow()" 
                                        class="w-full px-4 py-2 rounded-lg transition-colors <?php echo $isFollowing ? 'bg-yellow-100 text-yellow-600' : 'bg-yellow-50 text-yellow-600 hover:bg-yellow-100'; ?>">
                                    <?php echo $isFollowing ? '⭐ Following' : '⭐ Follow Author'; ?>
                                </button>
                            <?php endif; ?>
                            
                            <button class="w-full bg-blue-50 text-blue-600 px-4 py-2 rounded-lg hover:bg-blue-100 transition-colors">
                                📚 Add to Library
                            </button>
                        <?php else: ?>
                            <p class="text-sm text-secondary mb-3">Sign in to like, save, and follow authors</p>
                            <a href="auth/login.php" class="block w-full text-center bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                                Sign In
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        const storyId = <?php echo $story_id; ?>;
        const userId = <?php echo $story['user_id']; ?>;
        let isLiked = <?php echo $isLiked ? 'true' : 'false'; ?>;
        let isFollowing = <?php echo $isFollowing ? 'true' : 'false'; ?>;

        async function toggleLike() {
            const action = isLiked ? 'unlike_story' : 'like_story';
            
            try {
                const response = await fetch('api/interactions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: action,
                        story_id: storyId
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    isLiked = !isLiked;
                    const likeBtn = document.getElementById('like-btn');
                    const likeCount = document.getElementById('like-count');
                    
                    if (isLiked) {
                        likeBtn.textContent = '❤️ Liked';
                        likeBtn.className = 'w-full bg-red-100 text-red-600 px-4 py-2 rounded-lg transition-colors';
                        likeCount.textContent = parseInt(likeCount.textContent) + 1;
                    } else {
                        likeBtn.textContent = '🤍 Like Story';
                        likeBtn.className = 'w-full bg-red-50 text-red-600 hover:bg-red-100 px-4 py-2 rounded-lg transition-colors';
                        likeCount.textContent = parseInt(likeCount.textContent) - 1;
                    }
                }
            } catch (error) {
                console.error('Error toggling like:', error);
            }
        }

        async function toggleFollow() {
            const action = isFollowing ? 'unfollow_user' : 'follow_user';
            
            try {
                const response = await fetch('api/interactions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: action,
                        user_id: userId
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    isFollowing = !isFollowing;
                    const followBtn = document.getElementById('follow-btn');
                    
                    if (isFollowing) {
                        followBtn.textContent = '⭐ Following';
                        followBtn.className = 'w-full bg-yellow-100 text-yellow-600 px-4 py-2 rounded-lg transition-colors';
                    } else {
                        followBtn.textContent = '⭐ Follow Author';
                        followBtn.className = 'w-full bg-yellow-50 text-yellow-600 hover:bg-yellow-100 px-4 py-2 rounded-lg transition-colors';
                    }
                }
            } catch (error) {
                console.error('Error toggling follow:', error);
            }
        }

        // Comment form submission
        document.getElementById('comment-form')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const content = document.getElementById('comment-content').value.trim();
            if (!content) return;
            
            try {
                const response = await fetch('api/interactions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'add_comment',
                        story_id: storyId,
                        content: content
                    })
                });

                const result = await response.json();
                
                if (result.success) {
                    // Reload page to show new comment
                    location.reload();
                }
            } catch (error) {
                console.error('Error adding comment:', error);
            }
        });
    </script>
</body>
</html>
