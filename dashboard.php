<?php
require_once 'config/config.php';
require_once 'classes/User.php';
require_once 'classes/Story.php';

$user = new User();
$story = new Story();

// Redirect if not logged in
if (!$user->isLoggedIn()) {
    header('Location: auth/login.php');
    exit();
}

$currentUser = $user->getCurrentUser();
$userStories = $story->getUserStories($currentUser['id']);
$totalStories = count($userStories);
$publishedStories = count(array_filter($userStories, fn($s) => $s['status'] === 'published'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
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
                    <a href="#" class="text-secondary hover:text-primary transition-colors">Browse</a>
                    <a href="stories/create.php" class="text-secondary hover:text-primary transition-colors">Write</a>
                    <div class="relative group">
                        <button class="flex items-center gap-2 text-secondary hover:text-primary transition-colors">
                            <span><?php echo htmlspecialchars($currentUser['username']); ?></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all">
                            <a href="#" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">Profile</a>
                            <a href="#" class="block px-4 py-2 text-sm text-secondary hover:bg-gray-50">Settings</a>
                            <hr class="my-1">
                            <a href="auth/logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-gray-50">Sign Out</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Dashboard Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-foreground">Welcome back, <?php echo htmlspecialchars($currentUser['username']); ?>!</h1>
            <p class="text-secondary mt-2">Ready to continue your writing journey?</p>
        </div>

        <!-- Quick Actions -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-lg shadow-md p-6 border">
                <h3 class="text-xl font-semibold mb-2">Start Writing</h3>
                <p class="text-secondary mb-4">Create a new story or continue working on your drafts.</p>
                <!-- Updated button to link to story creation -->
                <a href="stories/create.php" class="bg-primary text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors inline-block">
                    New Story
                </a>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border">
                <h3 class="text-xl font-semibold mb-2">Browse Stories</h3>
                <p class="text-secondary mb-4">Discover amazing stories from other writers.</p>
                <button class="border border-primary text-primary px-4 py-2 rounded-lg hover:bg-primary hover:text-white transition-colors">
                    Explore
                </button>
            </div>
            
            <div class="bg-white rounded-lg shadow-md p-6 border">
                <h3 class="text-xl font-semibold mb-2">Your Stats</h3>
                <p class="text-secondary mb-4">Track your writing progress and reader engagement.</p>
                <!-- Updated stats to show actual data -->
                <div class="text-2xl font-bold text-primary"><?php echo $publishedStories; ?></div>
                <div class="text-sm text-secondary">Stories Published</div>
                <div class="text-lg font-semibold text-secondary mt-2"><?php echo $totalStories; ?></div>
                <div class="text-sm text-secondary">Total Stories</div>
            </div>
        </div>

        <!-- Recent Stories -->
        <div class="bg-white rounded-lg shadow-md p-6 border">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-2xl font-semibold">Your Recent Stories</h2>
                <!-- Added link to manage all stories -->
                <a href="stories/manage.php" class="text-primary hover:underline">View All</a>
            </div>
            
            <?php if (empty($userStories)): ?>
                <div class="text-center py-8 text-secondary">
                    <p>No stories yet. Start writing your first story!</p>
                    <a href="stories/create.php" class="text-primary hover:underline mt-2 inline-block">Create your first story →</a>
                </div>
            <?php else: ?>
                <!-- Added recent stories display -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach (array_slice($userStories, 0, 3) as $s): ?>
                        <div class="border rounded-lg p-4 hover:shadow-md transition-shadow">
                            <h3 class="font-semibold text-foreground mb-2"><?php echo htmlspecialchars($s['title']); ?></h3>
                            <p class="text-sm text-secondary mb-2 line-clamp-2"><?php echo htmlspecialchars($s['description']); ?></p>
                            <div class="flex justify-between items-center text-sm text-secondary">
                                <span><?php echo $s['genre']; ?></span>
                                <span><?php echo $s['chapter_count']; ?> chapters</span>
                            </div>
                            <div class="mt-3">
                                <a href="stories/chapters.php?story_id=<?php echo $s['id']; ?>" 
                                   class="text-primary hover:underline text-sm">
                                    Manage →
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="js/app.js"></script>
</body>
</html>
