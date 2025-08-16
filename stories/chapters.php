<?php
require_once '../config/config.php';
require_once '../classes/User.php';
require_once '../classes/Story.php';

$user = new User();
$storyClass = new Story();

// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: ../auth/login.php');
    exit();
}

$currentUser = $user->getCurrentUser();
$story_id = $_GET['story_id'] ?? 0;

// Get story details
$story = $storyClass->getStoryById($story_id, $currentUser['id']);
if (!$story) {
    header('Location: manage.php');
    exit();
}

// Get chapters
$chapters = $storyClass->getStoryChapters($story_id);

$error = '';
$success = '';

// Handle chapter creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chapter_title = trim($_POST['chapter_title'] ?? '');
    $chapter_content = trim($_POST['chapter_content'] ?? '');

    if (empty($chapter_title) || empty($chapter_content)) {
        $error = 'Please fill in both title and content';
    } else {
        $result = $storyClass->addChapter($story_id, $currentUser['id'], $chapter_title, $chapter_content);
        if ($result['success']) {
            $success = 'Chapter added successfully!';
            // Refresh chapters
            $chapters = $storyClass->getStoryChapters($story_id);
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($story['title']); ?> - Chapters</title>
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
                    <a href="manage.php" class="text-secondary hover:text-primary transition-colors">My Stories</a>
                    <span class="text-secondary"><?php echo htmlspecialchars($currentUser['username']); ?></span>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <div class="flex items-center gap-2 text-sm text-secondary mb-2">
                <a href="manage.php" class="hover:text-primary">My Stories</a>
                <span>→</span>
                <span><?php echo htmlspecialchars($story['title']); ?></span>
            </div>
            <h1 class="text-3xl font-bold text-foreground"><?php echo htmlspecialchars($story['title']); ?></h1>
            <p class="text-secondary mt-2">Manage chapters for your story</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Chapters List -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-lg shadow-md border">
                    <div class="p-6 border-b">
                        <h2 class="text-xl font-semibold">Chapters (<?php echo count($chapters); ?>)</h2>
                    </div>
                    
                    <?php if (empty($chapters)): ?>
                        <div class="p-6 text-center">
                            <div class="text-4xl text-gray-300 mb-4">📝</div>
                            <p class="text-secondary">No chapters yet. Add your first chapter to get started!</p>
                        </div>
                    <?php else: ?>
                        <div class="divide-y">
                            <?php foreach ($chapters as $chapter): ?>
                                <div class="p-6 hover:bg-gray-50">
                                    <div class="flex justify-between items-start">
                                        <div class="flex-1">
                                            <h3 class="font-semibold text-foreground">
                                                Chapter <?php echo $chapter['chapter_number']; ?>: <?php echo htmlspecialchars($chapter['title']); ?>
                                            </h3>
                                            <div class="flex items-center gap-4 text-sm text-secondary mt-2">
                                                <span><?php echo number_format($chapter['word_count']); ?> words</span>
                                                <span><?php echo date('M j, Y', strtotime($chapter['created_at'])); ?></span>
                                            </div>
                                        </div>
                                        <div class="flex gap-2 ml-4">
                                            <button class="text-primary hover:underline text-sm">Edit</button>
                                            <button class="text-red-600 hover:underline text-sm">Delete</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Add Chapter Form -->
            <div>
                <div class="bg-white rounded-lg shadow-md border p-6">
                    <h2 class="text-xl font-semibold mb-4">Add New Chapter</h2>
                    
                    <form method="POST" class="space-y-4">
                        <div>
                            <label for="chapter_title" class="block text-sm font-medium text-foreground mb-2">
                                Chapter Title
                            </label>
                            <input 
                                type="text" 
                                id="chapter_title" 
                                name="chapter_title" 
                                required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                                placeholder="Enter chapter title"
                            >
                        </div>

                        <div>
                            <label for="chapter_content" class="block text-sm font-medium text-foreground mb-2">
                                Content
                            </label>
                            <textarea 
                                id="chapter_content" 
                                name="chapter_content" 
                                required
                                rows="12"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent"
                                placeholder="Write your chapter content here..."
                            ></textarea>
                        </div>

                        <button 
                            type="submit"
                            class="w-full bg-primary text-white py-2 px-4 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 transition-colors"
                        >
                            Add Chapter
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Auto-resize textarea
        const textarea = document.getElementById('chapter_content');
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    </script>
</body>
</html>
