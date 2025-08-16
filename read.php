<?php
require_once 'config/config.php';
require_once 'classes/User.php';
require_once 'classes/Story.php';

$user = new User();
$storyClass = new Story();

$isLoggedIn = $user->isLoggedIn();
$currentUser = $isLoggedIn ? $user->getCurrentUser() : null;

$story_id = $_GET['story_id'] ?? 0;
$chapter_number = max(1, intval($_GET['chapter'] ?? 1));

$story = $storyClass->getStoryById($story_id);
if (!$story || $story['status'] !== 'published') {
    header('Location: browse.php');
    exit();
}

$chapters = $storyClass->getStoryChapters($story_id);
$current_chapter = null;
$prev_chapter = null;
$next_chapter = null;

foreach ($chapters as $index => $chapter) {
    if ($chapter['chapter_number'] == $chapter_number) {
        $current_chapter = $chapter;
        $prev_chapter = $index > 0 ? $chapters[$index - 1] : null;
        $next_chapter = $index < count($chapters) - 1 ? $chapters[$index + 1] : null;
        break;
    }
}

if (!$current_chapter) {
    header('Location: story.php?id=' . $story_id);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chapter <?php echo $chapter_number; ?>: <?php echo htmlspecialchars($current_chapter['title']); ?> - <?php echo htmlspecialchars($story['title']); ?></title>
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
                    <a href="story.php?id=<?php echo $story_id; ?>" class="text-secondary hover:text-primary transition-colors">
                        ← Back to Story
                    </a>
                    <?php if ($isLoggedIn): ?>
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

    <main class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Chapter Header -->
        <div class="bg-white rounded-lg shadow-md border p-8 mb-8">
            <div class="text-center mb-6">
                <div class="text-sm text-secondary mb-2">
                    <a href="story.php?id=<?php echo $story_id; ?>" class="hover:text-primary">
                        <?php echo htmlspecialchars($story['title']); ?>
                    </a>
                    by 
                    <a href="author.php?id=<?php echo $story['user_id']; ?>" class="hover:text-primary">
                        <?php echo htmlspecialchars($story['author_name']); ?>
                    </a>
                </div>
                <h1 class="text-2xl font-bold text-foreground">
                    Chapter <?php echo $current_chapter['chapter_number']; ?>: <?php echo htmlspecialchars($current_chapter['title']); ?>
                </h1>
                <div class="text-sm text-secondary mt-2">
                    <?php echo number_format($current_chapter['word_count']); ?> words • 
                    <?php echo date('M j, Y', strtotime($current_chapter['created_at'])); ?>
                </div>
            </div>
        </div>

        <!-- Chapter Content -->
        <div class="bg-white rounded-lg shadow-md border p-8 mb-8">
            <div class="prose prose-lg max-w-none">
                <?php echo nl2br(htmlspecialchars($current_chapter['content'])); ?>
            </div>
        </div>

        <!-- Navigation -->
        <div class="bg-white rounded-lg shadow-md border p-6">
            <div class="flex justify-between items-center">
                <div>
                    <?php if ($prev_chapter): ?>
                        <a href="read.php?story_id=<?php echo $story_id; ?>&chapter=<?php echo $prev_chapter['chapter_number']; ?>" 
                           class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ← Previous Chapter
                        </a>
                    <?php endif; ?>
                </div>

                <div class="text-center">
                    <div class="text-sm text-secondary">
                        Chapter <?php echo $current_chapter['chapter_number']; ?> of <?php echo count($chapters); ?>
                    </div>
                    <div class="w-64 bg-gray-200 rounded-full h-2 mt-2">
                        <div class="bg-primary h-2 rounded-full" style="width: <?php echo ($current_chapter['chapter_number'] / count($chapters)) * 100; ?>%"></div>
                    </div>
                </div>

                <div>
                    <?php if ($next_chapter): ?>
                        <a href="read.php?story_id=<?php echo $story_id; ?>&chapter=<?php echo $next_chapter['chapter_number']; ?>" 
                           class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                            Next Chapter →
                        </a>
                    <?php else: ?>
                        <a href="story.php?id=<?php echo $story_id; ?>" 
                           class="bg-green-100 text-green-700 px-4 py-2 rounded-lg hover:bg-green-200 transition-colors">
                            Story Complete ✓
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Chapter List (Collapsible) -->
        <div class="bg-white rounded-lg shadow-md border mt-6">
            <button onclick="toggleChapterList()" class="w-full p-4 text-left font-medium text-foreground hover:bg-gray-50 transition-colors">
                All Chapters (<?php echo count($chapters); ?>)
                <span id="chapter-toggle" class="float-right">▼</span>
            </button>
            <div id="chapter-list" class="hidden border-t">
                <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-2 max-h-64 overflow-y-auto">
                    <?php foreach ($chapters as $chapter): ?>
                        <a href="read.php?story_id=<?php echo $story_id; ?>&chapter=<?php echo $chapter['chapter_number']; ?>" 
                           class="block p-3 rounded-lg hover:bg-gray-50 transition-colors <?php echo $chapter['chapter_number'] == $chapter_number ? 'bg-blue-50 border border-blue-200' : ''; ?>">
                            <div class="font-medium text-sm">
                                Chapter <?php echo $chapter['chapter_number']; ?>
                            </div>
                            <div class="text-sm text-secondary line-clamp-1">
                                <?php echo htmlspecialchars($chapter['title']); ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
        function toggleChapterList() {
            const list = document.getElementById('chapter-list');
            const toggle = document.getElementById('chapter-toggle');
            
            if (list.classList.contains('hidden')) {
                list.classList.remove('hidden');
                toggle.textContent = '▲';
            } else {
                list.classList.add('hidden');
                toggle.textContent = '▼';
            }
        }

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowLeft') {
                <?php if ($prev_chapter): ?>
                    window.location.href = 'read.php?story_id=<?php echo $story_id; ?>&chapter=<?php echo $prev_chapter['chapter_number']; ?>';
                <?php endif; ?>
            } else if (e.key === 'ArrowRight') {
                <?php if ($next_chapter): ?>
                    window.location.href = 'read.php?story_id=<?php echo $story_id; ?>&chapter=<?php echo $next_chapter['chapter_number']; ?>';
                <?php endif; ?>
            }
        });
    </script>
</body>
</html>
