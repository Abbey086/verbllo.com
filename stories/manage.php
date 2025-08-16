<?php
require_once '../config/config.php';
require_once '../classes/User.php';
require_once '../classes/Story.php';

$user = new User();
$story = new Story();

// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$currentUser = $user->getCurrentUser();
$stories = $story->getUserStories($currentUser['id']);
$success = '';

if (isset($_GET['created'])) {
    $success = 'Story created successfully! You can now add chapters.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Stories - <?php echo APP_NAME; ?></title>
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
                    <a href="../index.php" class="text-2xl font-bold text-primary">Wrimo</a>
                </div>
                <div class="flex items-center gap-4">
                    <a href="../dashboard.php" class="text-secondary hover:text-primary transition-colors">Dashboard</a>
                    <a href="create.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">New Story</a>
                    <span class="text-secondary"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-foreground">My Stories</h1>
            <p class="text-secondary mt-2">Manage your creative works and track their progress.</p>
        </div>

        <?php if ($success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($stories)): ?>
            <div class="text-center py-12">
                <div class="text-6xl text-gray-300 mb-4">📚</div>
                <h3 class="text-xl font-semibold text-foreground mb-2">No stories yet</h3>
                <p class="text-secondary mb-6">Start your writing journey by creating your first story.</p>
                <a href="create.php" class="bg-primary text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition-colors">
                    Create Your First Story
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($stories as $s): ?>
                    <div class="bg-white rounded-lg shadow-md p-6 border hover:shadow-lg transition-shadow">
                        <div class="flex justify-between items-start mb-3">
                            <h3 class="text-xl font-semibold text-foreground line-clamp-2">
                                <?php echo htmlspecialchars($s['title']); ?>
                            </h3>
                            <span class="px-2 py-1 text-xs rounded-full <?php 
                                echo $s['status'] === 'published' ? 'bg-green-100 text-green-800' : 
                                    ($s['status'] === 'draft' ? 'bg-yellow-100 text-yellow-800' : 'bg-blue-100 text-blue-800'); 
                            ?>">
                                <?php echo ucfirst($s['status']); ?>
                            </span>
                        </div>
                        
                        <p class="text-secondary text-sm mb-3 line-clamp-3">
                            <?php echo htmlspecialchars($s['description']); ?>
                        </p>
                        
                        <div class="flex items-center justify-between text-sm text-secondary mb-4">
                            <span><?php echo $s['genre']; ?></span>
                            <span><?php echo $s['chapter_count']; ?> chapters</span>
                        </div>
                        
                        <div class="flex items-center justify-between text-sm text-secondary mb-4">
                            <span>❤️ <?php echo $s['like_count'] ?? 0; ?></span>
                            <span>👁️ <?php echo $s['view_count'] ?? 0; ?></span>
                            <span><?php echo date('M j, Y', strtotime($s['updated_at'])); ?></span>
                        </div>
                        
                        <div class="flex gap-2">
                            <a href="edit.php?id=<?php echo $s['id']; ?>" 
                               class="flex-1 text-center bg-gray-100 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-200 transition-colors text-sm">
                                Edit
                            </a>
                            <a href="chapters.php?story_id=<?php echo $s['id']; ?>" 
                               class="flex-1 text-center bg-primary text-white px-3 py-2 rounded-lg hover:bg-blue-700 transition-colors text-sm">
                                Chapters
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
